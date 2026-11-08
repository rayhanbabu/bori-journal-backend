<?php

namespace App\Services\AuthService;

use App\Models\Employeepermission;
use Illuminate\Http\Request;

class PermissionAccess
{
    public function handle(Request $request)
    {
        $userauth = user();
        if (!$userauth) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not authenticated'
            ], 401);
        }
        $query = Employeepermission::query();
        $query->with([
            'employee_user:id,name,email,phone,username,profile_picture,status',
            'exam:id,exam_name',
            'subject:id,subject_name',
            'sessionyear:id,sessionyear_name',
            'programyear:id,programyear_name',
            'level:id,level_name',
            'faculty:id,faculty_name',
            'department:id,department_name',
            'section:id,section_name',
        ])->where('employee_user_id', $userauth->id);

        if ($request->filled('permission_role')) {
            $query->where('permission_role', $request->permission_role);
        }

        $result = $query->get();

        $result->transform(function ($item) {
            $item->access_group_name =
                ($item->sessionyear->sessionyear_name ?? '-')
                . "::" . ($item->programyear->programyear_name ?? '-')
                . "::" . ($item->level->level_name ?? '-')
                . "::" . ($item->faculty->faculty_name ?? '-')
                . "::" . ($item->department->department_name ?? '-')
                . "::" . ($item->section->section_name ?? '-')
                . "::" . ($item->exam->exam_name ?? '-')
                . "::" . ($item->subject->subject_name ?? '-');
            return $item;
        });

        return response()->json([
            'data' => $result
        ], 200);
    }
}
