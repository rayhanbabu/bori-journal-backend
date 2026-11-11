<?php
namespace App\Services\Setting\PermissionService;

use App\Models\Employeepermission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionUpdate
{
    public function handle($request, $school_username, $id)
    {

        DB::beginTransaction();
        try {
            $user_auth = user();
            $Permission = Employeepermission::where('school_username', $school_username)->findOrFail($id);
            $oldEmployeeUserId = $Permission->employee_user_id;

            $validator = validator($request->all(), [
                 'employee_user_id' => 'required|integer|exists:users,id',
                 'permission_role' => 'required|exists:permissions,permission',
            ]);

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

            $Permission->employee_user_id = $request->employee_user_id;
            $Permission->permission_role = $request->permission_role;
            $Permission->permission_type = $request->permission_type;
            $Permission->updated_by = $user_auth->id;
            $Permission->save();

            DB::commit();

            Cache::forget("user_info_{$oldEmployeeUserId}");
            if ($request->employee_user_id != $oldEmployeeUserId) {
                Cache::forget("user_info_{$request->employee_user_id}");
            }

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);

         } catch (\Exception $e) {
             DB::rollback();
              return response()->json([
                  'status' => 'error',
                  'message' => 'Failed to update permission',
                  'error' => $e->getMessage(),
              ], 500);
         }
    }

}
