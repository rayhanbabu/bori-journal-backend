<?php

namespace App\Services\AuthService;

use App\Models\School;
use Illuminate\Http\Request;

class SchoolProfile
{
    public function handle(Request $request, $school_username)
    {
        $query = School::query();
        $query->where('school_username', $school_username);
        $query->with(
            'user:id,name,email,phone,username,profile_picture,status,alternative_phone,secondary_email',
            'currentSessionyear:id,sessionyear_name',
            'currentProgramyear:id,programyear_name'
        );
        $data = $query->first();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ], 200);
    }
}
