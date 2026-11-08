<?php
namespace App\Services\AlumniService;

use App\Models\Alumni;
use App\Models\User;
use App\Models\User_role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;

class AlumniDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $alumni = Alumni::where('school_username', $school_username)->findOrFail($id);

            $user = User::findOrFail($alumni->user_id);
            $this->deleteImage($user->profile_picture);

            // Delete user role
            User_role::where('user_id', $alumni->user_id)->delete();

            // Delete alumni and user
            $alumni->delete();
            $user->delete();

            DB::commit();
            return response()->json([
                'message' => 'Alumni deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'message' => 'Failed to delete alumni',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function deleteImage($image)
    {
        if ($image) {
            $path = public_path('uploads/admin') . '/' . $image;
            if (File::exists($path)) {
                File::delete($path);
            }
        }
    }


}
