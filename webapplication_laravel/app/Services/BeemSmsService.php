<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BeemSmsService
{
    /**
     * Send an SMS using the Beem API.
     *
     * @param string|array $phoneNumbers The phone number(s) to send the SMS to.
     * @param string $message The message content.
     * @return bool|array Returns response data on success or false on failure.
     */
    public static function sendSms($phoneNumbers, string $message)
    {
        $apiKey = config('services.beem.api_key');
        $secretKey = config('services.beem.secret_key');
        $senderId = config('services.beem.sender_id');

        if (!$apiKey || !$secretKey) {
            Log::warning('Beem SMS is not configured (missing API or Secret key).');
            return false;
        }

        $recipients = [];
        $phones = is_array($phoneNumbers) ? $phoneNumbers : [$phoneNumbers];

        $recipientId = 1;
        foreach ($phones as $phone) {
            $formattedPhone = self::formatPhoneNumber($phone);
            if ($formattedPhone) {
                $recipients[] = [
                    'recipient_id' => $recipientId++,
                    'dest_addr' => $formattedPhone,
                ];
            }
        }

        if (empty($recipients)) {
            Log::warning('No valid phone numbers provided for Beem SMS.');
            return false;
        }

        try {
            $response = Http::withBasicAuth($apiKey, $secretKey)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                ])
                ->post('https://apisms.beem.africa/v1/send', [
                    'source_addr' => $senderId,
                    'schedule_time' => '',
                    'encoding' => 0,
                    'message' => $message,
                    'recipients' => $recipients,
                ]);

            if ($response->successful()) {
                Log::info('Beem SMS sent successfully', [
                    'recipients' => $recipients,
                    'response' => $response->json()
                ]);
                return $response->json();
            }

            Log::error('Beem SMS failed to send', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            return false;

        } catch (\Exception $e) {
            Log::error('Beem SMS exception: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Format the phone number to E.164 without the '+' sign (Beem format e.g., 2557XXXXXXXX).
     */
    public static function formatPhoneNumber($phone)
    {
        if (empty($phone)) return null;

        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Assuming Tanzanian numbers primarily
        if (strlen($phone) == 9 && in_array(substr($phone, 0, 1), ['6', '7'])) {
            return '255' . $phone;
        }

        if (strlen($phone) == 10 && substr($phone, 0, 1) === '0') {
            return '255' . substr($phone, 1);
        }

        // If it already starts with 255 or other country codes
        if (strlen($phone) >= 11) {
            return $phone;
        }

        return null;
    }
}
