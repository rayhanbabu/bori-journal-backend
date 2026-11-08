<?php
namespace App\Services\MarkService;


use App\Models\Mark;
use App\Models\Markinfo;
use App\Models\Finalresult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;

class MarkUpdateClass
{
    public function handle($request, $school_username)
    {
        DB::beginTransaction();
        try {
    
            $total_class_status=$request->total_class_status;
             if($total_class_status ==1){
                  $finalresult = Finalresult::where('school_username', $school_username)
                  ->where('finalresult_group', $request->finalresult_group)
                  ->update(['total_class' => $request->total_class]);
                DB::commit();
                return response()->json([
                'message' => 'Data updated successfully',
            ], 200);
            }
            // Validate input
            $validator = validator($request->all(), [
                'id'          => 'required|integer|exists:finalresults,id',
                'absent_class'  => 'required|numeric',
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors'  => $validator->errors(),
                ], 422);
            }
    
            // Find finalresult record
            $finalresult = Finalresult::find($request->id);
            if (!$finalresult) {
                return response()->json([
                    'message' => 'Final result not found',
                ], 400);
            }
            $finalresult->absent_class = $request->absent_class;
            $finalresult->save();
    
            DB::commit();
    
            return response()->json([
                'message' => 'Data updated successfully',
                'finalresult'    => $finalresult,
            ], 200);
    
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update mark',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }



        }

          // return 0;
