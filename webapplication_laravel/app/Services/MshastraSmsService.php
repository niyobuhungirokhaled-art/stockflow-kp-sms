<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MshastraSmsService
{
    /**
     * Submit SMS messages to Mshastra. Returns the gateway response or false.
     *
     * @param string|array $phoneNumbers
     * @return array|false
     */
    public static function sendSms($phoneNumbers, string $message, ?string &$failureReason = null, ?array &$submissionReport = null)
    {
        $failureReason = null;
        $submissionReport = ['accepted' => 0, 'unconfirmed' => 0];
        $url = config('services.mshastra.api_url');
        $profileId = config('services.mshastra.profile_id');
        $password = config('services.mshastra.password');
        $senderId = config('services.mshastra.sender_id');

        if (!$url || !$profileId || !$password || !$senderId) {
            $failureReason = 'Mshastra SMS is not configured. Check the SMS credentials and sender ID on this server.';
            Log::warning('Mshastra SMS is not configured.');

            return false;
        }

        $phones = collect(is_array($phoneNumbers) ? $phoneNumbers : [$phoneNumbers])
            ->map(fn ($phone) => self::formatPhoneNumber($phone))
            ->filter()
            ->unique()
            ->values();

        if ($phones->isEmpty() || trim($message) === '') {
            $failureReason = 'A valid phone number and a message are required.';
            Log::warning('Mshastra SMS requires valid recipients and a message.');

            return false;
        }

        // Mshastra requires UTF-16BE hexadecimal text for Unicode messages.
        $unicode = preg_match('/[^\x00-\x7F]/', $message) === 1;
        $payload = $phones->map(fn ($phone) => [
            'user' => $profileId,
            'pwd' => $password,
            'number' => $phone,
            'msg' => $unicode ? strtoupper(bin2hex(mb_convert_encoding($message, 'UTF-16BE', 'UTF-8'))) : $message,
            'sender' => $senderId,
            'language' => $unicode ? 'Unicode' : 'English',
        ])->all();
        $submissionReport['unconfirmed'] = $phones->count();

        try {
            // Do not retry submissions: a timeout may occur after the SMS is accepted.
            $response = Http::acceptJson()->asJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->withOptions(['allow_redirects' => false])
                ->post($url, $payload);

            $results = $response->json();
            if (!$response->successful() || !is_array($results) || !array_is_list($results)) {
                $failureReason = self::gatewayFailureReason($results)
                    ?? self::gatewayFailureReason($response->body());
                Log::warning('Mshastra SMS returned an unsuccessful or invalid response.', [
                    'http_status' => $response->status(),
                    'reason' => $failureReason ?? 'Unrecognized gateway response',
                ]);

                return false;
            }

            $accepted = [];
            foreach ($results as $index => $result) {
                if (!self::recipientAccepted($result, $phones->all())) {
                    $failureReason ??= self::gatewayFailureReason($result);
                    Log::warning('Mshastra SMS rejected one or more recipients.', [
                        'reason' => $failureReason ?? 'Unrecognized gateway response',
                        'gateway_status' => self::safeGatewayStatus($result, array_merge(
                            [$profileId, $password, $senderId, $message], $phones->all()
                        )),
                        'response_fields' => is_array($result) ? array_keys($result) : [],
                    ]);

                    continue;
                }
                if (!isset($result['number']) && count($results) !== $phones->count()) {
                    continue;
                }
                $accepted[(string) ($result['number'] ?? $phones[$index])] = true;
            }
            $submissionReport = ['accepted' => count($accepted), 'unconfirmed' => $phones->count() - count($accepted)];
            if ($submissionReport['unconfirmed'] > 0 || count($results) !== $phones->count()) {
                return false;
            }

            Log::info('Mshastra SMS accepted.', ['recipient_count' => $phones->count()]);

            return $results;
        } catch (\Throwable $e) {
            // Gateway bodies and exception messages can contain credentials or message text.
            Log::error('Mshastra SMS request failed.', ['exception_type' => get_class($e)]);

            return false;
        }
    }

    private static function recipientAccepted($result, array $phones): bool
    {
        if (!is_array($result) || empty($result['msg_id'])) {
            return false;
        }
        if (isset($result['number']) && !in_array((string) $result['number'], $phones, true)) {
            return false;
        }

        // The live JSON endpoint returns str_response as "message_id,number,Send Successful".
        if (isset($result['str_response'])) {
            if (!is_string($result['str_response'])) {
                return false;
            }
            $parts = array_map('trim', explode(',', $result['str_response'], 3));
            if (count($parts) !== 3 || $parts[0] !== (string) $result['msg_id']
                || $parts[1] !== (string) ($result['number'] ?? '')
                || !in_array($parts[1], $phones, true)) {
                return false;
            }
        }

        return in_array(strtolower(trim(self::gatewayStatus($result))), ['send success', 'send successful'], true);
    }

    private static function gatewayStatus($result): string
    {
        if (!is_array($result)) {
            return is_string($result) ? $result : '';
        }
        $status = $result['str_response'] ?? $result['response'] ?? '';
        if (!is_string($status)) {
            return '';
        }
        if (isset($result['str_response'])) {
            $parts = explode(',', $status, 3);

            return trim(count($parts) === 3 ? $parts[2] : $status);
        }

        return $status;
    }

    private static function safeGatewayStatus($result, array $sensitive): string
    {
        $status = self::gatewayStatus($result);
        foreach (array_filter($sensitive) as $value) {
            $status = str_ireplace((string) $value, '[redacted]', $status);
        }
        $status = preg_replace('/[0-9]+/', '[number]', strip_tags($status));

        return mb_substr(preg_replace('/[\x00-\x1F\x7F]/', ' ', $status), 0, 200);
    }

    /** Only expose recognized errors; raw gateway text may contain sensitive data. */
    private static function gatewayFailureReason($result): ?string
    {
        if (is_array($result)) {
            if (array_is_list($result)) {
                foreach ($result as $item) {
                    if ($reason = self::gatewayFailureReason($item)) {
                        return $reason;
                    }
                }

                return null;
            }

            $result = self::gatewayStatus($result);
        }

        if (!is_string($result)) {
            return null;
        }

        $key = strtolower(trim($result, " \t\n\r\0\x0B."));

        return [
            'ip address not allowed' => "Mshastra blocked this server's IP address. Add the server's public IP to the allowed IP list in your Mshastra account, or ask Mshastra support to allow it.",
            'invalid password' => 'Mshastra rejected the password. Verify MSHASTRA_PASSWORD on this server.',
            'invalid profile id' => 'Mshastra rejected the profile ID. Verify MSHASTRA_PROFILE_ID with your Mshastra account.',
            'profile id blocked' => 'Mshastra has blocked this profile. Contact Mshastra support.',
            'profile blocked' => 'Mshastra has blocked this profile. Contact Mshastra support.',
            'no more credits' => 'Your Mshastra account has no SMS credits. Top up the account before sending.',
            'insufficient balance' => 'Your Mshastra account has insufficient balance. Top up the account before sending.',
            'country not activated' => 'Mshastra has not enabled the recipient country for this account. Ask Mshastra support to activate it.',
            'invalid mobile no' => 'Mshastra rejected the recipient phone number. Verify the number and country code.',
            'submission stops' => 'Mshastra has stopped submissions for this account. Contact Mshastra support.',
            'invalid sender id' => 'Mshastra rejected the sender ID. Confirm that STOCKFLOW is approved for this account.',
        ][$key] ?? null;
    }

    /** Normalize local Tanzanian numbers or international numbers without '+'. */
    public static function formatPhoneNumber($phone): ?string
    {
        if (!is_string($phone) && !is_int($phone)) {
            return null;
        }

        $phone = trim((string) $phone);
        if ($phone === '' || !preg_match('/^\+?[0-9\s().-]+$/', $phone)) {
            return null;
        }

        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '00')) {
            $phone = substr($phone, 2);
        } elseif (strlen($phone) === 10 && str_starts_with($phone, '0')) {
            $phone = '255'.substr($phone, 1);
        } elseif (strlen($phone) === 9 && in_array($phone[0], ['6', '7'], true)) {
            $phone = '255'.$phone;
        }

        return preg_match('/^[1-9][0-9]{10,14}$/', $phone) ? $phone : null;
    }
}
