<?php
namespace App\Services\ClassRoomService;

use App\Models\Classroom;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;


class ClassRoomDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $ClassRoom = Classroom::findOrFail($id);
            $this->deleteImage($ClassRoom->image);
            $ClassRoom->delete();

         
            DB::commit();
            return response()->json([
                'message' => 'Class Room deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'message' => 'Failed to delete Class Room',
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
