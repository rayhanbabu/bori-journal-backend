<?php

namespace App\Services\AuthService;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class Logout
{
    public function handle(Request $request)
    {
        $userId = Auth::id();

        if ($userId) {
            Cache::forget("user_info_{$userId}");
        }

        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ], 200);
    }
}
