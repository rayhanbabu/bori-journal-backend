<?php
namespace App\Services\Course\CourseService;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class CourseUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth =user();
            $model = Course::findOrFail($id);
            $validator = validator($request->all(), [
                'course_name' => [
                    'required',
                    Rule::unique('courses', 'course_name')
                        ->ignore($id)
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
          

            $model->course_name = $request->course_name;
            $model->course_status = $request->course_status;
            $model->coursecategory_id = $request->coursecategory_id;
            $model->description = $request->description;
            $model->serial = $request->serial;

             $model->amount = $request->amount;
             $model->short_link = $request->short_link;
             $model->instructor_id = $request->instructor_id;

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
