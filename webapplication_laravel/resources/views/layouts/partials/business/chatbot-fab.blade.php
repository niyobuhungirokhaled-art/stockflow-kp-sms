@php
    $unreadChatCount = 0;
    $canAccessChat = false;
    if (auth()->check()) {
        $user = auth()->user();
        $biz = $user->business;
        $isHotel = $biz && $biz->isHotel();
        $canAccessChat = $isHotel && ($user->isBusinessOwner() || $user->hasPermission('view_reservations') || $user->hasPermission('manage_reservations') || $user->hasPermission('manage_housekeeping') || $user->hasPermission('manage_maintenance') || $user->hasPermission('view_rooms') || $user->hasPermission('view_guests'));
        
        if ($canAccessChat) {
            $bizId = $biz->id;
            $userId = $user->id;
            $unreadChatCount = \App\Models\Message::whereHas('conversation', function($q) use ($bizId) {
                $q->where('business_id', $bizId)->where('status', 'active');
            })
            ->where('sender_type', \App\Models\Message::SENDER_GUEST)
            ->whereDoesntHave('statuses', function($q) use ($userId) {
                $q->where('user_id', $userId)->where('status', 'read');
            })
            ->count();
        }
    }
@endphp
@if($canAccessChat)
<!-- PERSISTENT SMART ANIMATED FLOATING HOTEL CHATBOT FAB BUTTON -->
<div class="sf-floating-chatbot-wrapper" id="sfFloatingChatbot">
    <div class="sf-floating-label">Chats</div>
    <a href="{{ Route::has('tenant.chat-center.index') ? route('tenant.chat-center.index') : '#' }}" class="sf-floating-chatbot-btn {{ $unreadChatCount > 0 ? 'has-new-message' : '' }}" title="Open Chats">
        <i class="bi bi-chat-dots-fill fs-4"></i>
        <span class="sf-floating-badge" id="sf-chat-unread-badge" style="{{ $unreadChatCount > 0 ? 'display: flex;' : 'display: none;' }}">{{ $unreadChatCount }}</span>
    </a>
</div>
@endif
