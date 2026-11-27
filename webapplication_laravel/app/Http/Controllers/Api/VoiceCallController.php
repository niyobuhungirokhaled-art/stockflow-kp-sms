<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VoiceCall;
use App\Services\VoiceCallService;
use App\Services\LiveKitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

class VoiceCallController extends Controller
{
    protected VoiceCallService $voiceCallService;
    protected LiveKitService $liveKitService;

    public function __construct(VoiceCallService $voiceCallService, LiveKitService $liveKitService)
    {
        $this->voiceCallService = $voiceCallService;
        $this->liveKitService = $liveKitService;
    }

    public function answerCall(string $uuid, Request $request)
    {
        $user = Auth::user();
        
        try {
            $call = $this->voiceCallService->answerCall($uuid, $user->id);
            $identity = 'staff_' . $user->id;
            $token = $this->liveKitService->createJoinToken($call->livekit_room_name, $identity, $user->name ?? 'Staff');

            return response()->json([
                'success' => true,
                'call' => $call,
                'token' => $token,
                'livekit_url' => env('LIVEKIT_URL', 'ws://192.168.220.223:7880'),
                'livekit_room_name' => $call->livekit_room_name,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function declineCall(string $uuid, Request $request)
    {
        $user = Auth::user();

        try {
            $call = $this->voiceCallService->declineCall($uuid, 'staff', $user->id);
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
        $user = Auth::user();
        $call = VoiceCall::where('uuid', $uuid)->firstOrFail();

        // Ensure user belongs to same business
        if ((int) $user->business_id !== (int) $call->business_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $identity = 'staff_' . $user->id;
        $token = $this->liveKitService->createJoinToken($call->livekit_room_name, $identity, $user->name);

        return response()->json([
            'success' => true,
            'token' => $token,
            'livekit_url' => env('LIVEKIT_URL', 'ws://192.168.220.223:7880'),
            'livekit_room_name' => $call->livekit_room_name,
        ]);
    }

    public function endCall(string $uuid, Request $request)
    {
        $user = Auth::user();

        try {
            $call = $this->voiceCallService->endCall($uuid, 'staff', $user->id);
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

    public function getActiveCall()
    {
        $user = Auth::user();
        $call = VoiceCall::where(function ($q) use ($user) {
                $q->where('caller_id', $user->id)
                  ->orWhere('receiver_id', $user->id);
            })
            ->whereIn('status', [
                VoiceCall::STATUS_INITIATED,
                VoiceCall::STATUS_RINGING,
                VoiceCall::STATUS_ACCEPTED,
                VoiceCall::STATUS_CONNECTING,
                VoiceCall::STATUS_CONNECTED,
                VoiceCall::STATUS_RECONNECTING,
            ])
            ->first();

        return response()->json([
            'success' => true,
            'call' => $call,
        ]);
    }

    public function getCallHistory(Request $request)
    {
        $user = Auth::user();
        $query = VoiceCall::where('business_id', $user->business_id);

        if ($request->has('type')) {
            if ($request->type === 'missed') {
                $query->where('status', VoiceCall::STATUS_MISSED);
            }
        }

        $calls = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json([
            'success' => true,
            'calls' => $calls,
        ]);
    }
}
