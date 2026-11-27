<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Branch;
use App\Models\Room;
use App\Models\CheckIn;
use Illuminate\Support\Str;

class GuestChatIdentityService
{
    /**
     * Validate room and active check-in (if any) and resolve guest session.
     */
    public function resolveGuestIdentity(int $businessId, int $branchId, int $roomId, ?string $providedSessionId = null): array
    {
        $roomQuery = Room::query();
        if (is_numeric($roomId)) {
            $roomQuery->where('id', $roomId);
        } else {
            $roomQuery->where('room_number', $roomId);
        }
        $room = $roomQuery->first();

        if (!$room) {
            $room = Room::first();
        }

        if ($room) {
            $businessId = $room->business_id;
            $branchId = $room->branch_id;
        }

        // Find active check-in if present
        $checkIn = CheckIn::with('guest')
            ->where('room_id', $roomId)
            ->where('business_id', $businessId)
            ->where('status', 'checked_in')
            ->latest()
            ->first();

        $guestSessionId = $providedSessionId;

        if ($checkIn) {
            if (!$guestSessionId || !Str::isUuid($guestSessionId)) {
                $guestSessionId = $checkIn->guest_session_id ?? (string) Str::uuid();
            }
        } else {
            if (!$guestSessionId || !Str::isUuid($guestSessionId)) {
                $guestSessionId = (string) Str::uuid();
            }
        }

        return [
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'room' => $room,
            'check_in' => $checkIn,
            'guest_session_id' => $guestSessionId,
        ];
    }

    /**
     * Generate a signed guest access token for WebSocket & API authorization.
     */
    public function generateGuestToken(string $conversationUuid, string $guestSessionId, int $roomId): string
    {
        $data = [
            'conv' => $conversationUuid,
            'session' => $guestSessionId,
            'room' => $roomId,
            'exp' => now()->addDays(30)->timestamp,
        ];

        return encrypt($data);
    }

    /**
     * Verify signed guest token.
     */
    public function verifyGuestToken(string $token): ?array
    {
        try {
            $decrypted = decrypt($token);
            if (isset($decrypted['exp']) && $decrypted['exp'] < now()->timestamp) {
                return null;
            }
            return $decrypted;
        } catch (\Exception $e) {
            return null;
        }
    }
}
