<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\MshastraSmsService;
use App\Services\SmsMessageTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWelcomeSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // A timeout may happen after gateway acceptance; never automatically resubmit.
    public int $tries = 1;
    public int $timeout = 25;
    public bool $failOnTimeout = true;

    public function __construct(public int $userId)
    {
    }

    public function handle(): void
    {
        $user = User::find($this->userId);
        if (!$user || !config('services.mshastra.welcome_enabled', true)
            || !in_array($user->role, ['business_owner', 'customer'], true)
            || $user->status !== 'active'
            || !MshastraSmsService::formatPhoneNumber($user->phone)) {
            return;
        }

        MshastraSmsService::sendSms($user->phone, SmsMessageTemplates::welcome($user));
    }
}
