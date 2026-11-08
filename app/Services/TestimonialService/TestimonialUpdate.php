<?php
namespace App\Services\TestimonialService;

use App\Models\Testimonial;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;

class TestimonialUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth =user();
            $model = Testimonial::findOrFail($id);

            $validator = validator($request->all(), [
                'name' => 'required|string|max:255',
                'father_name' => 'required|string|max:255',
                'mother_name' => 'required|string|max:255',
                'date_of_birth' => 'required|date',
                'address' => 'required|string|max:500',
                'group_name' => 'required|string|max:255',
                'session_name' => 'required|string|max:255',
                'year' => 'required|integer',
                'board_name' => 'required|string|max:255',
                'registration' => 'required|string|max:100',
                'roll' => 'required|string|max:100',
                'gpa' => 'required|string|max:10',
                'grade' => 'required|string|max:10',
            ]);
            

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

            $model->name = $request->name;
            $model->father_name = $request->father_name;
            $model->mother_name = $request->mother_name;
            $model->address = $request->address;
            $model->date_of_birth = $request->date_of_birth;
            $model->group_name = $request->group_name;
            $model->session_name = $request->session_name;
            $model->year = $request->year;
            $model->board_name = $request->board_name;
            $model->registration = $request->registration;
            $model->roll = $request->roll;
            $model->gpa = $request->gpa;
            $model->grade = $request->grade;
            $model->updated_by = $user_auth->id; 
          
            $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update school',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

   

}
