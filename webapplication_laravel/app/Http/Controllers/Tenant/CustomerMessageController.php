<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Mail\CustomerMessageMail;
use App\Models\Customer;
use App\Services\MshastraSmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerMessageController extends Controller
{
    private function authorizeCustomer(Request $request, Customer $customer): void
    {
        $user = $request->user();
        abort_unless((int) $customer->business_id === (int) $user->business_id, 403);
        abort_unless($user->hasPermission('manage_customers') || $user->hasPermission('edit_customers'), 403);
        if (! $user->isBusinessOwner()) {
            abort_unless(in_array((int) $customer->branch_id, $user->assignedBranchIds(), true), 403);
        }
    }

    public function create(Request $request, Customer $customer)
    {
        $this->authorizeCustomer($request, $customer);
        $smsAvailable = (bool) MshastraSmsService::formatPhoneNumber($customer->phone);
        $emailAvailable = (bool) filter_var($customer->email, FILTER_VALIDATE_EMAIL);
        $token = (string) Str::uuid();
        $request->session()->put('customer_message_token.'.$customer->id, $token);

        return view('tenant.customers.message', compact('customer', 'smsAvailable', 'emailAvailable', 'token'));
    }

    public function store(Request $request, Customer $customer)
    {
        $this->authorizeCustomer($request, $customer);
        $request->merge(['message' => is_string($request->input('message')) ? trim($request->input('message')) : $request->input('message')]);
        $data = $request->validate([
            'channel' => ['required', 'in:sms,email'],
            'message' => ['required', 'string', 'max:1600'],
            'token' => ['required', 'uuid'],
        ]);
        $phone = MshastraSmsService::formatPhoneNumber($customer->phone);
        if (($data['channel'] === 'sms' && ! $phone)
            || ($data['channel'] === 'email' && ! filter_var($customer->email, FILTER_VALIDATE_EMAIL))) {
            throw ValidationException::withMessages(['channel' => __('customer_messages.invalid_contact')]);
        }
        if ($request->session()->get('customer_message_token.'.$customer->id) !== $data['token']
            || ! Cache::add('customer-message:'.$request->user()->id.':'.$data['token'], true, now()->addHour())) {
            throw ValidationException::withMessages(['message' => __('customer_messages.already_submitted')]);
        }
        // Consume before sending: retrying a timed-out request may send the message twice.
        $request->session()->forget('customer_message_token.'.$customer->id);
        $business = $request->user()->business;
        try {
            if ($data['channel'] === 'sms') {
                if (MshastraSmsService::sendSms($phone, $data['message']) === false) {
                    return redirect()->route('tenant.customers.message.create', $customer)
                        ->withInput($request->only('channel', 'message'))->with('error', __('customer_messages.failed'));
                }
            } else {
                Mail::to($customer->email)->send(new CustomerMessageMail(
                    $business->name, $data['message'],
                    filter_var($business->email, FILTER_VALIDATE_EMAIL) ? $business->email : null
                ));
            }
        } catch (\Throwable $e) {
            Log::warning('Customer message submission failed.', ['channel' => $data['channel'], 'customer_id' => $customer->id, 'exception_type' => get_class($e)]);

            return redirect()->route('tenant.customers.message.create', $customer)
                ->withInput($request->only('channel', 'message'))->with('error', __('customer_messages.failed'));
        }

        return redirect()->route('tenant.customers.index', ['branch_id' => $customer->branch_id])
            ->with('success', __('customer_messages.accepted', ['customer' => $customer->name]));
    }
}
