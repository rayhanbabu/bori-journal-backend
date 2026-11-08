<?php

namespace App\Services\AgentService\SchoolassignService;

use App\Models\Agent;
use App\Models\Schoolassign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SchoolassignAdd
{
    public function handle(Request $request)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();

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
                ->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'School assign already exists for this agent',
                ], 400);
            }

            $model = new Schoolassign();
            $model->school_username = $request->school_username;
            $model->user_id = $agent->user_id;
            $model->agent_id = $agent->id;
            $model->assign_status = $request->has('assign_status') ? (bool) $request->assign_status : true;
            $model->created_by = $user_auth->id;
            $model->save();

            Cache::forget("user_info_{$agent->user_id}");

            DB::commit();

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
