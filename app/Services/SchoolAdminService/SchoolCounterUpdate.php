<?php

namespace App\Services\SchoolAdminService;

use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolCounterUpdate
{
    public function handle(Request $request, $school_username)
    {
        $roleType = user()->user_role->role_type ?? null;
        $isAdmin = in_array($roleType, ['Supperadmin', 'Manager']);
        $isOwnSchool = $roleType === 'School' && user()->username === $school_username;

        if (!$isAdmin && !$isOwnSchool) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to update school counter',
            ], 403);
        }

        $school = School::with('user')
            ->whereHas('user', function ($q) use ($school_username) {
                $q->where('username', $school_username);
            })
            ->first();

        if (!$school) {
            return response()->json([
                'status' => 'error',
                'message' => 'School not found',
            ], 404);
        }

        $validator = validator($request->all(), [
            'full_address' => 'nullable|string|max:255',
            'alternative_phone' => 'nullable|string|max:255',
            'secondary_email' => 'nullable|email|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $school->full_address = $request->full_address;
            $school->save();

            $school->user->alternative_phone = $request->alternative_phone;
            $school->user->secondary_email = $request->secondary_email;
            $school->user->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update school',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
