<?php

namespace App\Services\Setting\PermissionService;

use App\Models\Employeepermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
         try {
            $user_auth = user();

              $validator = validator($request->all(), [
                 'employee_user_id' => 'required|integer|exists:users,id',
                 'permission_role' => 'required|exists:permissions,permission',
            ]);

            if($validator->fails()) {
                return response()->json([
                     'message' => 'Validation failed',
                     'errors' => $validator->errors(),
                 ], 422);
             }

            $Permission = new Employeepermission();
            $Permission->school_username = $school_username;
            $Permission->employee_user_id = $request->employee_user_id;
            $Permission->permission_role = $request->permission_role;
            $Permission->permission_type = $request->permission_type;
            $Permission->created_by = $user_auth->id;
            $Permission->save();

            DB::commit();

            Cache::forget("user_info_{$request->employee_user_id}");

            return response()->json([
                  'message' => 'Data added successfully',
              ], 200);

         } catch (\Exception $e) {
              DB::rollback();

              return response()->json([
                  'message' => 'Failed to Add ',
                  'error' => $e->getMessage(),
              ], 500);
        }
    }

  }
