<?php
namespace App\Services\Setting\PermissionService;

use App\Models\Employeepermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
             $Permission = Employeepermission::where('school_username', $school_username)->findOrFail($id);
             $employeeUserId = $Permission->employee_user_id;
             $Permission->delete();

            DB::commit();

            Cache::forget("user_info_{$employeeUserId}");

            return response()->json([
                'message' => 'Permission deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'message' => 'Failed to delete permission',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
