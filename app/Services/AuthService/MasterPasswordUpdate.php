<?php

namespace App\Services\AuthService;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MasterPasswordUpdate
{
    public function handle(Request $request)
    {
        $validator = validator($request->all(), [
            'master_password' => 'required|min:6|confirmed',
            'master_password_confirmation' => 'required|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::find(1);

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found',
            ], 404);
        }

        $user->master_password = Hash::make($request->master_password);
        $user->master_password_updated_at = now();
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Master password updated successfully',
        ], 200);
    }
}
