<?php

namespace App\Livewire\Tenant;

use Livewire\Component;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\ConversationService;
use App\Services\ChatMessageService;
use App\Services\MessageStatusService;
use App\Events\Chat\TypingEvent;
use Illuminate\Support\Facades\Auth;

class RoomServiceChatCenter extends Component
{
    public ?int $selectedConversationId = null;
    public string $searchQuery = '';
    public string $activeTab = 'all'; // 'all' | 'unread' | 'rooms' | 'requests'
    public string $messageText = '';
    public bool $showArchived = false;

    public ?int $replyToMessageId = null;
    public ?string $replyToPreviewText = null;

    // Voice Call properties
    public $incomingCall = null;
    public $activeCall = null;
    public $callStatus = null; 

    public function getListeners()
    {
        $user = Auth::user();
        if (!$user) {
            return [];
        }

        $channel = "business.{$user->business_id}.branch.{$user->branch_id}.chat";
        $callChannel = "business.{$user->business_id}.branch.{$user->branch_id}.voice-calls";

        return [
            "echo-private:{$channel},MessageSent" => 'onMessageSent',
            "echo-private:{$channel},MessageDelivered" => 'onMessageDelivered',
            "echo-private:{$channel},MessageRead" => 'onMessageRead',
            "echo-private:{$channel},TypingEvent" => 'onTypingEvent',
            
            // Reverb Voice Call Listeners
            "echo-private:{$callChannel},VoiceCallRinging" => 'onVoiceCallRinging',
            "echo-private:{$callChannel},VoiceCallAnswered" => 'onVoiceCallAnswered',
            "echo-private:{$callChannel},VoiceCallEnded" => 'onVoiceCallEnded',
            "echo-private:{$callChannel},VoiceCallCancelled" => 'onVoiceCallCancelled',
            "echo-private:{$callChannel},VoiceCallDeclined" => 'onVoiceCallDeclined',
            "echo-private:{$callChannel},VoiceCallMissed" => 'onVoiceCallMissed',
            
            "echo:hotel-room-service,NewRoomServiceRequestEvent" => 'onMessageSent',
            "echo:hotel-room-service,.NewRoomServiceRequestEvent" => 'onMessageSent',
            "echo:hotel-room-service,MessageSent" => 'onMessageSent',
            "echo:hotel-room-service,.MessageSent" => 'onMessageSent',
            "echo:hotel-reservations,MessageSent" => 'onMessageSent',
            "echo:hotel-reservations,.MessageSent" => 'onMessageSent',
            "refreshChatCenter" => '$refresh',
        ];
    }

    public function mount(?int $c = null)
    {
        if ($c) {
            $this->selectConversation($c);
        }

        $autoUuid = request()->get('auto_answer_uuid');
        if ($autoUuid) {
            $this->answerCallByUuid($autoUuid);
        }
    }

    public $pendingAutoAnswerData = null;

    public function answerCallByUuid(string $callUuid)
    {
        $user = Auth::user();
        if (!$user) return;

        try {
            $voiceCallService = app(\App\Services\VoiceCallService::class);
            $call = $voiceCallService->answerCall($callUuid, $user->id);

            $this->selectConversation($call->conversation_id);

            $liveKitService = app(\App\Services\LiveKitService::class);
            $identity = 'staff_' . $user->id;
            $token = $liveKitService->createJoinToken($call->livekit_room_name, $identity, $user->name);

            $this->activeCall = $call->toArray();
            $this->callStatus = 'accepted';
            $this->incomingCall = null;

            $this->pendingAutoAnswerData = [
                'token' => $token,
                'livekit_url' => env('LIVEKIT_URL', 'ws://192.168.220.223:7880'),
                'room_name' => $call->livekit_room_name,
                'call_uuid' => $call->uuid,
            ];

            $this->dispatch('stop-incoming-ringtone');
            $this->dispatch('connect-staff-livekit', $this->pendingAutoAnswerData);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error answering call by UUID: ' . $e->getMessage());
        }
    }

