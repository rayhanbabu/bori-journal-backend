<?php

namespace App\Services\AgentService\SchoolassignService;

use App\Models\Schoolassign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SchoolassignDelete
{
    public function handle(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $model = Schoolassign::where('id', $id)->first();

            if (!$model) {
                return response()->json([
                    'message' => 'School assign not found',
                ], 404);
            }

            $agentUserId = $model->user_id;
            $model->delete();

            Cache::forget("user_info_{$agentUserId}");

            DB::commit();

            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete school assign',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
