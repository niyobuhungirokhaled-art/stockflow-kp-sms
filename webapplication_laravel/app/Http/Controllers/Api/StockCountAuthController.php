<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StockCountAuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'], 'password' => ['required', 'string'],
        ]);
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email au password si sahihi.'], 401);
        }
        if (! $user->isActive() || ! $user->belongsToStockCountTeam()) {
            return response()->json(['message' => 'Account yako haina membership active ya StockFlow Count.'], 403);
        }
        $token = $user->createToken('stockflow-count', ['stock-count'])->plainTextToken;

        return response()->json(['token' => $token, 'user' => $this->profile($user)]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        if (! $user->isActive() || ! $user->belongsToStockCountTeam()) {
            return response()->json(['message' => 'Membership yako ya StockFlow Count haipo active.'], 403);
        }

        return response()->json(['user' => $this->profile($user)]);
    }

    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof \Laravel\Sanctum\PersonalAccessToken) {
            $token->delete();
        }
        return response()->json(['message' => 'Umetoka kwenye account.']);
    }

    private function profile(User $user): array
    {
        $member = $user->stockCountTeamMember()->firstOrFail();
        return [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'employee_code' => $member->employee_code, 'role' => $member->role,
        ];
    }
}