    public function selectConversation(int $id)
    {
        $this->selectedConversationId = $id;
        $this->replyToMessageId = null;
        $this->replyToPreviewText = null;

        $user = Auth::user();
        if ($user) {
            $conversation = Conversation::find($id);
            if ($conversation) {
                app(ConversationService::class)->assignStaff($conversation, $user->id);
                app(MessageStatusService::class)->markConversationAsRead($conversation, $user->id);
            }
        }
    }

    public function sendMessage()
    {
        if (empty(trim($this->messageText))) {
            return;
        }

        $user = Auth::user();
        if (!$user) {
            return;
        }

        if ($this->selectedConversationId) {
            $conversation = Conversation::find($this->selectedConversationId);
            if ($conversation) {
                app(ChatMessageService::class)->sendStaffMessage(
                    $conversation,
                    $user->id,
                    $this->messageText,
                    $this->replyToMessageId,
                    Message::TYPE_TEXT
                );
            }
        }

        $this->messageText = '';
        $this->replyToMessageId = null;
        $this->replyToPreviewText = null;

        $this->dispatch('chat-scrolled-to-bottom');
    }

    public function closeConversation()
    {
        if (!$this->selectedConversationId) return;

        $user = Auth::user();
        $conversation = Conversation::find($this->selectedConversationId);
        if ($conversation) {
            $conversation->close();
            app(ChatMessageService::class)->sendSystemMessage($conversation, "Conversation was closed by {$user->name}.");
        }
    }

    public function onMessageSent($payload)
    {
        $this->dispatch('chat-scrolled-to-bottom');
    }

    public function onVoiceCallRinging($payload)
    {
        $this->incomingCall = $payload;
        $this->callStatus = 'ringing';
        $this->dispatch('play-incoming-ringtone');
    }

    public function onVoiceCallAnswered($payload)
    {
        if ($this->incomingCall && $this->incomingCall['call_uuid'] === $payload['call_uuid']) {
            $this->incomingCall = null;
        }
        $this->dispatch('stop-incoming-ringtone');
    }

    public function onVoiceCallEnded($payload)
    {
        $this->incomingCall = null;
        $this->activeCall = null;
        $this->callStatus = null;
        $this->dispatch('stop-incoming-ringtone');
        $this->dispatch('teardown-livekit-call');
    }

    public function onVoiceCallCancelled($payload)
    {
        $this->onVoiceCallEnded($payload);
    }

    public function onVoiceCallDeclined($payload)
    {
        $this->onVoiceCallEnded($payload);
    }

    public function onVoiceCallMissed($payload)
    {
        $this->onVoiceCallEnded($payload);
    }

    public function answerIncomingCall()
    {
        if (!$this->incomingCall) return;

        $user = Auth::user();
        try {
            $voiceCallService = app(\App\Services\VoiceCallService::class);
            $call = $voiceCallService->answerCall($this->incomingCall['call_uuid'], $user->id);

            // Generate LiveKit token
            $liveKitService = app(\App\Services\LiveKitService::class);
            $identity = 'staff_' . $user->id;
            $token = $liveKitService->createJoinToken($call->livekit_room_name, $identity, $user->name);

            $this->activeCall = $call->toArray();
            $this->callStatus = 'accepted';
            $this->incomingCall = null;

            $this->dispatch('stop-incoming-ringtone');
            $this->dispatch('connect-staff-livekit', [
                'token' => $token,
                'livekit_url' => env('LIVEKIT_URL', 'ws://192.168.220.223:7880'),
                'room_name' => $call->livekit_room_name,
                'call_uuid' => $call->uuid,
            ]);
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
            $this->incomingCall = null;
            $this->callStatus = null;
            $this->dispatch('stop-incoming-ringtone');
        }
    }

