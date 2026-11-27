<?php

namespace App\Services;

use App\Models\User;
use App\Models\Business;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MemberService
{
    /**
     * Kusajili muuzaji mpya huku ikizingatia mipaka ya Plan
     */
    public function createMember(Business $business, array $data)
    {
        // 1. Angalia kama biashara imefikia kikomo cha wafanyakazi (Plan Limit)
        $staffCount = $business->users()->where('role', '!=', 'business_owner')->count();
        $maxStaff = $business->plan->max_dukas; // Unaweza kubadili iwe max_staff kwenye plan table yako

        if ($staffCount >= $maxStaff) {
            throw ValidationException::withMessages([
                'plan' => "Your current plan limits you to {$maxStaff} members. Please upgrade."
            ]);
        }

        // 2. Tengeneza Member
        return User::create([
            'business_id' => $business->id,
            'branch_id'   => $data['branch_id'],
            'name'        => $data['name'],
            'email'       => $data['email'],
            'phone'       => $data['phone'],
            'password'    => Hash::make($data['password']),
            'role'        => $data['role'] ?? 'seller',
            'status'      => 'active',
        ]);
    }

    /**
     * Kubadili hali ya muuzaji (Active/Suspended)
     */
    public function toggleStatus(User $user)
    {
        $user->status = ($user->status === 'active') ? 'inactive' : 'active';
        $user->save();

        return $user;
    }

    /**
     * Kumhamisha muuzaji kutoka tawi moja kwenda lingine
     */
    public function transferBranch(User $user, $newBranchId)
    {
        $user->update(['branch_id' => $newBranchId]);
        return $user;
    }
}
