<?php

namespace App\Services\AuthService;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class LoginV2
{
    public function handle(Request $request)
    {
        $validator = validator($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $school_username = $request->school_username;

        $key = 'login_attempts:' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Too many login attempts. Please try again later.'
            ], 429);
        }

        if (!Auth::attempt($request->only('email', 'password'))) {
            RateLimiter::hit($key, 60);
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid credentials',
                'errors' => [
                    'email' => ['Invalid credentials']
                ]
            ], 422);
        }

        RateLimiter::clear($key);

        $user = Auth::user();
        if ($user->status == 0) {
            Auth::logout();
            return response()->json([
                'status' => 'error',
                'message' => 'Account is inactive. Please contact support.'
            ], 422);
        }

        $roleType = user()->user_role->role_type;

        if (($roleType === 'Student' && user()->student->school_username == $school_username)
            || ($roleType === 'Employee' && user()->employee->school_username == $school_username)
            || ($roleType === 'Alumni' && user()->alumni->school_username == $school_username)
            || ($roleType === 'Agent' && agent_has_school_access($school_username))
            || ($roleType === 'School' && user()->username == $school_username)
        ) {
        } else {
            Auth::logout();
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid credentials for the specified school'
            ], 422);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'data' => user(),
        ], 200);
    }
}