    public function declineIncomingCall()
    {
        if (!$this->incomingCall) return;

        $user = Auth::user();
        try {
            $voiceCallService = app(\App\Services\VoiceCallService::class);
            $voiceCallService->declineCall($this->incomingCall['call_uuid'], 'staff', $user->id);
            
            $this->incomingCall = null;
            $this->callStatus = null;
            $this->dispatch('stop-incoming-ringtone');
        } catch (\Exception $e) {
            $this->incomingCall = null;
            $this->callStatus = null;
            $this->dispatch('stop-incoming-ringtone');
        }
    }

    public function endActiveCall()
    {
        if (!$this->activeCall) return;

        $user = Auth::user();
        try {
            $voiceCallService = app(\App\Services\VoiceCallService::class);
            $voiceCallService->endCall($this->activeCall['uuid'], 'staff', $user->id);
            
            $this->activeCall = null;
            $this->callStatus = null;
            $this->dispatch('teardown-livekit-call');
        } catch (\Exception $e) {}
    }

    public function startCallToGuest($conversationId)
    {
        $user = Auth::user();
        $conversation = Conversation::findOrFail($conversationId);
        
        try {
            $liveKitService = app(\App\Services\LiveKitService::class);
            $voiceCallService = app(\App\Services\VoiceCallService::class);
            
            $livekitRoomName = $liveKitService->generateRoomName(uniqid('call_', true));
            $call = $voiceCallService->startStaffCall($conversation, $user->id, $livekitRoomName);
            
            $this->activeCall = $call->toArray();
            $this->callStatus = 'ringing';
            
            $identity = 'staff_' . $user->id;
            $token = $liveKitService->createJoinToken($livekitRoomName, $identity, $user->name);
            
            $this->dispatch('connect-staff-livekit', [
                'token' => $token,
                'livekit_url' => env('LIVEKIT_URL', 'ws://192.168.220.223:7880'),
                'room_name' => $livekitRoomName,
                'call_uuid' => $call->uuid,
            ]);
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function onMessageDelivered($payload) {}
    public function onMessageRead($payload) {}
    public function onTypingEvent($payload) {}
    public function refreshChatCenter() {}

    public function render()
    {
        $user = Auth::user();
        $businessId = $user ? $user->business_id : 1;
        $branchId = $user ? $user->branch_id : 1;

        $conversationService = app(ConversationService::class);
        $statusService = app(MessageStatusService::class);

        $dbConversations = $conversationService->getStaffConversations(
            $businessId,
            $branchId,
            $this->showArchived ? 'all' : 'active',
            $this->searchQuery
        );

        $totalUnread = 0;
        foreach ($dbConversations as $c) {
            $c->unread_count = $statusService->getUnreadCount($c->id, $user ? $user->id : null);
            $totalUnread += $c->unread_count;
        }

        // Demo fallback data removed - using clean empty state when DB has no conversations
        $demoConversations = collect();

        $selectedConvObj = null;
        $messagesList = collect();
        $requestsList = collect();

        if ($dbConversations->isNotEmpty()) {
            $selectedIdToFind = $this->selectedConversationId ?? $dbConversations->first()->id;
            $selectedConvObj = $dbConversations->firstWhere('id', $selectedIdToFind) ?? $dbConversations->first();
            $this->selectedConversationId = $selectedConvObj->id;

            $messagesList = Message::with(['sender', 'replyTo', 'statuses'])
                ->where('conversation_id', $selectedConvObj->id)
                ->orderBy('created_at', 'asc')
                ->take(100)
                ->get();
        } else {
            $this->selectedConversationId = null;
        }

        return view('livewire.tenant.room-service-chat-center', [
            'dbConversations' => $dbConversations,
            'demoConversations' => $demoConversations,
            'selectedConvObj' => $selectedConvObj,
            'messagesList' => $messagesList,
            'totalUnread' => $totalUnread,
        ]);
    }
}
