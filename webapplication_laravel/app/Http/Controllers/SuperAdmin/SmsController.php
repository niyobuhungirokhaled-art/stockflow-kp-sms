<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Business;
use App\Services\MshastraSmsService;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'business_id' => ['nullable', 'integer', 'exists:businesses,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        $business = !empty($data['business_id']) ? Business::findOrFail($data['business_id']) : null;
        $selectedUser = !empty($data['user_id']) ? User::query()
            ->when($business, fn ($query) => $query->where('business_id', $business->id))
            ->findOrFail($data['user_id']) : null;
        $search = trim($data['search'] ?? '');
        $users = User::query()
            ->with('business:id,name')
            ->when($business, fn ($query) => $query->where('business_id', $business->id))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhereHas('business', fn ($business) => $business->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($selectedUser, fn ($query) => $query->orderByRaw('CASE WHEN users.id = ? THEN 0 ELSE 1 END', [$selectedUser->id]))
            ->orderBy('name')->orderBy('id')
            ->paginate(20)->withQueryString();

        return view('superadmin.sms.index', compact('users', 'search', 'business', 'selectedUser'));
    }

    public function store(Request $request)
    {
       $data = $request->validate([
    'user_ids' => ['required', 'array', 'min:1'],
    'user_ids.*' => ['integer', 'exists:users,id'],
    'message' => ['required', 'string'], // weka kikomo cha urefu kilichopo kwenye controller yako
]);
    $users = User::query()
            ->when(!empty($data['business_id']), fn ($query) => $query->where('business_id', $data['business_id']))
            ->whereIn('id', $data['user_ids'])
            ->get();

        $recipients = [];
        foreach ($users as $user) {
            $phone = MshastraSmsService::formatPhoneNumber($user->phone);
            if (!$phone) {
                return back()
                    ->withInput()
                    ->withErrors(['user_ids' => "User {$user->name} does not have a valid phone number. Update their phone number first."]);
            }

            $recipients[] = [
                'name' => $user->name,
                'phone' => $phone,
            ];
        }

        $sentLabels = [];
        foreach ($recipients as $recipient) {
            $failureReason = null;
            if (MshastraSmsService::sendSms($recipient['phone'], $data['message'], $failureReason) === false) {
                return back()
                    ->withInput()
                    ->withErrors(['message' => $failureReason ?? "SMS submission could not be completed for {$recipient['name']} ({$recipient['phone']})."]);
            }

            $sentLabels[] = "{$recipient['name']} ({$recipient['phone']})";
        }

        return redirect()
            ->route('superadmin.sms.index', array_filter(['business_id' => $data['business_id'] ?? null]))
            ->with('success', 'SMS accepted for ' . implode(', ', $sentLabels) . '.');
    }


    public function welcome()
    {
        
    }
}
