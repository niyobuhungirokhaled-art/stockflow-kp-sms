<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\StorefrontMessage;

class StorefrontMessageController extends Controller
{
    public function index()
    {
        $business = auth()->user()->business;
        if (!$business) {
            abort(403, 'Unauthorized action.');
        }

        $messages = StorefrontMessage::where('business_id', $business->id)
            ->latest()
            ->paginate(15);

        return view('tenant.storefront-messages.index', compact('messages'));
    }

    public function markAsRead(StorefrontMessage $storefrontMessage)
    {
        $business = auth()->user()->business;
        if (!$business || $storefrontMessage->business_id !== $business->id) {
            abort(403, 'Unauthorized action.');
        }

        $storefrontMessage->update(['is_read' => true]);

        return redirect()->back()->with('success', 'Ujumbe umewekwa alama kuwa umesomwa.');
    }

    public function destroy(StorefrontMessage $storefrontMessage)
    {
        $business = auth()->user()->business;
        if (!$business || $storefrontMessage->business_id !== $business->id) {
            abort(403, 'Unauthorized action.');
        }

        $storefrontMessage->delete();

        return redirect()->back()->with('success', 'Ujumbe umefutwa kikamilifu.');
    }
}
