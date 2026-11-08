<?php
namespace App\Services\ClassRoomService;

use App\Models\Classroom;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class ClassRoomUpdate
{
    public function handle($request, $school_username, $id)
    {

        DB::beginTransaction();
        try {
            $user_auth = user();
            $ClassRoom = Classroom::findOrFail($id);

          $validator = validator($request->all(), [
                 'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                 'programyear_id' => 'required|integer|exists:programyears,id',
                 'level_id' => 'required|integer|exists:levels,id',
                 'faculty_id' => 'required|integer|exists:faculties,id',
                 'department_id' => 'required|integer|exists:departments,id',
                 'section_id' => 'required|integer|exists:sections,id',
                 'subject_id' => 'required|exists:subjects,id',
                 'title' => 'required|string|max:255',
                 'category_type' => 'required|string|max:255',
                 'content_type' => ['required', Rule::in(['link', 'upload'])],
                 'description' => 'nullable',
                 'link' => 'nullable|max:255',
                 'image' => 'nullable|mimes:jpeg,png,jpg,pdf|max:2048',
                 'status' => 'nullable|boolean',             
              ]);

         if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
          }



            $ClassRoom->sessionyear_id = $request->sessionyear_id;
            $ClassRoom->programyear_id = $request->programyear_id;
            $ClassRoom->level_id = $request->level_id;
            $ClassRoom->faculty_id = $request->faculty_id;
            $ClassRoom->department_id = $request->department_id;
            $ClassRoom->section_id = $request->section_id;
            $ClassRoom->subject_id = $request->subject_id;
            $ClassRoom->category_type = $request->category_type;
            $ClassRoom->content_type = $request->content_type;
            $ClassRoom->title = $request->title;
            $ClassRoom->description = $request->description;
            $ClassRoom->link = $request->link;
            $ClassRoom->status = $request->status;
            $classroom_group = $request->sessionyear_id."-".$request->programyear_id."-".$request->level_id
                 ."-".$request->faculty_id."-".$request->department_id."-".$request->section_id."-".$request->subject_id;
            $ClassRoom->classroom_group = $classroom_group;
            
            $ClassRoom->updated_by = $user_auth->id;

             if ($request->hasFile('image')) {
                 $this->handleImageUpload($request, $ClassRoom);
              }

            $ClassRoom->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update classroom',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    private function handleImageUpload($request, $ClassRoom)
    {
        $path = public_path('uploads/admin') . '/' . $ClassRoom->image;
        if ($ClassRoom->image && File::exists($path)) {
            File::delete($path);
        }
        $image = $request->file('image');
        $fileName = 'image' . rand() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/admin'), $fileName);
        $ClassRoom->image = $fileName;
    }

}
