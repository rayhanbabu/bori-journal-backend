<?php
namespace App\Services\SettlementService;

use App\Models\Agent;
use App\Models\Settlement;
use App\Models\User_role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SettlementDelete
{
    public function handle(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $settlement = Settlement::findOrFail($id);
            $this->deleteImage($settlement->image);

            // Delete user role
            $settlement->delete();

            DB::commit();
            return response()->json([
                'message' => 'Settlement deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete agent',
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
