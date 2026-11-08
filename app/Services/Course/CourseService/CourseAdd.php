<?php

namespace App\Services\Course\CourseService;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class CourseAdd
{
    public function handle(Request $request,$school_username)
    {

        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'course_name' => [
                    'required',
                     Rule::unique('courses', 'course_name')
                        ->where(function ($query) use ($school_username, $request) {
                            return $query->where('school_username', $school_username);
                        }),
                    ],
                'coursecategory_id' => 'required|exists:coursecategories,id',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

    
            $user_auth =user();
        
            $model = new Course();
            $model->course_name = $request->course_name;
            $model->course_status = $request->course_status;
            $model->coursecategory_id = $request->coursecategory_id;
            $model->description = $request->description;
            $model->serial = $request->serial;

             $model->amount = $request->amount;
             $model->short_link = $request->short_link;
             $model->instructor_id = $request->instructor_id;

              if ($request->hasfile('image')) {
                $model->image = $this->uploadFile($request->file('image'), 'image');
            }

            $model->created_by = $user_auth->id;
            $model->school_username = $school_username;
            $model->save();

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


      private function uploadFile($file, $prefix)
    {
        $fileName = $prefix . rand() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/admin'), $fileName);
        return $fileName;
    }


 
}
