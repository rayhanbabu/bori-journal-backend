<?php

namespace App\Services\AuthService;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PasswordChange
{
    public function handle(Request $request)
    {
        $validator = validator($request->all(), [
            'old_password' => 'required|min:6',
            'password' => 'required|min:6|confirmed',
            'password_confirmation' => 'required|min:6'
        ]);

        $userauth = user();
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = DB::table('users')->where('id', $userauth->id)->first();
        if (Hash::check($request->input('old_password'), $user->password)) {

            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'password' => Hash::make($request->input('password'))
                ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Password changed successfully'
            ], 200);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Old password does not match'
        ], 400);
    }
}
