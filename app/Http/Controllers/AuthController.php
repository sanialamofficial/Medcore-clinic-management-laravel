<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $creds = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower($creds['email']))->first();
        if (!$user || !Hash::check($creds['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 422);
        }
        if ($user->approval_status !== 'active') {
            return response()->json(['message' => 'Account is awaiting Super Admin approval.'], 403);
        }

        Auth::login($user);
        $request->session()->regenerate();
        AuditLog::record($user, 'auth.login', "{$user->name} ({$user->role}) signed in.");

        return response()->json(['user' => $user->toSafeArray($user->role)]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json(['user' => $user ? $user->toSafeArray($user->role) : null]);
    }

    public function logout(Request $request): JsonResponse
    {
        AuditLog::record($request->user(), 'auth.logout', 'User logged out.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'new_password' => ['nullable', 'string', 'min:6'],
            'consultation_fee_tk' => ['nullable', 'numeric', 'min:0'],
        ]);

        $user->name = $data['name'];
        $user->phone = $data['phone'];
        if (!empty($data['new_password'])) {
            $user->password = Hash::make($data['new_password']);
        }
        if ($user->role === 'doctor' && isset($data['consultation_fee_tk'])) {
            $user->consultation_fee_tk = $data['consultation_fee_tk'];
        }
        $user->save();

        AuditLog::record($user, 'profile.updated', "{$user->name} updated profile settings.");
        return response()->json(['user' => $user->toSafeArray($user->role)]);
    }
}
