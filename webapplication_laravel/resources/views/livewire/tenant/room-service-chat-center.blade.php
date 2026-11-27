<div class="sf-smart-chat-root" wire:poll.5s="$refresh">
    <style>
        /* Base Root Dimensions */
        .sf-smart-chat-root {
            margin: -20px -20px -25px -20px;
            height: calc(100vh - 90px);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            display: flex;
            overflow: hidden;
            border-radius: 12px;
            transition: background-color 0.3s ease, border-color 0.3s ease;
        }

        .sf-smart-chat-root * {
            box-sizing: border-box;
        }

        /* -------------------------------------------------------------
           LIGHT THEME (DEFAULT)
           ------------------------------------------------------------- */
        .sf-smart-chat-root {
            background: #f8fafc;
            color: #0f172a;
            border: 1px solid #e2e8f0;
        }

        .sf-sidebar-col {
            width: 320px;
            min-width: 300px;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .sf-sidebar-header {
            padding: 16px 18px;
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
        }

        .sf-sidebar-title {
            color: #0f172a !important;
        }

        .sf-header-badge {
            background: rgba(99, 102, 241, 0.1);
            color: #4f46e5;
            border: 1px solid rgba(99, 102, 241, 0.25);
            font-size: 0.72rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 12px;
        }

        .sf-btn-new-chat {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #ffffff !important;
            border: none;
            border-radius: 20px;
            padding: 6px 14px;
            font-size: 0.78rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 4px;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .sf-btn-new-chat:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.45);
        }

        .sf-search-input {
            background: #f1f5f9 !important;
            color: #0f172a !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 20px !important;
            font-size: 0.8rem !important;
            padding-left: 36px !important;
            height: 36px;
        }

        .sf-search-input::placeholder {
            color: #94a3b8 !important;
        }

        .sf-btn-filter-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .sf-btn-filter-icon:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        .sf-tab-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
            overflow: hidden;
        }

        .sf-tab-pill-btn {
            background: transparent;
            border: 1px solid transparent;
            color: #64748b;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 4px 6px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
            flex: 1;
            text-align: center;
        }

        .sf-tab-pill-btn:hover {
            color: #0f172a;
        }

        .sf-tab-pill-btn.active {
            background: #e0e7ff;
            color: #4338ca;
            border-color: #c7d2fe;
            font-weight: 700;
        }

        .sf-conv-card-item {
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none !important;
            position: relative;
            background: transparent;
        }

        .sf-conv-card-item:hover {
            background: #f8fafc;
        }

        .sf-conv-card-item.selected-active {
            background: #f1f5f9;
            border-left: 4px solid #6366f1;
        }

        .sf-conv-title {
            color: #0f172a !important;
        }

        .sf-conv-time {
            color: #64748b !important;
        }

        .sf-conv-snippet {
            color: #64748b !important;
        }

        .sf-room-icon-badge {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
            color: #ffffff;
            flex-shrink: 0;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.12);
        }

        .sf-unread-badge-circle {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #6366f1;
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 6px rgba(99, 102, 241, 0.3);
            flex-shrink: 0;
        }

        /* Middle Feed Column (Light) */
        .sf-feed-col {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #f8fafc;
            position: relative;
            height: 100%;
            overflow: hidden;
        }

        .sf-feed-header {
            padding: 16px 20px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .sf-feed-header-title {
            color: #0f172a !important;
        }

        .sf-feed-messages-wrapper {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            background-color: #f8fafc;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 32px 32px;
        }

        .sf-date-pill {
            align-self: center;
            background: #ffffff;
            color: #64748b;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 4px 14px;
            font-size: 0.75rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .sf-msg-bubble-guest {
            align-self: flex-start;
            max-width: 72%;
            display: flex;
            gap: 10px;
        }

        .sf-msg-bubble-guest .bubble-box {
            background: #ffffff;
            color: #0f172a;
            border-radius: 0px 16px 16px 16px;
            padding: 12px 16px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .sf-msg-guest-name {
            color: #059669 !important;
        }

        .sf-msg-guest-time {
            color: #94a3b8 !important;
        }

        .sf-msg-bubble-staff {
            align-self: flex-end;
            max-width: 72%;
            display: flex;
            gap: 10px;
            flex-direction: row-reverse;
        }

        .sf-msg-bubble-staff .bubble-box {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            color: #ffffff;
            border-radius: 16px 0px 16px 16px;
            padding: 12px 16px;
            box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);
        }

        .sf-chat-input-bar {
            padding: 12px 20px;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .sf-input-field-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 24px;
            padding: 4px 16px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .sf-input-field-wrapper:focus-within {
            border-color: #6366f1;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }

        .sf-chat-text-input {
            background: transparent !important;
            border: none !important;
            color: #0f172a !important;
            font-size: 0.88rem !important;
            outline: none !important;
            box-shadow: none !important;
            width: 100%;
            padding: 8px 0;
        }

        .sf-chat-text-input::placeholder {
            color: #94a3b8 !important;
        }

        .sf-icon-btn-action {
            background: transparent;
            border: none;
            color: #64748b;
            padding: 6px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color 0.2s ease, background 0.2s ease;
        }

        .sf-icon-btn-action:hover {
            color: #0f172a;
            background: #e2e8f0;
        }

        .sf-send-btn {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #ffffff !important;
            border: none;
            border-radius: 20px;
            padding: 10px 22px;
            font-size: 0.82rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.35);
            cursor: pointer;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .sf-send-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.45);
        }

        /* Right Sidebar (Light) */
        .sf-info-col {
            width: 330px;
            min-width: 300px;
            background: #ffffff;
            border-left: 1px solid #e2e8f0;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 18px;
            height: 100%;
        }

        .sf-glass-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 16px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        }

        .sf-card-title {
            color: #0f172a !important;
        }

        .sf-card-text {
            color: #475569 !important;
        }

        .sf-request-item-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
            transition: all 0.2s ease;
        }

        .sf-request-item-card:hover {
            border-color: #cbd5e1;
            transform: translateY(-1px);
        }

        .sf-req-title {
            color: #0f172a !important;
        }

        .sf-req-subtext {
            color: #64748b !important;
        }

        .sf-btn-view-request {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 0.8rem;
            font-weight: 600;
            width: 100%;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .sf-btn-view-request:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }

        /* -------------------------------------------------------------
           DARK THEME OVERRIDES (html[data-bs-theme="dark"])
           ------------------------------------------------------------- */
        html[data-bs-theme="dark"] .sf-smart-chat-root {
            background: #090e1a;
            color: #f8fafc;
            border-color: rgba(255, 255, 255, 0.08);
        }

        html[data-bs-theme="dark"] .sf-sidebar-col {
            background: #0f172a;
            border-right-color: rgba(255, 255, 255, 0.08);
        }

        html[data-bs-theme="dark"] .sf-sidebar-header {
            background: #0f172a;
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }

        html[data-bs-theme="dark"] .sf-sidebar-title {
            color: #ffffff !important;
        }

        html[data-bs-theme="dark"] .sf-header-badge {
            background: rgba(99, 102, 241, 0.25);
            color: #818cf8;
            border-color: rgba(99, 102, 241, 0.4);
        }

        html[data-bs-theme="dark"] .sf-search-input {
            background: #1e293b !important;
            color: #ffffff !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
        }

        html[data-bs-theme="dark"] .sf-search-input::placeholder {
            color: #64748b !important;
        }

        html[data-bs-theme="dark"] .sf-btn-filter-icon {
            background: #1e293b;
            border-color: rgba(255, 255, 255, 0.12);
            color: #94a3b8;
        }

        html[data-bs-theme="dark"] .sf-btn-filter-icon:hover {
            background: #334155;
            color: #ffffff;
        }

        html[data-bs-theme="dark"] .sf-tab-bar {
            background: #0f172a;
            border-bottom-color: rgba(255, 255, 255, 0.06);
        }

        html[data-bs-theme="dark"] .sf-tab-pill-btn {
            color: #94a3b8;
        }

        html[data-bs-theme="dark"] .sf-tab-pill-btn:hover {
            color: #f1f5f9;
        }

        html[data-bs-theme="dark"] .sf-tab-pill-btn.active {
            background: rgba(99, 102, 241, 0.2);
            color: #a5b4fc;
            border-color: rgba(99, 102, 241, 0.4);
        }

        html[data-bs-theme="dark"] .sf-conv-card-item {
            border-bottom-color: rgba(255, 255, 255, 0.05);
        }

        html[data-bs-theme="dark"] .sf-conv-card-item:hover {
            background: rgba(255, 255, 255, 0.04);
        }

        html[data-bs-theme="dark"] .sf-conv-card-item.selected-active {
            background: rgba(99, 102, 241, 0.18);
            border-left-color: #6366f1;
        }

        html[data-bs-theme="dark"] .sf-conv-title {
            color: #ffffff !important;
        }

        html[data-bs-theme="dark"] .sf-conv-time {
            color: #94a3b8 !important;
        }

        html[data-bs-theme="dark"] .sf-conv-snippet {
            color: #64748b !important;
        }

        html[data-bs-theme="dark"] .sf-feed-col {
            background: #090e1a;
        }

        html[data-bs-theme="dark"] .sf-feed-header {
            background: #0f172a;
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }

        html[data-bs-theme="dark"] .sf-feed-header-title {
            color: #ffffff !important;
        }

        html[data-bs-theme="dark"] .sf-feed-messages-wrapper {
            background-color: #090e1a;
            background-image: radial-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px);
        }

        html[data-bs-theme="dark"] .sf-date-pill {
            background: rgba(30, 41, 59, 0.8);
            color: #94a3b8;
            border-color: rgba(255, 255, 255, 0.08);
        }

        html[data-bs-theme="dark"] .sf-msg-bubble-guest .bubble-box {
            background: #1e293b;
            color: #f8fafc;
            border-color: rgba(255, 255, 255, 0.07);
        }

        html[data-bs-theme="dark"] .sf-msg-guest-name {
            color: #34d399 !important;
        }

        html[data-bs-theme="dark"] .sf-msg-guest-time {
            color: #94a3b8 !important;
        }

        html[data-bs-theme="dark"] .sf-chat-input-bar {
            background: #0f172a;
            border-top-color: rgba(255, 255, 255, 0.08);
        }

        html[data-bs-theme="dark"] .sf-input-field-wrapper {
            background: #1e293b;
            border-color: rgba(255, 255, 255, 0.12);
        }

        html[data-bs-theme="dark"] .sf-input-field-wrapper:focus-within {
            border-color: #6366f1;
            background: #1e293b;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.25);
        }

        html[data-bs-theme="dark"] .sf-chat-text-input {
            color: #ffffff !important;
        }

        html[data-bs-theme="dark"] .sf-chat-text-input::placeholder {
            color: #64748b !important;
        }

        html[data-bs-theme="dark"] .sf-icon-btn-action {
            color: #94a3b8;
        }

        html[data-bs-theme="dark"] .sf-icon-btn-action:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
        }

        html[data-bs-theme="dark"] .sf-info-col {
            background: #0f172a;
            border-left-color: rgba(255, 255, 255, 0.08);
        }

        html[data-bs-theme="dark"] .sf-glass-card {
            background: #1e293b;
            border-color: rgba(255, 255, 255, 0.07);
        }

        html[data-bs-theme="dark"] .sf-card-title {
            color: #ffffff !important;
        }

        html[data-bs-theme="dark"] .sf-card-text {
            color: #94a3b8 !important;
        }

        html[data-bs-theme="dark"] .sf-request-item-card {
            background: #111827;
            border-color: rgba(255, 255, 255, 0.08);
        }

        html[data-bs-theme="dark"] .sf-request-item-card:hover {
            border-color: rgba(99, 102, 241, 0.3);
        }

        html[data-bs-theme="dark"] .sf-req-title {
            color: #ffffff !important;
        }

        html[data-bs-theme="dark"] .sf-req-subtext {
            color: #94a3b8 !important;
        }

        html[data-bs-theme="dark"] .sf-btn-view-request {
            background: #1e293b;
            color: #f1f5f9;
            border-color: rgba(255, 255, 255, 0.12);
        }

        html[data-bs-theme="dark"] .sf-btn-view-request:hover {
            background: #334155;
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.25);
        }
    </style>

    <!-- COLUMN 1: CONVERSATIONS LIST SIDEBAR -->
    <div class="sf-sidebar-col">
        <!-- Sidebar Header -->
        <div class="sf-sidebar-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold sf-sidebar-title mb-0" style="font-size: 1.1rem; letter-spacing: -0.2px;">
                        Conversations</h5>
                    <span class="sf-header-badge">{{ $totalUnread }}</span>
                </div>
                <button type="button" class="sf-btn-new-chat">
                    <i class="bi bi-plus fs-6"></i> New Chat
                </button>
            </div>

            <!-- Search Bar -->
            <div class="d-flex align-items-center gap-2">
                <div class="position-relative flex-grow-1">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary"
                        style="font-size: 0.85rem;"></i>
                    <input type="text" wire:model.live.debounce.300ms="searchQuery"
                        class="form-control sf-search-input" placeholder="Search conversations...">
                </div>
                <button type="button" class="sf-btn-filter-icon" title="Filter"><i class="bi bi-funnel"></i></button>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="sf-tab-bar">
            <button wire:click="$set('activeTab', 'all')"
                class="sf-tab-pill-btn {{ $activeTab === 'all' ? 'active' : '' }}">All</button>
            <button wire:click="$set('activeTab', 'unread')"
                class="sf-tab-pill-btn {{ $activeTab === 'unread' ? 'active' : '' }}">
                Unread <span class="badge rounded-circle font-micro ms-1"
                    style="background: rgba(239, 68, 68, 0.2); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.3); font-size: 0.65rem; padding: 2px 6px;">12</span>
            </button>
            <button wire:click="$set('activeTab', 'rooms')"
                class="sf-tab-pill-btn {{ $activeTab === 'rooms' ? 'active' : '' }}">Rooms</button>
            <button wire:click="$set('activeTab', 'requests')"
                class="sf-tab-pill-btn {{ $activeTab === 'requests' ? 'active' : '' }}">Requests</button>
        </div>

        <!-- Conversations Items List -->
        <div class="flex-grow-1 overflow-y-auto">
            @if ($dbConversations->isNotEmpty())
                @foreach ($dbConversations as $conv)
                    @php
                        $isSel = $selectedConversationId == $conv->id;
                        $rNum = $conv->room->room_number ?? ($conv->room->name ?? (string) $conv->room_id);
                        $gName = $conv->checkIn->guest->full_name ?? 'Guest';
                        $lastMsgText = $conv->lastMessage
                            ? mb_strimwidth($conv->lastMessage->message, 0, 32, '...')
                            : 'Hakuna ujumbe bado';
                        $tStr = $conv->last_message_at ? $conv->last_message_at->diffForHumans(null, true, true) : '';
                        $unr = $conv->unread_count ?? 0;
                    @endphp
                    <div wire:click="selectConversation({{ $conv->id }})"
                        class="sf-conv-card-item {{ $isSel ? 'selected-active' : '' }}">
                        <div class="sf-room-icon-badge"
                            style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);">
                            <i class="bi bi-door-open me-0.5"></i> {{ $rNum }}
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <h6 class="fw-bold sf-conv-title mb-0 text-truncate" style="font-size: 0.9rem;">Room
                                    {{ $rNum }}</h6>
                                <small class="sf-conv-time" style="font-size: 0.74rem;">{{ $tStr }}</small>
                            </div>
                            <p class="sf-conv-snippet small mb-0 text-truncate" style="font-size: 0.8rem;">
                                {{ $lastMsgText }}</p>
                        </div>
                        @if ($unr > 0)
                            <span class="sf-unread-badge-circle">{{ $unr }}</span>
                        @endif
                    </div>
                @endforeach
            @else
                <div class="text-center py-5 px-3">
                    <i class="bi bi-chat-dots text-secondary fs-1 opacity-25 mb-2 d-block"></i>
                    <h6 class="fw-bold sf-card-title mb-1" style="font-size: 0.9rem;">Hakuna Chat Zilizopo</h6>
                    <p class="small sf-conv-snippet font-micro text-secondary mb-0">Wageni wanapotuma jumbe au maombi ya vyumbani, zitaonekana hapa.</p>
                </div>
            @endif
        </div>

        <div class="p-3 border-top border-secondary border-opacity-10">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" wire:model.live="showArchived" id="chkShowArchived">
                <label class="form-check-label sf-conv-snippet font-micro" for="chkShowArchived">Show archived</label>
            </div>
        </div>
    </div>

    <!-- COLUMN 2: MIDDLE CHAT FEED PANEL -->
    <div class="sf-feed-col">
        @if ($selectedConvObj)
            @php
                $isDemo = is_array($selectedConvObj);
                $rNum = $isDemo
                    ? $selectedConvObj['room_number']
                    : $selectedConvObj->room->room_number ?? $selectedConvObj->room_id;
                $titleName = $isDemo ? $selectedConvObj['title'] : "Room {$rNum}";
                $gData = $isDemo
                    ? $selectedConvObj['guest']
                    : [
                        'name' => $selectedConvObj->checkIn->guest->full_name ?? 'John Doe',
                        'initials' => 'JD',
                        'room' => "Room {$rNum} • Floor 2",
                        'status' => 'Checked In',
                        'phone1' => '+255 712 345 678',
                        'phone2' => '+255 712 345 678',
                        'email' => 'john.doe@email.com',
                        'checkin' => 'May 24, 2024',
                    ];
            @endphp

            <!-- Header -->
            <div class="sf-feed-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="sf-room-icon-badge"
                        style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);">
                        <i class="bi bi-door-open me-0.5"></i> {{ $rNum }}
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="fw-bold sf-feed-header-title mb-0" style="font-size: 1.1rem;">
                                {{ $titleName }}</h5>
                            <span class="badge rounded-pill font-micro px-2.5 py-1"
                                style="background: rgba(34, 197, 94, 0.18); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3);">●
                                Active</span>
                        </div>
                        <small class="sf-card-text font-micro"><i class="bi bi-layers me-1"></i> Floor 2 • <i
                                class="bi bi-people me-1"></i> 2 Guests</small>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button"
                        class="btn btn-sm btn-outline-secondary rounded-circle sf-btn-filter-icon p-2"
                        title="Assign Staff"><i class="bi bi-person-plus"></i></button>
                    <button type="button" wire:click="startCallToGuest({{ $selectedConversationId }})"
                        class="btn btn-sm btn-outline-secondary rounded-circle sf-btn-filter-icon p-2"
                        title="Call Guest"><i class="bi bi-telephone"></i></button>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary rounded-pill sf-btn-filter-icon px-3"
                            style="width:auto;" data-bs-toggle="dropdown">More <i
                                class="bi bi-chevron-down ms-1"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li><a class="dropdown-item" href="#" wire:click.prevent="closeConversation">Close
                                    Conversation</a></li>
                            <li><a class="dropdown-item" href="#">Archive Chat</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Feed Area -->
            <div class="sf-feed-messages-wrapper" id="sfChatFeedWrapper">
                <div class="sf-date-pill font-micro">
                    Today
                </div>

                @if (!$isDemo && $messagesList->isNotEmpty())
                    @foreach ($messagesList as $msg)
                        @if ($msg->sender_type === 'system')
                            <div class="d-flex justify-content-center my-2">
                                <div class="sf-date-pill font-micro"
                                    style="background: rgba(30, 41, 59, 0.9); border: 1px solid rgba(255,255,255,0.08); padding: 4px 14px; border-radius: 12px; font-size: 0.76rem;">
                                    {{ $msg->message }}
                                </div>
                            </div>
                        @elseif($msg->sender_type === 'guest')
                            <div class="sf-msg-bubble-guest">
                                <div class="rounded-circle bg-success bg-opacity-20 text-success d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 36px; height: 36px;">
                                    <i class="bi bi-person-fill fs-5"></i>
                                </div>
                                <div>
                                    <div class="bubble-box">
                                        <div class="font-micro fw-bold sf-msg-guest-name mb-1">{{ $gData['name'] }}
                                            (Guest)</div>
                                        <div style="font-size: 0.92rem; line-height: 1.45;">{{ $msg->message }}</div>
                                        <div class="text-end font-micro sf-msg-guest-time mt-1"
                                            style="font-size: 0.68rem;">{{ $msg->created_at->format('h:i A') }}</div>
                                    </div>
                                    <button type="button" wire:click="$set('replyToMessageId', {{ $msg->id }})"
                                        class="btn btn-link btn-sm p-0 text-secondary font-micro text-decoration-none mt-1"
                                        style="font-size: 0.72rem; color: #94a3b8 !important;">↩ Reply</button>
                                </div>
                            </div>
                        @else
                            <div class="sf-msg-bubble-staff">
                                <div class="rounded-circle text-white d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 36px; height: 36px; background: #6366f1;">
                                    <i class="bi bi-person-circle fs-5"></i>
                                </div>
                                <div class="d-flex flex-column align-items-end">
                                    <div class="bubble-box">
                                        <div class="font-micro fw-bold text-white-50 mb-1">Reception •
                                            {{ $msg->sender?->name ?? 'Staff' }}</div>
                                        <div style="font-size: 0.92rem; line-height: 1.45;">{{ $msg->message }}</div>
                                        <div class="text-end font-micro text-white-50 mt-1 d-flex align-items-center justify-content-end gap-1"
                                            style="font-size: 0.68rem;">
                                            <span>{{ $msg->created_at->format('h:i A') }}</span>
                                            <i class="bi bi-check2-all text-info fw-bold fs-6"></i>
                                        </div>
                                    </div>
                                    <button type="button" wire:click="$set('replyToMessageId', {{ $msg->id }})"
                                        class="btn btn-link btn-sm p-0 text-secondary font-micro text-decoration-none mt-1"
                                        style="font-size: 0.72rem; color: #94a3b8 !important;">↩ Reply</button>
                                </div>
                            </div>
                        @endif
                    @endforeach
                @elseif($isDemo && isset($selectedConvObj['messages']))
                    @foreach ($selectedConvObj['messages'] as $msg)
                        @if ($msg['sender_type'] === 'guest')
                            <div class="sf-msg-bubble-guest">
                                <div class="rounded-circle bg-success bg-opacity-20 text-success d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 36px; height: 36px;">
                                    <i class="bi bi-person-fill fs-5"></i>
                                </div>
                                <div class="bubble-box">
                                    <div class="font-micro fw-bold sf-msg-guest-name mb-1">{{ $msg['sender_name'] }}
                                    </div>
                                    <div style="font-size: 0.92rem; line-height: 1.45;">{{ $msg['text'] }}</div>
                                    <div class="text-end font-micro sf-msg-guest-time mt-1"
                                        style="font-size: 0.68rem;">{{ $msg['time'] }}</div>
                                </div>
                            </div>
                        @else
                            <div class="sf-msg-bubble-staff">
                                <div class="rounded-circle text-white d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 36px; height: 36px; background: #6366f1;">
                                    <i class="bi bi-person-circle fs-5"></i>
                                </div>
                                <div class="bubble-box">
                                    <div class="font-micro fw-bold text-white-50 mb-1">{{ $msg['sender_name'] }}</div>
                                    <div style="font-size: 0.92rem; line-height: 1.45;">{{ $msg['text'] }}</div>
                                    <div class="text-end font-micro text-white-50 mt-1 d-flex align-items-center justify-content-end gap-1"
                                        style="font-size: 0.68rem;">
                                        <span>{{ $msg['time'] }}</span>
                                        <i class="bi bi-check2-all text-info fw-bold fs-6"></i>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                @endif
            </div>

            <!-- Input Bar -->
            <form wire:submit.prevent="sendMessage" class="sf-chat-input-bar">
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="sf-icon-btn-action" title="Attach file"><i
                            class="bi bi-paperclip fs-5"></i></button>
                    <button type="button" class="sf-icon-btn-action" title="Attach image"><i
                            class="bi bi-image fs-5"></i></button>
                    <button type="button" class="sf-icon-btn-action" title="Emoji"><i
                            class="bi bi-emoji-smile fs-5"></i></button>
                </div>

                <div class="sf-input-field-wrapper">
                    <input type="text" wire:model="messageText" class="sf-chat-text-input"
                        placeholder="Type your message..." autocomplete="off">
                    <button type="button" class="sf-icon-btn-action ms-1" title="Voice note"><i
                            class="bi bi-mic fs-5"></i></button>
                </div>

                <button type="submit" class="sf-send-btn">
                    <i class="bi bi-send-fill"></i> Send
                </button>
            </form>
        @else
            <div class="d-flex flex-column align-items-center justify-content-center h-100 sf-card-text">
                <i class="bi bi-chat-left-dots fs-1 opacity-25 mb-3"></i>
                <h5 class="fw-bold sf-card-title">StockFlowKP ChatBolt Hub</h5>
                <p class="small text-center sf-card-text" style="max-width: 350px;">Chagua chumba kutoka kwenye orodha
                    ya pembeni kuanza kuzungumza na mgeni.</p>
            </div>
        @endif
    </div>

    <!-- COLUMN 3: RIGHT SIDEBAR (GUEST & REQUESTS INFO) -->
    <div class="sf-info-col">
        @if ($selectedConvObj)
            @php
                $isDemo = is_array($selectedConvObj);
                $gData = $isDemo
                    ? $selectedConvObj['guest']
                    : [
                        'name' => $selectedConvObj->checkIn->guest->full_name ?? 'John Doe',
                        'initials' => 'JD',
                        'room' =>
                            'Room ' . ($selectedConvObj->room->room_number ?? $selectedConvObj->room_id) . ' • Floor 2',
                        'status' => 'Checked In',
                        'phone1' => '+255 712 345 678',
                        'phone2' => '+255 712 345 678',
                        'email' => 'john.doe@email.com',
                        'checkin' => 'May 24, 2024',
                    ];
                $reqs = $isDemo ? $selectedConvObj['requests'] ?? [] : [];
            @endphp

            <!-- Card 1: Guest Information -->
            <div class="sf-glass-card">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold fs-5 shadow-sm"
                        style="width: 48px; height: 48px; background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); flex-shrink: 0;">
                        {{ $gData['initials'] }}
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <h6 class="fw-bold sf-card-title mb-0 text-truncate" style="font-size: 0.95rem;">
                            {{ $gData['name'] }}</h6>
                        <small class="sf-card-text font-micro d-block text-truncate">{{ $gData['room'] }}</small>
                    </div>
                    <span class="badge rounded-pill font-micro px-2 py-1"
                        style="background: rgba(34, 197, 94, 0.18); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3);">●
                        {{ $gData['status'] }}</span>
                </div>

                <div class="d-flex flex-column gap-2 sf-card-text font-micro">
                    <div class="d-flex align-items-center gap-2"><i class="bi bi-telephone text-primary"></i>
                        <span>{{ $gData['phone1'] }}</span></div>
                    <div class="d-flex align-items-center gap-2"><i class="bi bi-telephone text-primary"></i>
                        <span>{{ $gData['phone2'] }}</span></div>
                    <div class="d-flex align-items-center gap-2"><i class="bi bi-envelope text-primary"></i>
                        <span>{{ $gData['email'] }}</span></div>
                    <div class="d-flex align-items-center gap-2"><i class="bi bi-calendar-event text-primary"></i>
                        <span>Check-in: {{ $gData['checkin'] }}</span></div>
                </div>
            </div>

            <!-- Card 2: Active Requests -->
            <div class="sf-glass-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold sf-card-title mb-0" style="font-size: 0.95rem;">Active Requests</h6>
                    <span class="badge rounded-circle px-2 py-1 font-micro"
                        style="background: #6366f1; color: #fff;">{{ count($reqs) }}</span>
                </div>

                <div class="d-flex flex-column gap-3">
                    @forelse($reqs as $rq)
                        <div class="sf-request-item-card">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong class="sf-req-title font-micro"
                                    style="font-size: 0.88rem; font-weight: 700;">{{ $rq['title'] }}</strong>
                                @if (strtolower($rq['status']) === 'pending')
                                    <span class="badge font-micro px-2.5 py-1"
                                        style="background: rgba(245, 158, 11, 0.18); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.35); border-radius: 20px;">Pending</span>
                                @elseif(strtolower($rq['status']) === 'in progress')
                                    <span class="badge font-micro px-2.5 py-1"
                                        style="background: rgba(16, 185, 129, 0.18); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.35); border-radius: 20px;">In
                                        Progress</span>
                                @else
                                    <span class="badge font-micro px-2.5 py-1"
                                        style="background: rgba(59, 130, 246, 0.18); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.35); border-radius: 20px;">{{ $rq['status'] }}</span>
                                @endif
                            </div>

                            <div class="sf-req-subtext font-micro mb-1" style="font-size: 0.78rem;">
                                Requested: <span>{{ $rq['requested'] }}</span>
                            </div>

                            <div class="sf-req-subtext font-micro mb-3" style="font-size: 0.78rem;">
                                Priority:
                                @if (strtolower($rq['priority']) === 'medium')
                                    <span class="fw-bold text-primary">Medium</span>
                                @elseif(strtolower($rq['priority']) === 'high')
                                    <span class="fw-bold text-danger">High</span>
                                @else
                                    <span class="fw-bold text-info">Low</span>
                                @endif
                            </div>

                            <button type="button" class="sf-btn-view-request">
                                View Request
                            </button>
                        </div>
                    @empty
                        <div class="p-3 rounded-3 text-center sf-card-text small font-micro">
                            Hakuna maombi ya sasa.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Card 3: Conversation Info -->
            <div class="sf-glass-card">
                <h6 class="fw-bold sf-card-title mb-3" style="font-size: 0.95rem;">Conversation info</h6>
                <div class="d-flex flex-column gap-2 sf-card-text font-micro mb-3">
                    <div class="d-flex justify-content-between"><span>Started</span> <strong
                            class="sf-card-title">Today, 10:20 AM</strong></div>
                    <div class="d-flex justify-content-between"><span>By</span> <strong
                            class="sf-card-title">{{ $gData['name'] }} (Guest)</strong></div>
                    <div class="d-flex justify-content-between"><span>Assigned to</span> <strong
                            class="text-primary">Reception</strong></div>
                    <div class="d-flex justify-content-between"><span>ID</span> <strong
                            class="sf-card-text font-mono">#CONV-204-0524</strong></div>
                </div>
                <button type="button" wire:click="closeConversation"
                    class="btn btn-sm btn-outline-danger w-100 rounded-pill font-micro fw-bold py-2"
                    style="border-color: #ef4444; color: #f87171;">Close Conversation</button>
            </div>
        @else
            <div class="d-flex flex-column align-items-center justify-content-center h-100 p-4 text-center text-secondary opacity-75">
                <i class="bi bi-info-circle fs-3 opacity-50 mb-2"></i>
                <span class="font-micro d-block">Taarifa za mgeni zitaonekana hapa pale utakapochagua mazungumzo.</span>
            </div>
        @endif
    </div>

    <!-- INCOMING CALL MODAL OVERLAY -->
    @if ($incomingCall)
        <div
            style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(9, 14, 26, 0.95); z-index: 99999; display: flex; align-items: center; justify-content: center; color: #ffffff; font-family: sans-serif;">
            <div
                style="background: #0f172a; border: 1px solid #10b981; border-radius: 20px; padding: 30px; width: 90%; max-width: 360px; text-align: center; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);">
                <div
                    style="font-size: 0.72rem; color: #10b981; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 15px;">
                    Incoming Audio Call</div>
                <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-4"
                    style="width: 90px; height: 90px; background: linear-gradient(135deg, #059669 0%, #10b981 100%);">
                    <i class="bi bi-person-fill text-white fs-1"></i>
                </div>
                <h4 class="fw-bold mb-1">Room {{ $incomingCall['room_number'] }}</h4>
                <p class="text-white-50 small mb-4">{{ $incomingCall['caller_name'] }}</p>

                <div class="d-flex align-items-center justify-content-center gap-4">
                    <button type="button" wire:click="declineIncomingCall"
                        class="btn rounded-circle d-flex align-items-center justify-content-center"
                        style="width: 52px; height: 52px; background: #ef4444; color: #ffffff; border: none; cursor: pointer;">
                        <i class="bi bi-telephone-x-fill text-white fs-4"></i>
                    </button>
                    <button type="button" wire:click="answerIncomingCall"
                        class="btn rounded-circle d-flex align-items-center justify-content-center"
                        style="width: 52px; height: 52px; background: #10b981; color: #ffffff; border: none; cursor: pointer;">
                        <i class="bi bi-telephone-fill text-white fs-4"></i>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ACTIVE CALL MODAL OVERLAY -->
    @if ($activeCall)
        <div
            style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(9, 14, 26, 0.97); z-index: 99998; display: flex; align-items: center; justify-content: center; color: #ffffff; font-family: sans-serif;">
            <div
                style="background: #0f172a; border: 1px solid #6366f1; border-radius: 20px; padding: 30px; width: 90%; max-width: 360px; text-align: center; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);">
                <div
                    style="font-size: 0.72rem; color: #6366f1; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 15px;">
                    Active Voice Call</div>
                <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-4"
                    style="width: 90px; height: 90px; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);">
                    <i class="bi bi-person-circle text-white fs-1"></i>
                </div>
                <h4 class="fw-bold mb-1">Room {{ $activeCall['room_id'] ?? '' }}</h4>
                <p class="text-white-50 small mb-3">
                    {{ $callStatus === 'ringing' ? 'Ringing...' : ($callStatus === 'connecting' ? 'Connecting...' : 'Connected') }}
                </p>

                <div id="staffCallTimer"
                    style="font-size: 1.4rem; font-weight: 700; letter-spacing: 1px; color: #6366f1; margin: 15px 0;">
                    00:00</div>

                <div class="d-flex align-items-center justify-content-center gap-3">
                    <button type="button" id="staffMuteBtn"
                        class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center"
                        style="width: 44px; height: 44px; border-color: rgba(255,255,255,0.2);">
                        <i id="staffMuteIcon" class="bi bi-mic-fill text-white fs-5"></i>
                    </button>
                    <button type="button" wire:click="endActiveCall"
                        class="btn rounded-circle d-flex align-items-center justify-content-center"
                        style="width: 54px; height: 54px; background: #ef4444; border: none; cursor: pointer;">
                        <i class="bi bi-telephone-x-fill text-white fs-4"></i>
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>

