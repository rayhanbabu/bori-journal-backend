<?php

namespace App\Services\Attendance\LeaveapplyService;

use App\Models\Leaveapply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class LeaveapplyDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Leaveapply::where('school_username', $school_username)->findOrFail($id);

            $unauthorized = authorize_role($school_username, $model->employee_id);
            if (!$unauthorized) {
                return response()->json([
                    'message' => 'You are not authorized to delete leave apply',
                ], 403);
            }

            if ($model->file) {
                $path = public_path('uploads/admin') . '/' . $model->file;
                if (File::exists($path)) {
                    File::delete($path);
                }
            }

            $model->delete();

            DB::commit();

            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete agent',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
