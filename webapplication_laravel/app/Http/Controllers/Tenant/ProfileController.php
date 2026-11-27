<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Show the profile & login credentials edit page.
     */
    public function edit()
    {
        $user = Auth::user();
        return view('tenant.profile.edit', compact('user'));
    }

    /**
     * Update basic profile credentials (name, email, phone, avatar).
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone'         => 'nullable|string|max:30',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        if ($request->hasFile('profile_image')) {
            // Remove old photo if exists
            if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
                Storage::disk('public')->delete($user->profile_image);
            } elseif ($user->profile_image && file_exists(public_path('uploads/profiles/' . basename($user->profile_image)))) {
                @unlink(public_path('uploads/profiles/' . basename($user->profile_image)));
            }

            $file = $request->file('profile_image');
            $path = $file->store('profiles', 'public');
            $validated['profile_image'] = $path;
        }

        $user->update($validated);

        return redirect()->back()->with('success', __('messages.profile_updated_successfully') ?? 'Profile credentials updated successfully.');
    }

    /**
     * Update user password.
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:6|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->back()->withErrors(['current_password' => __('messages.current_password_incorrect') ?? 'The provided current password does not match your current password.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->back()->with('success', __('messages.password_updated_successfully') ?? 'Password updated successfully.');
    }
}
