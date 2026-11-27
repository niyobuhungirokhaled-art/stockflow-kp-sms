<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Mail;
use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;

class ContactController extends Controller
{
    public function show()
    {
        return view('contact');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'required|email|max:255',
            'message' => 'required|string',
        ]);

        $contact = ContactMessage::create($validated);

        // Send Email to Super Admin
        Mail::to('petsonvedastuskisenya1997@gmail.com')->send(new ContactMessageMail($contact));

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'first_name' => $contact->first_name,
                'message' => __('contact.success_message', ['name' => $contact->first_name]),
            ]);
        }

        return back()->with('success', __('contact.success_message', ['name' => $contact->first_name]));
    }
}
