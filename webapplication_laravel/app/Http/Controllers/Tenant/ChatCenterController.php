<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\ConversationService;
use App\Services\MessageStatusService;
use App\Services\ChatMessageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatCenterController extends Controller
{
    protected ConversationService $conversationService;
    protected MessageStatusService $statusService;
    protected ChatMessageService $messageService;

    public function __construct(
        ConversationService $conversationService,
        MessageStatusService $statusService,
        ChatMessageService $messageService
    ) {
        $this->conversationService = $conversationService;
        $this->statusService = $statusService;
        $this->messageService = $messageService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_reservations') && !$user->hasPermission('manage_reservations') && !$user->hasPermission('manage_housekeeping') && !$user->hasPermission('manage_maintenance') && !$user->hasPermission('view_rooms') && !$user->hasPermission('view_guests')) {
            abort(403, 'Unauthorized access to Chat Center.');
        }

        $businessId = $user->business_id;
        $branchId = $user->branch_id;

        $filterStatus = $request->query('status', 'active');
        $filterTab = $request->query('tab', 'all');
        $search = $request->query('q');
        $selectedId = $request->query('c');

        $conversations = $this->conversationService->getStaffConversations(
            $businessId,
            $branchId,
            $filterStatus,
            $search
        );

        $selectedConversation = null;
        if ($selectedId) {
            $selectedConversation = $conversations->firstWhere('id', $selectedId);
        }
        if (!$selectedConversation && $conversations->isNotEmpty()) {
            $selectedConversation = $conversations->first();
        }

        $messages = collect();
        $activeRequests = collect();

        if ($selectedConversation) {
            // Assign staff automatically
            $this->conversationService->assignStaff($selectedConversation, $user->id);

            // Mark unread messages as read for this staff member
            $this->statusService->markConversationAsRead($selectedConversation, $user->id);

            $messages = Message::with(['sender', 'replyTo', 'statuses'])
                ->where('conversation_id', $selectedConversation->id)
                ->orderBy('created_at', 'asc')
                ->take(100)
                ->get();

            // Fetch active room service requests for room
            if ($selectedConversation->room_id) {
                $activeRequests = ServiceRequest::where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->latest()
                    ->take(5)
                    ->get();
            }
        }

        $totalUnread = 0;
        foreach ($conversations as $c) {
            $c->unread_count = $this->statusService->getUnreadCount($c->id, $user->id);
            $totalUnread += $c->unread_count;
        }

        $staffUsers = User::where('business_id', $businessId)->get();

        return view('tenant.chat.index', [
            'conversations' => $conversations,
            'selectedConversation' => $selectedConversation,
            'messages' => $messages,
            'activeRequests' => $activeRequests,
            'totalUnread' => $totalUnread,
            'filterStatus' => $filterStatus,
            'filterTab' => $filterTab,
            'search' => $search,
            'staffUsers' => $staffUsers,
        ]);
    }

    /**
     * AJAX endpoint to send a message from staff.
     */
    public function sendMessage(Request $request, Conversation $conversation)
    {
        $user = Auth::user();
        if ($conversation->business_id !== $user->business_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'message' => 'required|string|max:5000',
            'reply_to_id' => 'nullable|integer',
        ]);

        $message = $this->messageService->sendStaffMessage(
            $conversation,
            $user->id,
            $validated['message'],
            $validated['reply_to_id'] ?? null,
            Message::TYPE_TEXT
        );

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message->id,
                'sender_type' => $message->sender_type,
                'sender_name' => $user->name,
                'message' => $message->message,
                'time' => $message->created_at->format('h:i A'),
                'created_at' => $message->created_at->toIso8601String(),
            ]
        ]);
    }

    /**
     * Close conversation.
     */
    public function closeConversation(Request $request, Conversation $conversation)
    {
        $user = Auth::user();
        if ($conversation->business_id !== $user->business_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $conversation->close();
        $this->messageService->sendSystemMessage($conversation, "Conversation was closed by {$user->name}.");

        return response()->json(['success' => true]);
    }

    /**
     * Get unread chat count for current user/business.
     */
    public function getUnreadCount(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->business_id) {
            return response()->json(['success' => true, 'unread_count' => 0]);
        }

        $unreadCount = Message::whereHas('conversation', function($q) use ($user) {
            $q->where('business_id', $user->business_id)->where('status', 'active');
        })
        ->where('sender_type', Message::SENDER_GUEST)
        ->whereDoesntHave('statuses', function($q) use ($user) {
            $q->where('user_id', $user->id)->where('status', 'read');
        })
        ->count();

        return response()->json([
            'success' => true,
            'unread_count' => $unreadCount,
        ]);
    }
}
