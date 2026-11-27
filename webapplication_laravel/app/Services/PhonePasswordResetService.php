<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PhonePasswordResetService
{
    public const MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function findUsers(string $phone, ?string $email): Collection
    {
        $variants = [$phone, '00'.$phone];
        if (str_starts_with($phone, '255') && strlen($phone) === 12) {
            $variants[] = '0'.substr($phone, 3);
            $variants[] = substr($phone, 3);
        }
        // Older registrations kept formatting; normalize those without changing user data.
        $column = 'phone';
        foreach ([' ', '+', '-', '(', ')', '.'] as $character) {
            $column = "REPLACE({$column}, '{$character}', '')";
        }
        $query = User::whereRaw($column.' IN ('.implode(',', array_fill(0, count($variants), '?')).')', $variants);
        // An optional email can narrow the accounts; otherwise choose after OTP verification.
        if (filled($email)) {
            $query->where('email', $email);
        }

        return $query->where('status', 'active')->orderBy('id')->get();
    }

    public function send(string $phone, ?string $email, string $id, string $secret): void
    {
        DB::table('phone_password_resets')->where('expires_at', '<=', now())->delete();
        $phoneHash = hash('sha256', $phone);
        DB::table('phone_password_resets')->where('phone_hash', $phoneHash)->delete();
        $users = $this->findUsers($phone, $email);
        if ($users->isEmpty()) {
            return;
        }
        $user = $users->first();

        $otp = (string) random_int(100000, 999999);
        DB::table('phone_password_resets')->insert([
            'id' => $id, 'phone_hash' => $phoneHash, 'user_id' => $user->id,
            'session_hash' => hash('sha256', $secret),
            'password_fingerprint' => hash('sha256', $user->getRawOriginal('password')),
            'account_candidates' => json_encode($users->map(fn (User $candidate) => [
                'id' => $candidate->id,
                'password_fingerprint' => hash('sha256', $candidate->getRawOriginal('password')),
            ])->all(), JSON_THROW_ON_ERROR),
            'otp_hash' => Hash::make($otp), 'attempts' => 0,
            'expires_at' => now()->addMinutes(self::MINUTES),
        ]);

        if (MshastraSmsService::sendSms($phone, __('password_otp.sms', ['code' => $otp, 'minutes' => self::MINUTES])) === false) {
            DB::table('phone_password_resets')->where('id', $id)->delete();
        }
    }

    public function challenge(?array $state, bool $verified = false): ?object
    {
        if (! $state || ! isset($state['id'], $state['secret'])) {
            return null;
        }
        $record = DB::table('phone_password_resets')->where('id', $state['id'])->first();

        return $this->usable($record, $state['secret'], $verified) ? $record : null;
    }

    private function usable(?object $record, string $secret, bool $verified): bool
    {
        return $record && hash_equals($record->session_hash, hash('sha256', $secret))
            && now()->lt($record->expires_at)
            && $record->attempts < self::MAX_ATTEMPTS
            && ($verified ? $record->verified_at !== null : $record->verified_at === null);
    }

    public function candidates(object $record): array
    {
        // Keep challenges created before this migration usable for their original account.
        return isset($record->account_candidates) ? json_decode($record->account_candidates, true, 512, JSON_THROW_ON_ERROR)
            : [['id' => $record->user_id, 'password_fingerprint' => $record->password_fingerprint]];
    }

    public function accounts(object $record, string $phone): Collection
    {
        return User::whereIn('id', array_column($this->candidates($record), 'id'))
            ->where('status', 'active')->orderBy('email')->get()
            ->filter(fn (User $user) => MshastraSmsService::formatPhoneNumber($user->phone) === $phone);
    }

    public function verify(?array $state, string $otp): bool
    {
        if (! $state || ! isset($state['id'], $state['secret'])) {
            return false;
        }

        return DB::transaction(function () use ($state, $otp) {
            $record = DB::table('phone_password_resets')->where('id', $state['id'])->lockForUpdate()->first();
            if (! $this->usable($record, $state['secret'], false)) {
                return false;
            }
            if (! Hash::check($otp, $record->otp_hash)) {
                DB::table('phone_password_resets')->where('id', $record->id)->increment('attempts');

                return false;
            }
            DB::table('phone_password_resets')->where('id', $record->id)->update([
                'verified_at' => now(), 'otp_hash' => null,
                'expires_at' => now()->addMinutes(self::MINUTES),
            ]);

            return true;
        });
    }

    public function reset(?array $state, string $password, ?int $accountId = null): bool
    {
        if (! $state || ! isset($state['id'], $state['secret'], $state['phone'])) {
            return false;
        }

        return DB::transaction(function () use ($state, $password, $accountId) {
            $record = DB::table('phone_password_resets')->where('id', $state['id'])->lockForUpdate()->first();
            if (! $this->usable($record, $state['secret'], true)) {
                return false;
            }
            $candidates = $this->candidates($record);
            $accountId ??= count($candidates) === 1 ? (int) $candidates[0]['id'] : null;
            $candidate = collect($candidates)->first(fn (array $candidate) => (int) $candidate['id'] === $accountId);
            if (! $candidate) {
                return false;
            }
            $user = User::whereKey($accountId)->lockForUpdate()->first();
            if (! $user || $user->status !== 'active'
                || MshastraSmsService::formatPhoneNumber($user->phone) !== $state['phone']
                || ! hash_equals($candidate['password_fingerprint'], hash('sha256', $user->getRawOriginal('password')))) {
                DB::table('phone_password_resets')->where('id', $record->id)->delete();

                return false;
            }
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('phone_password_resets')->where('id', $record->id)->delete();
            event(new PasswordReset($user));

            return true;
        });
    }
}
