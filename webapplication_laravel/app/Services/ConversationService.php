<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationUser;
use App\Models\CheckIn;
use Illuminate\Support\Facades\DB;

class ConversationService
{
    /**
     * Find or create active conversation for a guest room session.
     */
    public function getOrCreateGuestConversation(int $businessId, int $branchId, int $roomId, string $guestSessionId, ?string $guestName = null): Conversation
    {
        return DB::transaction(function () use ($businessId, $branchId, $roomId, $guestSessionId, $guestName) {
            $checkIn = CheckIn::with('guest')
                ->where('room_id', $roomId)
                ->where('business_id', $businessId)
                ->where('status', 'checked_in')
                ->latest()
                ->first();

            $checkInId = $checkIn ? $checkIn->id : null;
            $guestNameText = $checkIn?->guest?->name ?? null;

            $conversation = Conversation::findOrCreateRoomConversation(
                $businessId,
                $branchId,
                $roomId,
                $checkInId,
                Conversation::TYPE_ROOM_SERVICE,
                $guestNameText ? "Room {$roomId} Chat ({$guestNameText})" : "Room {$roomId} Chat"
            );

            // Ensure guest participant exists
            $displayName = $guestName ?? ($guestNameText ? "Guest ({$guestNameText})" : "Guest (Room {$roomId})");
            $conversation->addGuestParticipant($guestSessionId, $displayName);

            return $conversation->load(['participants', 'room', 'checkIn', 'lastMessage']);
        });
    }

    /**
     * Assign staff to conversation and add as participant.
     */
    public function assignStaff(Conversation $conversation, int $staffUserId): Conversation
    {
        return DB::transaction(function () use ($conversation, $staffUserId) {
            $conversation->update(['assigned_to' => $staffUserId]);
            $conversation->addStaffParticipant($staffUserId);

            return $conversation->fresh(['participants', 'assignedTo']);
        });
    }

    /**
     * Get conversations list for staff dashboard with filters and search.
     */
    public function getStaffConversations(int $businessId, int $branchId, ?string $status = 'active', ?string $search = null)
    {
        $query = Conversation::with([
            'room',
            'checkIn.guest',
            'lastMessage',
            'assignedTo',
            'participants',
        ])
        ->where('business_id', $businessId)
        ->where('branch_id', $branchId);

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search && trim($search) !== '') {
            $s = '%' . trim($search) . '%';
            $query->where(function ($q) use ($s) {
                $q->whereHas('room', function ($rq) use ($s) {
                    $rq->where('room_number', 'like', $s)
                       ->orWhere('name', 'like', $s);
                })
                ->orWhereHas('checkIn.guest', function ($gq) use ($s) {
                    $gq->where('name', 'like', $s)
                       ->orWhere('phone', 'like', $s);
                })
                ->orWhereHas('messages', function ($mq) use ($s) {
                    $mq->where('message', 'like', $s);
                });
            });
        }

        return $query->orderByDesc('last_message_at')->orderByDesc('updated_at')->get();
    }
}