<!-- LiveKit client SDK CDN -->
<script src="https://unpkg.com/livekit-client/dist/livekit-client.umd.min.js"></script>

@if ($pendingAutoAnswerData)
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const payload = @json($pendingAutoAnswerData);
            setTimeout(function() {
                if (typeof connectStaffToLiveKit === 'function') {
                    console.log('🚀 [AUTO ANSWER LIVEKIT CONNECT]', payload);
                    connectStaffToLiveKit(payload.token, payload.livekit_url, payload.room_name, payload
                        .call_uuid);
                }
            }, 500);
        });
    </script>
@endif

<script>
    document.addEventListener('livewire:initialized', () => {
        const scrollToBottom = () => {
            const wrapper = document.getElementById('sfChatFeedWrapper');
            if (wrapper) {
                wrapper.scrollTop = wrapper.scrollHeight;
            }
        };

        scrollToBottom();

        Livewire.on('chat-scrolled-to-bottom', () => {
            setTimeout(scrollToBottom, 100);
        });

        // 📡 REAL-TIME REVERB WEBSOCKET LISTENERS
        const setupEchoListeners = () => {
            if (typeof window.Echo !== 'undefined') {
                console.log('📡 [LIVEWIRE CHAT CENTER] Subscribing to Reverb channels for live updates...');

                const handleRealtimeUpdate = (data) => {
                    console.log('⚡ [CHAT CENTER REALTIME EVENT RECEIVED]', data);
                    try {
                        const audioCtx = new(window.AudioContext || window.webkitAudioContext)();
                        const osc = audioCtx.createOscillator();
                        const gain = audioCtx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(587.33, audioCtx.currentTime);
                        osc.frequency.exponentialRampToValueAtTime(880, audioCtx.currentTime + 0.15);
                        gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.3);
                        osc.connect(gain);
                        gain.connect(audioCtx.destination);
                        osc.start();
                        osc.stop(audioCtx.currentTime + 0.3);
                    } catch (e) {}
                    Livewire.dispatch('refreshChatCenter');
                    setTimeout(scrollToBottom, 150);
                };

                window.Echo.channel('hotel-room-service')
                    .listen('.NewRoomServiceRequestEvent', handleRealtimeUpdate)
                    .listen('NewRoomServiceRequestEvent', handleRealtimeUpdate)
                    .listen('.MessageSent', handleRealtimeUpdate)
                    .listen('MessageSent', handleRealtimeUpdate);

                window.Echo.channel('hotel-reservations')
                    .listen('.MessageSent', handleRealtimeUpdate)
                    .listen('MessageSent', handleRealtimeUpdate);
            } else {
                setTimeout(setupEchoListeners, 500);
            }
        };

        setupEchoListeners();

        // --- LiveKit & Synthesized Ringtone JS Helpers ---
        let staffLiveKitRoom = null;
        let staffTimerInterval = null;
        let staffSeconds = 0;
        let staffAudioCtx = null;
        let staffRingInterval = null;
        let staffMuted = false;

        const playStaffIncomingRing = () => {
            try {
                staffAudioCtx = new(window.AudioContext || window.webkitAudioContext)();
                const gain = staffAudioCtx.createGain();
                gain.gain.setValueAtTime(0.12, staffAudioCtx.currentTime);
                gain.connect(staffAudioCtx.destination);

                const pulse = () => {
                    if (!staffAudioCtx || staffAudioCtx.state === 'closed') return;
                    const osc = staffAudioCtx.createOscillator();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(587.33, staffAudioCtx.currentTime);
                    osc.frequency.setValueAtTime(880, staffAudioCtx.currentTime + 0.15);
                    osc.connect(gain);
                    osc.start();
                    osc.stop(staffAudioCtx.currentTime + 0.5);
                };
                pulse();
                staffRingInterval = setInterval(pulse, 1500);
            } catch (e) {}
        };

        const stopStaffIncomingRing = () => {
            if (staffRingInterval) {
                clearInterval(staffRingInterval);
                staffRingInterval = null;
            }
            if (staffAudioCtx) {
                staffAudioCtx.close().catch(() => {});
                staffAudioCtx = null;
            }
        };

        Livewire.on('play-incoming-ringtone', () => {
            playStaffIncomingRing();
        });

        Livewire.on('stop-incoming-ringtone', () => {
            stopStaffIncomingRing();
        });

        Livewire.on('connect-staff-livekit', (payload) => {
            const data = Array.isArray(payload) ? payload[0] : payload;
            connectStaffToLiveKit(data.token, data.livekit_url, data.room_name, data.call_uuid);
        });

        Livewire.on('teardown-livekit-call', () => {
            teardownStaffCall();
        });

        async function connectStaffToLiveKit(token, livekitUrl, roomName, callUuid = null) {
            try {
                if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                    const tempStream = await navigator.mediaDevices.getUserMedia({
                        audio: true
                    });
                    tempStream.getTracks().forEach(t => t.stop());
                }

                const room = new LiveKitClient.Room({
                    adaptiveStream: false,
                    dynacast: false
                });
                staffLiveKitRoom = room;

                room.on(LiveKitClient.RoomEvent.TrackSubscribed, (track) => {
                    if (track.kind === 'audio') {
                        console.log('[LiveKit Staff] Remote audio subscribed');
                        const el = track.attach();
                        el.autoplay = true;
                        el.playsInline = true;
                        el.volume = 1;
                        document.body.appendChild(el);
                        el.play?.().catch(() => {});
                    }
                });

                room.on(LiveKitClient.RoomEvent.Disconnected, () => {
                    Livewire.dispatch('teardown-livekit-call');
                });

                await room.connect(livekitUrl, token);
                try {
                    const micPublication = await room.localParticipant.setMicrophoneEnabled(true);
                    console.log('[LiveKit Staff] Microphone published:', Boolean(micPublication));
                } catch (micErr) {
                    console.warn('[LiveKit Staff] Microphone enable warning:', micErr);
                }

                // Start call duration timer
                staffSeconds = 0;
                if (staffTimerInterval) clearInterval(staffTimerInterval);
                staffTimerInterval = setInterval(() => {
                    staffSeconds++;
                    const timerEl = document.getElementById('staffCallTimer');
                    if (timerEl) {
                        const min = String(Math.floor(staffSeconds / 60)).padStart(2, '0');
                        const sec = String(staffSeconds % 60).padStart(2, '0');
                        timerEl.innerText = `${min}:${sec}`;
                    }
                }, 1000);

                // Setup Mute toggle
                const muteBtn = document.getElementById('staffMuteBtn');
                const muteIcon = document.getElementById('staffMuteIcon');
                if (muteBtn) {
                    muteBtn.addEventListener('click', () => {
                        staffMuted = !staffMuted;
                        room.localParticipant.setMicrophoneEnabled(!staffMuted);
                        if (staffMuted) {
                            muteBtn.classList.add('btn-danger');
                            muteBtn.classList.remove('btn-outline-secondary');
                            muteIcon.className = 'bi bi-mic-mute-fill text-white fs-5';
                        } else {
                            muteBtn.classList.add('btn-outline-secondary');
                            muteBtn.classList.remove('btn-danger');
                            muteIcon.className = 'bi bi-mic-fill text-white fs-5';
                        }
                    });
                }

            } catch (err) {
                console.error("LiveKit connection failure:", err);
                endStaffCallOnServer(callUuid);
                alert(
                    `Unable to connect to LiveKit Audio Server (${livekitUrl}). Please ensure LIVEKIT_URL in .env points to an active LiveKit instance.`);
                teardownStaffCall();
                if (typeof Livewire !== 'undefined') {
                    Livewire.dispatch('teardown-livekit-call');
                }
            }
        }

        function endStaffCallOnServer(callUuid) {
            if (!callUuid) return;

            fetch(`${window.location.origin}/tenant/voice-calls/${callUuid}/end`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                }
            }).catch(error => console.error('Failed to end failed LiveKit call:', error));
        }

        function teardownStaffCall() {
            stopStaffIncomingRing();
            if (staffTimerInterval) {
                clearInterval(staffTimerInterval);
                staffTimerInterval = null;
            }
            if (staffLiveKitRoom) {
                staffLiveKitRoom.disconnect();
                staffLiveKitRoom = null;
            }
            document.querySelectorAll('audio').forEach(el => el.remove());
        }
    });
</script>
