<?php

namespace App\Services\AuthService;

use App\Models\User;
use Illuminate\Http\Request;

class ResetPassword
{
    public function handle(Request $request)
    {
        $validator = validator($request->all(), [
            'password' => 'required|min:6|confirmed',
            'password_confirmation' => 'required|min:6'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('forget_reset_code', $request->forget_reset_code)->first();

        if (!$user && $request->forget_reset_code != NULL) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid token'
            ], 400);
        }

        $resetTime = $user->forget_reset_time;
        if (now()->diffInMinutes($resetTime) > 10) {
            return response()->json([
                'status' => 'error',
                'message' => 'Reset token expired'
            ], 400);
        }

        $user->password = bcrypt($request->input('password'));
        $user->forget_reset_code = null;
        $user->forget_reset_time = null;
        $user->save();
        return response()->json([
            'status' => 'success',
            'message' => 'Password reset successfully',
            'forget_reset_code' => $user,
        ], 200);
    }
}
