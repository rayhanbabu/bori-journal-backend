<?php

namespace App\Services\AuthService;

use App\Models\School;
use Illuminate\Http\Request;

class SchoolProfile
{
    public function handle(Request $request, $school_username)
    {
        $data = School::query()
            ->whereHas('user', function ($q) use ($school_username) {
                $q->where('username', $school_username);
            })
            ->with('user:id,name,email,phone,username,profile_picture,alternative_phone,secondary_email')
            ->first();

        if (!$data) {
            return response()->json([
                'status' => 'error',
                'message' => 'School not found',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data
        ], 200);
    }
}
