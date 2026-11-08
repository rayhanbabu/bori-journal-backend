<?php

namespace App\Services\ClassRoomService;

use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class ClassRoomAdd
{
    public function handle(Request $request)
    {
        DB::beginTransaction();
         try {

            $user_auth = user();
            $username = $request->school_username;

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

            if($validator->fails()) {
                return response()->json([
                     'message' => 'Validation failed',
                     'errors' => $validator->errors(),
                 ], 422);
             }

              $classroom_group = $request->sessionyear_id."-".$request->programyear_id."-".$request->level_id
                 ."-".$request->faculty_id."-".$request->department_id."-".$request->section_id."-".$request->subject_id;

            $user = new Classroom();
            $user->school_username = $username;
            $user->sessionyear_id = $request->sessionyear_id;
            $user->programyear_id = $request->programyear_id;
            $user->level_id = $request->level_id;
            $user->faculty_id = $request->faculty_id;
            $user->department_id = $request->department_id;
            $user->section_id = $request->section_id;
            $user->subject_id = $request->subject_id;
            $user->category_type = $request->category_type;
            $user->content_type = $request->content_type;
            $user->title = $request->title;
            $user->description = $request->description;
            $user->link = $request->link;
            $user->classroom_group = $classroom_group;
            $user->created_by = $user_auth->id;

          if ($request->hasfile('image')) {
                $user->image = $this->uploadFile($request->file('image'), 'image');
            }

            $user->save();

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
