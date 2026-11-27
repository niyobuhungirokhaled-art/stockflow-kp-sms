<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Conversation;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Staff Chat Channel by Business & Branch
Broadcast::channel('business.{businessId}.branch.{branchId}.chat', function ($user, $businessId, $branchId) {
    return (int) $user->business_id === (int) $businessId;
});

// Conversation Specific Private Channel for Staff
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    $conversation = Conversation::find($conversationId);
    if (!$conversation) {
        return false;
    }
    return (int) $user->business_id === (int) $conversation->business_id;
});

// Staff voice calls notifications channel
Broadcast::channel('business.{businessId}.branch.{branchId}.voice-calls', function ($user, $businessId, $branchId) {
    return (int) $user->business_id === (int) $businessId && (int) $user->branch_id === (int) $branchId;
});

// Direct user voice call status channel
Broadcast::channel('user.{userId}.voice-calls', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// Guest specific voice call notifications channel
Broadcast::channel('guest-call.{conversationUuid}.{guestSessionId}', function ($user, $conversationUuid, $guestSessionId) {
    return true;
});

// Call specific updates channel
Broadcast::channel('guest-voice-call.{uuid}', function () {
    return true; // Allow guests to listen to their call status
});

Broadcast::channel('ecommerce-chat.{chatId}', function () {
    return true; // Allow customers to listen to their chat
});

// Call specific updates channel
Broadcast::channel('call.{callUuid}', function ($user, $callUuid) {
    return true;
});
