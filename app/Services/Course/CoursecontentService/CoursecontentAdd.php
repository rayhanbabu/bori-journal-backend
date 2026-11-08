<?php

namespace App\Services\Course\CoursecontentService;

use App\Models\Coursecontent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class CoursecontentAdd
{
    public function handle(Request $request,$school_username)
    {

        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'coursecontent_name' => [
                    'required',
                     Rule::unique('coursecontents', 'coursecontent_name')
                        ->where(function ($query) use ($school_username, $request) {
                            return $query->where('school_username', $school_username);
                        }),
                    ],
                'course_id' => 'required|exists:courses,id',
                'image' => 'nullable|mimes:pdf|max:2048',
                'content_type' => 'required|in:video,pdf',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

    
            $user_auth =user();
        
            $model = new Coursecontent();
            $model->coursecontent_name = $request->coursecontent_name;
            $model->coursecontent_status = $request->coursecontent_status;
            $model->course_id = $request->course_id;
            $model->content_type = $request->content_type;
            $model->serial = $request->serial;


             $model->link = $request->link;
          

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
