<?php
namespace App\Services\Setting\EmailtamplateService;

use App\Models\Emailtamplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailtamplateDelete
{
    public function handle(Request $request,$school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Emailtamplate::where('school_username', $school_username)->findOrFail($id);
            $model->delete();

            DB::commit();
            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete email template',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
