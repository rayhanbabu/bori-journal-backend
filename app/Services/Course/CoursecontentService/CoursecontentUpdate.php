<?php
namespace App\Services\Course\CoursecontentService;

use App\Models\Coursecontent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class CoursecontentUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth =user();
            $model = Coursecontent::findOrFail($id);
            $validator = validator($request->all(), [
                'coursecontent_name' => [
                    'required',
                    Rule::unique('coursecontents', 'coursecontent_name')
                        ->ignore($id)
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
          

            $model->coursecontent_name = $request->coursecontent_name;
            $model->coursecontent_status = $request->coursecontent_status;
            $model->course_id = $request->course_id;
            $model->content_type = $request->content_type;
            $model->serial = $request->serial;

            $model->link = $request->link;
           
             if ($request->hasFile('image')) {
                 $this->handleImageUpload($request, $model);
              }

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
                'message' => 'Failed to update course',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



     private function handleImageUpload($request, $model)
    {
        $path = public_path('uploads/admin') . '/' . $model->image;
        if ($model->image && File::exists($path)) {
            File::delete($path);
        }
        $image = $request->file('image');
        $fileName = 'image' . rand() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/admin'), $fileName);
        $model->image = $fileName;
    }


   

}
