<?php

namespace App\Services;

use App\Models\VoiceCall;
use App\Models\Conversation;
use App\Models\Message;
use App\Jobs\VoiceCallTimeoutJob;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

class VoiceCallService
{
    protected array $activeStatuses = [
        VoiceCall::STATUS_INITIATED,
        VoiceCall::STATUS_RINGING,
        VoiceCall::STATUS_ACCEPTED,
        VoiceCall::STATUS_CONNECTING,
        VoiceCall::STATUS_CONNECTED,
        VoiceCall::STATUS_RECONNECTING,
    ];

    protected array $validTransitions = [
        VoiceCall::STATUS_INITIATED => [VoiceCall::STATUS_RINGING],
        VoiceCall::STATUS_RINGING => [
            VoiceCall::STATUS_ACCEPTED,
            VoiceCall::STATUS_DECLINED,
            VoiceCall::STATUS_CANCELLED,
            VoiceCall::STATUS_MISSED,
            VoiceCall::STATUS_BUSY,
        ],
        VoiceCall::STATUS_ACCEPTED => [VoiceCall::STATUS_CONNECTING],
        VoiceCall::STATUS_CONNECTING => [VoiceCall::STATUS_CONNECTED, VoiceCall::STATUS_FAILED],
        VoiceCall::STATUS_CONNECTED => [VoiceCall::STATUS_RECONNECTING, VoiceCall::STATUS_ENDED, VoiceCall::STATUS_FAILED],
        VoiceCall::STATUS_RECONNECTING => [VoiceCall::STATUS_CONNECTED, VoiceCall::STATUS_FAILED, VoiceCall::STATUS_ENDED],
    ];

    /**
     * Start a call from a Guest to Reception.
     */
    public function startGuestCall(Conversation $conversation, string $guestSessionId, string $livekitRoomName): VoiceCall
    {
        return DB::transaction(function () use ($conversation, $guestSessionId, $livekitRoomName) {
            // Check for any existing active call in this conversation
            $activeCall = VoiceCall::where('conversation_id', $conversation->id)
                ->whereIn('status', $this->activeStatuses)
                ->lockForUpdate()
                ->first();

            if ($activeCall) {
                if ($this->terminateIfStale($activeCall)) {
                    $activeCall = null;
                } else {
                    throw new Exception('There is already an active call in this conversation.');
                }
            }

            $checkInId = $conversation->check_in_id;
            if (!$checkInId && $conversation->room_id) {
                $checkInId = \App\Models\CheckIn::where('room_id', $conversation->room_id)
                    ->where('status', 'checked_in')
                    ->latest()
                    ->first()?->id;
            }

            $call = VoiceCall::create([
                'conversation_id' => $conversation->id,
                'business_id' => $conversation->business_id,
                'branch_id' => $conversation->branch_id,
                'room_id' => $conversation->room_id,
                'check_in_id' => $checkInId,
                'caller_type' => 'guest',
                'caller_guest_session_id' => $guestSessionId,
                'receiver_type' => 'staff',
                'livekit_room_name' => $livekitRoomName,
                'status' => VoiceCall::STATUS_INITIATED,
                'initiated_at' => Carbon::now(),
            ]);

            $this->transitionTo($call, VoiceCall::STATUS_RINGING);

            // Dispatch ringing timeout job (30s)
            $ringTimeout = env('VOICE_CALL_RING_TIMEOUT_SECONDS', 30);
            VoiceCallTimeoutJob::dispatch($call->uuid)->delay(now()->addSeconds($ringTimeout));

            return $call;
        });
    }

    /**
     * Start a call from Staff to Guest.
     */
    public function startStaffCall(Conversation $conversation, int $userId, string $livekitRoomName): VoiceCall
    {
        return DB::transaction(function () use ($conversation, $userId, $livekitRoomName) {
            $activeCall = VoiceCall::where('conversation_id', $conversation->id)
                ->whereIn('status', $this->activeStatuses)
                ->lockForUpdate()
                ->first();

            if ($activeCall) {
                if ($this->terminateIfStale($activeCall)) {
                    $activeCall = null;
                } else {
                    throw new Exception('There is already an active call in this conversation.');
                }
            }

            // Resolve guest session from conversation pivot or room check-in
            $guestSessionId = $conversation->checkIn->guest_session_id ?? null;

            $checkInId = $conversation->check_in_id;
            if (!$checkInId && $conversation->room_id) {
                $checkInId = \App\Models\CheckIn::where('room_id', $conversation->room_id)
                    ->where('status', 'checked_in')
                    ->latest()
                    ->first()?->id;
            }

            $call = VoiceCall::create([
                'conversation_id' => $conversation->id,
                'business_id' => $conversation->business_id,
                'branch_id' => $conversation->branch_id,
                'room_id' => $conversation->room_id,
                'check_in_id' => $checkInId,
                'caller_type' => 'staff',
                'caller_id' => $userId,
                'receiver_type' => 'guest',
                'receiver_guest_session_id' => $guestSessionId,
                'livekit_room_name' => $livekitRoomName,
                'status' => VoiceCall::STATUS_INITIATED,
                'initiated_at' => Carbon::now(),
            ]);

            $this->transitionTo($call, VoiceCall::STATUS_RINGING);

            $ringTimeout = env('VOICE_CALL_RING_TIMEOUT_SECONDS', 30);
            VoiceCallTimeoutJob::dispatch($call->uuid)->delay(now()->addSeconds($ringTimeout));

            return $call;
        });
    }

