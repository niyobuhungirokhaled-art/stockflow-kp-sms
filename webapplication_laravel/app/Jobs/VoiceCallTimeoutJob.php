<?php

namespace App\Jobs;

use App\Models\VoiceCall;
use App\Services\VoiceCallService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class VoiceCallTimeoutJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $callUuid;

    public function __construct(string $callUuid)
    {
        $this->callUuid = $callUuid;
    }

    public function handle(VoiceCallService $voiceCallService): void
    {
        try {
            $call = VoiceCall::where('uuid', $this->callUuid)->first();
            if ($call && $call->status === VoiceCall::STATUS_RINGING) {
                Log::info("🛎️ [VoiceCallTimeoutJob] Call {$this->callUuid} timed out. Marking as MISSED.");
                $voiceCallService->markMissed($this->callUuid);
            }
        } catch (\Exception $e) {
            Log::error("❌ [VoiceCallTimeoutJob] Error handling timeout for call {$this->callUuid}: " . $e->getMessage());
        }
    }
}
