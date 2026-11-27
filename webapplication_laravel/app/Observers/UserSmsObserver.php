<?php

namespace App\Observers;

use App\Jobs\SendWelcomeSms;
use App\Models\User;
use App\Services\MshastraSmsService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;

class UserSmsObserver implements ShouldHandleEventsAfterCommit
{
    public function created(User $user): void
    {
        if (!config('services.mshastra.welcome_enabled', true)
            || !in_array($user->role, ['business_owner', 'customer'], true)
            || $user->status !== 'active'
            || !MshastraSmsService::formatPhoneNumber($user->phone)) {
            return;
        }

        try {
            // Send after the HTTP response; no background queue worker is required.
            SendWelcomeSms::dispatchAfterResponse($user->id);
        } catch (\Throwable $e) {
            Log::warning('Welcome SMS could not be scheduled.', [
                'user_id' => $user->id, 'exception_type' => get_class($e),
            ]);
        }
    }
}