    /**
     * Answer an incoming call.
     */
    public function answerCall(string $uuid, int $userId): VoiceCall
    {
        return DB::transaction(function () use ($uuid, $userId) {
            $call = VoiceCall::where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            if (in_array($call->status, [VoiceCall::STATUS_ACCEPTED, VoiceCall::STATUS_CONNECTING, VoiceCall::STATUS_CONNECTED])) {
                return $call;
            }

            if (!in_array($call->status, [VoiceCall::STATUS_RINGING, VoiceCall::STATUS_INITIATED])) {
                throw new Exception('Call cannot be answered because it is no longer ringing.');
            }

            // Assign receiver details
            $call->receiver_id = $userId;
            $call->answered_at = Carbon::now();
            $call->save();

            $this->transitionTo($call, VoiceCall::STATUS_ACCEPTED);
            return $call;
        });
    }

    /**
     * Decline an incoming call.
     */
    public function declineCall(string $uuid, string $declinedByType, ?int $declinedById = null, ?string $declinedBySessionId = null): VoiceCall
    {
        return DB::transaction(function () use ($uuid, $declinedByType, $declinedById, $declinedBySessionId) {
            $call = VoiceCall::where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            if ($call->status !== VoiceCall::STATUS_RINGING) {
                throw new Exception('Call cannot be declined in its current state.');
            }

            $call->ended_at = Carbon::now();
            $call->ended_by_type = $declinedByType;
            $call->ended_by_id = $declinedById;
            $call->ended_by_guest_session_id = $declinedBySessionId;
            $call->save();

            $this->transitionTo($call, VoiceCall::STATUS_DECLINED);
            $this->logCallMessage($call);

            return $call;
        });
    }

    /**
     * Cancel an outgoing call.
     */
    public function cancelCall(string $uuid, string $cancelledByType, ?int $cancelledById = null, ?string $cancelledBySessionId = null): VoiceCall
    {
        return DB::transaction(function () use ($uuid, $cancelledByType, $cancelledById, $cancelledBySessionId) {
            $call = VoiceCall::where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            if (in_array($call->status, [VoiceCall::STATUS_DECLINED, VoiceCall::STATUS_CANCELLED, VoiceCall::STATUS_ENDED, VoiceCall::STATUS_MISSED])) {
                return $call;
            }

            if (in_array($call->status, [VoiceCall::STATUS_ACCEPTED, VoiceCall::STATUS_CONNECTING, VoiceCall::STATUS_CONNECTED])) {
                $call->ended_at = Carbon::now();
                $call->ended_by_type = $cancelledByType;
                $call->ended_by_id = $cancelledById;
                $call->ended_by_guest_session_id = $cancelledBySessionId;
                $call->duration_seconds = $this->calculateDuration($call);
                $call->save();

                $this->transitionTo($call, VoiceCall::STATUS_ENDED);
                $this->logCallMessage($call);
                return $call;
            }

            $call->ended_at = Carbon::now();
            $call->ended_by_type = $cancelledByType;
            $call->ended_by_id = $cancelledById;
            $call->ended_by_guest_session_id = $cancelledBySessionId;
            $call->save();

            $this->transitionTo($call, VoiceCall::STATUS_CANCELLED);
            $this->logCallMessage($call);

            return $call;
        });
    }

    public function markConnecting(string $uuid): VoiceCall
    {
        return DB::transaction(function () use ($uuid) {
            $call = VoiceCall::where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            $call->connecting_at = Carbon::now();
            $call->save();

            $this->transitionTo($call, VoiceCall::STATUS_CONNECTING);
            return $call;
        });
    }

    public function markConnected(string $uuid): VoiceCall
    {
        return DB::transaction(function () use ($uuid) {
            $call = VoiceCall::where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            $call->connected_at = Carbon::now();
            $call->save();

            $this->transitionTo($call, VoiceCall::STATUS_CONNECTED);
            return $call;
        });
    }

    public function markReconnecting(string $uuid): VoiceCall
    {
        return DB::transaction(function () use ($uuid) {
            $call = VoiceCall::where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            $this->transitionTo($call, VoiceCall::STATUS_RECONNECTING);
            return $call;
        });
    }

