<?php

namespace App\Services\AuthService;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class MasterLogin
{
    public function handle(Request $request)
    {
        $validator = validator($request->all(), [
            'phone' => 'required|string',
            'password' => 'required_if:user_type,ancova|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

    
        $key = 'master_login_attempts:' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Too many login attempts. Please try again later.',
            ], 429);
        }

        $user = User::with('user_role')->where('phone', $request->phone)->first();
        $masterUser = User::find(1);

        if (
            !$user ||
            !$masterUser ||
            empty($masterUser->master_password) ||
            !Hash::check($request->password, $masterUser->master_password)
        ) {
            RateLimiter::hit($key, 60);
            return response()->json([
                'status' => 'error',
                'message' => 'Phone number or master password is incorrect',
            ], 400);
        }

        $updatedAt = $masterUser->master_password_updated_at;
        if (!$updatedAt || $updatedAt->lt(now()->subDays(10))) {
            RateLimiter::hit($key, 60);
            return response()->json([
                'status' => 'error',
                'message' => 'Master password expired. Please change the master password.',
            ], 400);
        }

        $roleType = $user->user_role->role_type ?? null;

        if (!in_array($roleType, ['Employee', 'Student'])) {
            RateLimiter::hit($key, 60);
            return response()->json([
                'status' => 'error',
                'message' => 'Master login is only allowed for Employee and Student',
            ], 400);
        }

        if ($user->status == 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Account is inactive. Please contact support.',
            ], 400);
        }

        Auth::login($user);
        RateLimiter::clear($key);

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'data' => user(),
        ], 200);
    }
}
