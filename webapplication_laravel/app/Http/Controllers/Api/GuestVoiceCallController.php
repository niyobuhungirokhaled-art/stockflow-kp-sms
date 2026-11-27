<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\VoiceCall;
use App\Services\VoiceCallService;
use App\Services\LiveKitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Exception;

class GuestVoiceCallController extends Controller
{
    protected VoiceCallService $voiceCallService;
    protected LiveKitService $liveKitService;

    public function __construct(VoiceCallService $voiceCallService, LiveKitService $liveKitService)
    {
        $this->voiceCallService = $voiceCallService;
        $this->liveKitService = $liveKitService;
    }

    public function initiateCall(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
            'guest_session_id' => 'required|string',
        ]);

        $conversation = Conversation::findOrFail($request->conversation_id);
        $guestSessionId = $request->guest_session_id;

        try {
            $livekitRoomName = $this->liveKitService->generateRoomName(uniqid('call_', true));
            $call = $this->voiceCallService->startGuestCall($conversation, $guestSessionId, $livekitRoomName);

            return response()->json([
                'success' => true,
                'call' => $call,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function getCallStatus(string $uuid, Request $request)
    {
        $request->validate([
            'guest_session_id' => 'required|string',
        ]);

        $call = VoiceCall::where('uuid', $uuid)
            ->where('caller_guest_session_id', $request->guest_session_id)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'status' => $call->status,
            'call' => $call,
        ]);
    }

    public function cancelCall(string $uuid, Request $request)
    {
        $request->validate([
            'guest_session_id' => 'required|string',
        ]);

        try {
            $call = $this->voiceCallService->cancelCall($uuid, 'guest', null, $request->guest_session_id);
            return response()->json([
                'success' => true,
                'call' => $call,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function getToken(string $uuid, Request $request)
    {
        $request->validate([
            'guest_session_id' => 'required|string',
            'guest_name' => 'nullable|string',
        ]);

        $call = VoiceCall::where('uuid', $uuid)
            ->where('caller_guest_session_id', $request->guest_session_id)
            ->firstOrFail();

        if (!in_array($call->status, [VoiceCall::STATUS_ACCEPTED, VoiceCall::STATUS_CONNECTING, VoiceCall::STATUS_CONNECTED])) {
            return response()->json([
                'success' => false,
                'message' => 'Token can only be requested after call is accepted.',
            ], 400);
        }

        $guestName = $request->guest_name ?: 'Guest ' . ($call->room->room_number ?? '');
        $identity = 'guest_' . $request->guest_session_id;

        $token = $this->liveKitService->createJoinToken($call->livekit_room_name, $identity, $guestName);

        // Mark as connecting
        if ($call->status === VoiceCall::STATUS_ACCEPTED) {
            $this->voiceCallService->markConnecting($uuid);
        }

        return response()->json([
            'success' => true,
            'token' => $token,
            'livekit_url' => env('LIVEKIT_URL', 'ws://192.168.220.223:7880'),
            'livekit_room_name' => $call->livekit_room_name,
        ]);
    }

    public function endCall(string $uuid, Request $request)
    {
        $request->validate([
            'guest_session_id' => 'required|string',
        ]);

        try {
            $call = $this->voiceCallService->endCall($uuid, 'guest', null, $request->guest_session_id);
            return response()->json([
                'success' => true,
                'call' => $call,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