    /**
     * End an active call.
     */
    public function endCall(string $uuid, string $endedByType, ?int $endedById = null, ?string $endedBySessionId = null): VoiceCall
    {
        return DB::transaction(function () use ($uuid, $endedByType, $endedById, $endedBySessionId) {
            $call = VoiceCall::where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            if (in_array($call->status, [VoiceCall::STATUS_DECLINED, VoiceCall::STATUS_CANCELLED, VoiceCall::STATUS_ENDED, VoiceCall::STATUS_MISSED])) {
                return $call; // already ended
            }

            $call->ended_at = Carbon::now();
            $call->ended_by_type = $endedByType;
            $call->ended_by_id = $endedById;
            $call->ended_by_guest_session_id = $endedBySessionId;
            $call->duration_seconds = $this->calculateDuration($call);
            $call->save();

            $this->transitionTo($call, VoiceCall::STATUS_ENDED);
            $this->logCallMessage($call);

            return $call;
        });
    }

    public function markMissed(string $uuid): VoiceCall
    {
        return DB::transaction(function () use ($uuid) {
            $call = VoiceCall::where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            if ($call->status !== VoiceCall::STATUS_RINGING) {
                return $call;
            }

            $call->ended_at = Carbon::now();
            $call->save();

            $this->transitionTo($call, VoiceCall::STATUS_MISSED);
            $this->logCallMessage($call);

            return $call;
        });
    }

    public function markBusy(string $uuid): VoiceCall
    {
        return DB::transaction(function () use ($uuid) {
            $call = VoiceCall::where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            $call->ended_at = Carbon::now();
            $call->save();

            $this->transitionTo($call, VoiceCall::STATUS_BUSY);
            $this->logCallMessage($call);

            return $call;
        });
    }

    public function markFailed(string $uuid, string $reason): VoiceCall
    {
        return DB::transaction(function () use ($uuid, $reason) {
            $call = VoiceCall::where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            $call->ended_at = Carbon::now();
            $call->failure_reason = $reason;
            $call->save();

            $this->transitionTo($call, VoiceCall::STATUS_FAILED);
            $this->logCallMessage($call);

            return $call;
        });
    }

    public function calculateDuration(VoiceCall $call): int
    {
        if (!$call->connected_at || !$call->ended_at) {
            return 0;
        }
        return max(0, $call->ended_at->diffInSeconds($call->connected_at));
    }

    public function canTransitionTo(VoiceCall $call, string $toStatus): bool
    {
        $current = $call->status;
        return isset($this->validTransitions[$current]) && in_array($toStatus, $this->validTransitions[$current]);
    }

    protected function transitionTo(VoiceCall $call, string $status): void
    {
        if ($call->status !== $status && !$this->canTransitionTo($call, $status)) {
            throw new Exception("Invalid call state transition from {$call->status} to {$status}.");
        }

        $call->status = $status;
        $call->save();

        // Broadcast events
        $eventClass = "\\App\\Events\\VoiceCall\\VoiceCall" . ucfirst($status);
        if (class_exists($eventClass)) {
            broadcast(new $eventClass($call));
        }
    }

    protected function terminateIfStale(VoiceCall $call): bool
    {
        $staleRinging = in_array($call->status, [VoiceCall::STATUS_INITIATED, VoiceCall::STATUS_RINGING])
            && $call->created_at < now()->subSeconds(35);

        $staleConnecting = in_array($call->status, [VoiceCall::STATUS_ACCEPTED, VoiceCall::STATUS_CONNECTING])
            && $call->updated_at < now()->subSeconds(20);

        $staleActive = $call->updated_at < now()->subSeconds(90);

        if (!$staleRinging && !$staleConnecting && !$staleActive) {
            return false;
        }

        $call->update([
            'status' => VoiceCall::STATUS_ENDED,
            'ended_at' => now(),
            'failure_reason' => trim(($call->failure_reason ? $call->failure_reason . ' ' : '') . 'Stale call auto-terminated.'),
        ]);

        $this->logCallMessage($call);

        return true;
    }

    /**
     * Create Call log entry inside existing conversation message list.
     */
    protected function logCallMessage(VoiceCall $call): void
    {
        Message::create([
            'conversation_id' => $call->conversation_id,
            'sender_type' => Message::SENDER_SYSTEM,
            'message_type' => Message::TYPE_CALL,
            'message' => $this->getCallLogMessageText($call),
            'metadata' => [
                'voice_call_uuid' => $call->uuid,
                'call_status' => $call->status,
                'duration_seconds' => $call->duration_seconds,
            ]
        ]);
    }

    protected function getCallLogMessageText(VoiceCall $call): string
    {
        switch ($call->status) {
            case VoiceCall::STATUS_ENDED:
                $min = floor($call->duration_seconds / 60);
                $sec = $call->duration_seconds % 60;
                return "📞 Voice call - " . ($min > 0 ? "{$min} min " : "") . "{$sec} sec";
            case VoiceCall::STATUS_DECLINED:
                return "📞 Incoming call declined";
            case VoiceCall::STATUS_CANCELLED:
                return "📞 Call cancelled";
            case VoiceCall::STATUS_MISSED:
                return "📞 Missed voice call";
            case VoiceCall::STATUS_BUSY:
                return "📞 Line busy";
            case VoiceCall::STATUS_FAILED:
                return "📞 Call failed";
            default:
                return "📞 Voice call";
        }
    }
}
