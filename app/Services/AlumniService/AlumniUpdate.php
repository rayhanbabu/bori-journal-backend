<?php
namespace App\Services\AlumniService;

use App\Models\Alumni;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;

class AlumniUpdate
{
    public function handle($request, $school_username, $id)
    {

        DB::beginTransaction();
        try {
            $alumni = Alumni::findOrFail($id);

        $validator = validator($request->all(), [
                 'name' => 'required',
                 'email' => 'required|unique:users,email,' . $alumni->user_id,
                 'phone' => 'required|unique:users,phone,' . $alumni->user_id,
                 'batch_id' => 'required|integer|exists:batches,id',
                 'profile_picture' => 'image|mimes:jpeg,png,jpg|max:600',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

      
            $alumni->user->name = $request->name;
            $alumni->user->email = $request->email;
            $alumni->user->phone = $request->phone;
            $alumni->batch_id = $request->batch_id;
            $alumni->current_address = $request->current_address;
            $alumni->permanent_address = $request->permanent_address;
            $alumni->organization = $request->organization;
            $alumni->designation = $request->designation;
            $alumni->about_us = $request->about_us;
           

            if ($request->hasfile('profile_picture')) {
                $this->handleProfilePictureUpload($request, $alumni);
            }
            $alumni->user->save();
            $alumni->save();

            DB::commit();

            return response()->json([
                'message' => 'Alumni updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'message' => 'Failed to update alumni',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

   

    private function handleProfilePictureUpload($request, $alumni)
    {
        $path = public_path('uploads/admin') . '/' . $alumni->user->profile_picture;
        if ($alumni->user->profile_picture && File::exists($path)) {
            File::delete($path);
        }
        $image = $request->file('profile_picture');
        $fileName = 'profile_picture' . rand() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/admin'), $fileName);
        $alumni->user->profile_picture = $fileName;
    }
}
