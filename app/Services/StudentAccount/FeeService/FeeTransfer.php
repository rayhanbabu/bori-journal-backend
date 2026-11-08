<?php

namespace App\Services\StudentAccount\FeeService;

use App\Models\Fee;
use Illuminate\Support\Facades\DB;

class FeeTransfer
{
    public function handle($request, $school_username)
    {
        DB::beginTransaction();

        try {
            $user = user();

            $rules = [
                'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                'programyear_id' => 'required|integer|exists:programyears,id',
                'level_id' => 'required|integer|exists:levels,id',
                'faculty_id' => 'required|integer|exists:faculties,id',
                'department_id' => 'required|integer|exists:departments,id',
                'section_id' => 'required|integer|exists:sections,id',
                'to_sessionyear_id' => 'required|integer|exists:sessionyears,id',
                'to_programyear_id' => 'required|integer|exists:programyears,id',
                'to_level_id' => 'required|integer|exists:levels,id',
                'to_faculty_id' => 'required|integer|exists:faculties,id',
                'to_department_id' => 'required|integer|exists:departments,id',
                'to_section_id' => 'required|integer|exists:sections,id',
            ];

            $validator = validator($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $fees = Fee::where([
                ['school_username', $school_username],
                ['sessionyear_id', $request->sessionyear_id],
                ['programyear_id', $request->programyear_id],
                ['level_id', $request->level_id],
                ['faculty_id', $request->faculty_id],
                ['department_id', $request->department_id],
                ['section_id', $request->section_id],
            ])->get();

            if ($fees->isEmpty()) {
                return response()->json([
                    'message' => 'No fees found for the given criteria',
                ], 404);
            }

            $existingLookup = [];
            Fee::where('school_username', $school_username)
                ->where('sessionyear_id', $request->to_sessionyear_id)
                ->where('programyear_id', $request->to_programyear_id)
                ->where('level_id', $request->to_level_id)
                ->where('faculty_id', $request->to_faculty_id)
                ->where('department_id', $request->to_department_id)
                ->where('section_id', $request->to_section_id)
                ->get(['feetype_id', 'desc'])
                ->each(function ($fee) use (&$existingLookup) {
                    $existingLookup[$fee->feetype_id.'|'.$fee->desc] = true;
                });

            $now = now();
            $rows = [];
            $countCreated = 0;

            foreach ($fees as $fee) {
                $key = $fee->feetype_id.'|'.$fee->desc;

                if (isset($existingLookup[$key])) {
                    continue;
                }

                $existingLookup[$key] = true;

                $rows[] = [
                    'school_username' => $school_username,
                    'sessionyear_id' => $request->to_sessionyear_id,
                    'programyear_id' => $request->to_programyear_id,
                    'level_id' => $request->to_level_id,
                    'faculty_id' => $request->to_faculty_id,
                    'department_id' => $request->to_department_id,
                    'section_id' => $request->to_section_id,
                    'feetype_id' => $fee->feetype_id,
                    'amount' => $fee->amount,
                    'desc' => $fee->desc,
                    'date' => $fee->date,
                    'invoice_create_status' => 0,
                    'created_by' => $user->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $countCreated++;
            }

            if ($countCreated > 0) {
                Fee::insert($rows);
            }

            DB::commit();

            return response()->json([
                'message' => "$countCreated fee transferred successfully.",
                'created' => $countCreated,
                'skipped' => $fees->count() - $countCreated,
                'total' => $fees->count(),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to transfer fees',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
