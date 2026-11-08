<?php

namespace App\Services\AgentService\SchoolassignService;

use App\Models\Agent;
use App\Models\Schoolassign;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SchoolassignUpdate
{
    public function handle($request, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();

            $model = Schoolassign::where('id', $id)->first();

            if (!$model) {
                return response()->json([
                    'message' => 'School assign not found',
                ], 404);
            }

            $previousUserId = $model->user_id;

            $validator = validator($request->all(), [
                'school_username' => 'required|string|exists:users,username',
                'agent_id' => 'required|integer|exists:agents,id',
                'assign_status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $agent = Agent::where('id', $request->agent_id)->first();
            if (!$agent) {
                return response()->json([
                    'message' => 'Agent not found',
                ], 400);
            }

            $exists = Schoolassign::where('school_username', $request->school_username)
                ->where('user_id', $agent->user_id)
                ->where('agent_id', $agent->id)
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'School assign already exists for this agent',
                ], 400);
            }

            $model->school_username = $request->school_username;
            $model->user_id = $agent->user_id;
            $model->agent_id = $agent->id;
            if ($request->has('assign_status')) {
                $model->assign_status = (bool) $request->assign_status;
            }
            $model->updated_by = $user_auth->id;
            $model->save();

            Cache::forget("user_info_{$previousUserId}");
            Cache::forget("user_info_{$agent->user_id}");

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update school assign',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
