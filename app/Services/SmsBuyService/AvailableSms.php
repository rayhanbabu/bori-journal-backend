<?php

namespace App\Services\SmsBuyService;

use App\Models\School;
use Illuminate\Http\Request;

class AvailableSms
{
    public function handle(Request $request, $school_username)
    {
        $school = School::where('school_username', $school_username)->first();

        if (!$school) {
            return response()->json([
                'message' => 'School not found',
            ], 404);
        }

        return response()->json([
            'school_username' => $school->school_username,
            'english_name' => $school->english_name,
            'sms_access' => $school->sms_access,
            'total_sms' => (int) ($school->total_sms ?? 0),
            'available_sms' => (int) ($school->available_sms ?? 0),
        ], 200);
    }
}
