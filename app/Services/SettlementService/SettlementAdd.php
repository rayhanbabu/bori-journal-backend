<?php

namespace App\Services\SettlementService;

use App\Models\User;
use App\Models\Settlement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use App\Models\School;

class SettlementAdd
{
    public function handle(Request $request)
    {
        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'amount' => 'integer|required',
                'school_username' => 'required|exists:schools,school_username',
                'note' => 'nullable|string',
                'notice' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $school = School::where('school_username', $request->school_username)->first();

            $user_auth = user();

            $settlement = new Settlement();
            $settlement->amount = $request->amount;
            $settlement->school_username = $request->school_username;
            $settlement->note = $request->note;
            $settlement->notice = $request->notice;
            $settlement->placement_time = now();

            $settlement->bank_name = $school->bank_name;
            $settlement->branch_name = $school->branch_name;
            $settlement->account_name = $school->account_name;
            $settlement->account_number = $school->account_number;
            $settlement->routing_number = $school->routing_number;

            $settlement->created_by = $user_auth->id;
            $settlement->save();

            DB::commit();

            return response()->json([
                  'message' => 'Manager added successfully',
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
