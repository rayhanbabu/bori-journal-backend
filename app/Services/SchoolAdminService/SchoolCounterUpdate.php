<?php

namespace App\Services\SchoolAdminService;

use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SchoolCounterUpdate
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            
            $roleType = user()->user_role->role_type ?? null;
            $isAdmin = in_array($roleType, ['Supperadmin', 'Manager']);
            $isOwnSchool = $roleType === 'School' && user()->username === $school_username;

            if (!$isAdmin && !$isOwnSchool) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => 'You are not authorized to update school counter',
                ], 403);
            }

            $school = School::with('user')->where('school_username', $school_username)->firstOrFail();

            $validator = validator($request->all(), [
                'counter_name1' => 'nullable|string|max:255',
                'counter1' => 'nullable|string',
                'counter_name2' => 'nullable|string|max:255',
                'counter2' => 'nullable|string',
                'counter_name3' => 'nullable|string|max:255',
                'counter3' => 'nullable|string',
                'counter_name4' => 'nullable|string|max:255',
                'counter4' => 'nullable|string',
                'full_address' => 'nullable|string|max:500',
                'alternative_phone' => 'nullable|string|max:255',
                'secondary_email' => 'nullable|email|max:255',
                'bangla_address' => 'nullable|string|max:500',
                'current_sessionyear_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('sessionyears', 'id')->where(function ($query) use ($school_username) {
                        return $query->where('school_username', $school_username);
                    }),
                ],
                'current_programyear_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('programyears', 'id')->where(function ($query) use ($school_username) {
                        return $query->where('school_username', $school_username);
                    }),
                ],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $school->counter_name1 = $request->counter_name1;
            $school->counter1 = $request->counter1;
            $school->counter_name2 = $request->counter_name2;
            $school->counter2 = $request->counter2;
            $school->counter_name3 = $request->counter_name3;
            $school->counter3 = $request->counter3;
            $school->counter_name4 = $request->counter_name4;
            $school->counter4 = $request->counter4;
            $school->current_sessionyear_id = $request->current_sessionyear_id;
            $school->current_programyear_id = $request->current_programyear_id;
            $school->full_address = $request->full_address;
            $school->bangla_address = $request->bangla_address;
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
