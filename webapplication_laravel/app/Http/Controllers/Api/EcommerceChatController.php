<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EcommerceChat;
use App\Models\EcommerceChatMessage;
use App\Events\Chat\EcommerceMessageSent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EcommerceChatController extends Controller
{
    /**
     * Get or create a chat session for a customer or guest.
     */
    public function getOrCreateChat(Request $request)
    {
        $branchId = $request->input('branch_id');
        $businessId = $request->input('business_id');

        if ($branchId && !$businessId) {
            $branch = \App\Models\Branch::find($branchId);
            if ($branch) {
                $businessId = $branch->business_id;
            }
        }

        $customer = $request->user('sanctum');
        $guestSessionId = $request->input('guest_session_id');

        if (!$customer && !$guestSessionId) {
            return response()->json(['error' => 'Customer or Guest session ID is required.'], 400);
        }

        if (!$businessId) {
            return response()->json(['error' => 'Business ID is required.'], 400);
        }

        $query = EcommerceChat::where('business_id', $businessId);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($customer) {
            $query->where('customer_id', $customer->id);
        } else {
            $query->where('guest_session_id', $guestSessionId);
        }

        $chat = $query->first();

        if (!$chat) {
            $chat = EcommerceChat::create([
                'uuid' => (string) Str::uuid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'customer_id' => $customer ? $customer->id : null,
                'guest_session_id' => $customer ? null : $guestSessionId,
                'status' => 'active',
            ]);
        }

        $chat->load(['branch', 'business']);

        return response()->json($chat);
    }

    /**
     * Get unread chats count for the current customer or guest.
     */
    public function unreadCount(Request $request)
    {
        $customer = $request->user('sanctum');
        $guestSessionId = $request->input('guest_session_id');

        $query = EcommerceChatMessage::where('sender_type', '!=', 'customer')
                    ->where('is_read_by_customer', false)
                    ->whereHas('chat', function ($q) use ($customer, $guestSessionId) {
                        if ($customer) {
                            $q->where('customer_id', $customer->id);
                        } else if ($guestSessionId) {
                            $q->where('guest_session_id', $guestSessionId);
                        } else {
                            $q->whereRaw('1 = 0');
                        }
                    });

        return response()->json(['count' => $query->count()]);
    }

    /**
     * Get list of chats for the current customer or guest.
     */
    public function getMyChats(Request $request)
    {
        $customer = $request->user('sanctum');
        $guestSessionId = $request->input('guest_session_id');

        $query = EcommerceChat::with(['branch', 'business', 'lastMessage'])
                    ->withCount(['messages as unread_count' => function ($query) {
                        $query->where('sender_type', '!=', 'customer')->where('is_read_by_customer', false);
                    }]);

        if ($customer) {
            $query->where('customer_id', $customer->id);
        } else if ($guestSessionId) {
            $query->where('guest_session_id', $guestSessionId);
        } else {
            return response()->json([]);
        }

        $chats = $query->orderBy('last_message_at', 'desc')->get();

        return response()->json($chats);
    }

    public function getChat($id)
    {
        $chat = EcommerceChat::with('customer')->findOrFail($id);
        return response()->json($chat);
    }

    public function updateCustomer(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
        ]);

        $chat = EcommerceChat::findOrFail($id);

        if (!$chat->customer_id) {
            $customer = \App\Models\Customer::create([
                'business_id' => $chat->business_id,
                'branch_id' => $chat->branch_id,
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'status' => 'active',
            ]);
            $chat->update(['customer_id' => $customer->id]);
        } else {
            $chat->customer()->update([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
            ]);
        }

        return response()->json($chat->load('customer'));
    }

    /**
     * Get messages for a specific chat.
     */
    public function getMessages($id)
    {
        $chat = EcommerceChat::findOrFail($id);
        $messages = $chat->messages()->orderBy('created_at', 'asc')->get();

        // Mark messages as read by customer
        $chat->messages()->where('sender_type', '!=', 'customer')
             ->where('is_read_by_customer', false)
             ->update(['is_read_by_customer' => true]);

        return response()->json($messages);
    }

    /**
     * Send a new message.
     */
    public function sendMessage(Request $request, $id)
    {
        $request->validate([
            'message' => 'nullable|string',
            'attachment_url' => 'nullable|string',
        ]);

        $chat = EcommerceChat::findOrFail($id);

        $message = $chat->messages()->create([
            'sender_type' => 'customer',
            'sender_id' => $chat->customer_id,
            'message' => $request->message,
            'attachment_url' => $request->attachment_url,
            'is_read_by_customer' => true,
        ]);

        $chat->update(['last_message_at' => now()]);

        // Broadcast the event
        broadcast(new EcommerceMessageSent($message))->toOthers();
        broadcast(new \App\Events\EcommerceChatMessageSent($message, $chat->branch_id))->toOthers();

        return response()->json($message);
    }

    public function deleteMessage(Request $request, $chatId, $messageId)
    {
        $chat = EcommerceChat::findOrFail($chatId);
        $message = $chat->messages()->findOrFail($messageId);
        
        if ($message->sender_type !== 'customer') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $message->delete();

        broadcast(new \App\Events\Chat\EcommerceMessageDeleted($messageId, $chatId))->toOthers();

        return response()->json(['success' => true]);
    }

    public function getChatProducts($id)
    {
        $chat = EcommerceChat::findOrFail($id);
        $query = \App\Models\Product::query();
        
        if ($chat->branch_id) {
            $query->where('branch_id', $chat->branch_id);
        } else if ($chat->business_id) {
            $query->where('business_id', $chat->business_id);
        } else {
            return response()->json([]);
        }

        // Fetch products with their category or image if needed, here just basic fields
        return response()->json($query->where('status', 'active')->get());
    }

    public function getStaffChats(Request $request)
    {
        $user = $request->user('sanctum');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $branchId = $request->input('branch_id');

        $query = EcommerceChat::with(['customer', 'lastMessage', 'branch'])
            ->withCount(['messages as unread_count' => function ($query) {
                $query->where('sender_type', 'customer')->where('is_read_by_staff', false);
            }]);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        } else {
            // If no branch is specified, return chats for the business if the user has access
            if ($user->business_id) {
                $query->where('business_id', $user->business_id);
            }
        }

        $chats = $query->orderBy('last_message_at', 'desc')->get();

        return response()->json($chats);
    }

    public function staffGetChatMessages(Request $request, $id)
    {
        $user = $request->user('sanctum');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $chat = EcommerceChat::findOrFail($id);
        
        $messages = $chat->messages()->orderBy('created_at', 'asc')->get();

        // Mark messages as read by staff
        $chat->messages()->where('sender_type', 'customer')
             ->where('is_read_by_staff', false)
             ->update(['is_read_by_staff' => true]);

        return response()->json($messages);
    }

    public function staffSendMessage(Request $request, $id)
    {
        $user = $request->user('sanctum');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $request->validate([
            'message' => 'nullable|string',
            'attachment_url' => 'nullable|string',
        ]);

        $chat = EcommerceChat::findOrFail($id);

        $message = $chat->messages()->create([
            'sender_type' => 'staff',
            'sender_id' => $user->id,
            'message' => $request->message,
            'attachment_url' => $request->attachment_url,
            'is_read_by_staff' => true,
        ]);

        $chat->update(['last_message_at' => now()]);

        // Broadcast the event
        broadcast(new EcommerceMessageSent($message))->toOthers();
        broadcast(new \App\Events\EcommerceChatMessageSent($message, $chat->branch_id))->toOthers();

        return response()->json($message);
    }
}
