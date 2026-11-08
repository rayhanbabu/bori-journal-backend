<?php
namespace App\Services\StudentService;

use App\Models\Student;
use App\Models\User;
use App\Models\Enroll;
use App\Models\User_role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class StudentEnrollDelete
{
    public function handle(Request $request, $school_username, $enroll_id)
    {
        DB::beginTransaction();
    
        try {

             $user_auth = user();
            $enroll= Enroll::where('school_username', $school_username)->where('id', $enroll_id)
                ->first();
                
            if (!$enroll) {
                return response()->json([
                    'message' => 'Enrollment not found.',
                ], 404);
            }

            $enroll->delete();
          
    
            DB::commit();
            return response()->json([
                'message'                => 'student and related data deleted successfully.',
            ], 200);
    
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to delete agent',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
    





}
