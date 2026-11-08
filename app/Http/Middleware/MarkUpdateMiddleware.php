<?php

namespace App\Http\Middleware;

use App\Models\Mark;
use App\Models\Markprocess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MarkUpdateMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $school_username = $request->route('school_username');

        if (!user()) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not authenticated',
            ], 401);
        }


      
        $filters = [
            'sessionyear_id' => $request->sessionyear_id,
            'programyear_id' => $request->programyear_id,
            'level_id'       => $request->level_id,
            'faculty_id'     => $request->faculty_id,
            'department_id'  => $request->department_id,
            'section_id'     => $request->section_id,
            'subject_id'     => $request->subject_id,
        ];

        $sectionFilters = [
            'sessionyear_id' => $request->sessionyear_id,
            'programyear_id' => $request->programyear_id,
            'level_id'       => $request->level_id,
            'faculty_id'     => $request->faculty_id,
            'department_id'  => $request->department_id,
            'section_id'     => $request->section_id,
        ];

        $markprocess = Markprocess::where('school_username', $school_username)
            ->where('programyear_id', $request->programyear_id)
            ->where('level_id', $request->level_id)
            ->where('faculty_id', $request->faculty_id)
            ->where('department_id', $request->department_id)
            ->first();

        $teacherSubmitEnabled = $markprocess && (int) $markprocess->teacher_submit_status === 1;
        $roleType = user()->user_role->role_type;

        // When teacher submit is enabled: only MarkInfromationBySubject can update
        if ($teacherSubmitEnabled) {
           

            if ($roleType === 'Employee' && user()->employee?->school_username === $school_username) {
                if (user()->employee?->school_info?->school?->result_access == 'All') {
                    $permissions = user()->permissions();
                    $query = $permissions
                        ->where('permission_role', 'MarkInfromationBySubject')
                        ->where('permission_type', 'All')
                        ->where(function ($q) use ($filters) {
                            $q->where($filters);
                        });

                    if ($query->exists()) {
                        return $next($request);
                    }
                }
            }

            return response()->json([
                'status'  => 'error',
                'message' => 'Forbidden: Only subject teachers can update marks when teacher submit is enabled.',
            ], 403);
        }

        // Normal MarkInfromation write permissions when teacher submit is not enabled
        if (in_array($roleType, ['Supperadmin', 'Manager'])) {
            return $next($request);
        }

      

        if ($roleType === 'School' && user()->username === $school_username) {
            if (user()->school->result_access == 'All') {
                return $next($request);
            }
        }

        if ($roleType === 'Employee' && user()->employee?->school_username === $school_username) {
            if (user()->employee?->school_info?->school?->result_access == 'All') {
                $permissions = user()->permissions();

                if ($permissions->where('permission_role', 'MarkInfromation')->where('permission_type', 'All')->exists()) {
                    return $next($request);
                }


                $query = $permissions
                    ->where('permission_role', 'MarkInfromationBySection')
                    ->where('permission_type', 'All');
                    // ->where(function ($q) use ($sectionFilters) {
                    //     $q->where($sectionFilters);
                    // });

                if ($query->exists()) {
                    return $next($request);
                }
            }
        }

        return response()->json([
            'status'  => 'error',
            'message' => 'Forbidden: You are not authorized to perform this action.',
        ], 403);
    }
}
