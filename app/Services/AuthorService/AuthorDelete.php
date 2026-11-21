<?php
namespace App\Services\AuthorService;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AuthorDelete
{
    public function handle(Request $request,$school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Author::where('school_username', $school_username)->findOrFail($id);

            if ($model->profile_picture) {
                $path = public_path('uploads/admin') . '/' . $model->profile_picture;
                if (File::exists($path)) {
                    File::delete($path);
                }
            }

            $model->delete();

            DB::commit();
            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete author',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
