<?php
namespace App\Services\Library\BookissueService;

use App\Models\Bookissue;
use Illuminate\Http\Request;
use App\Models\Booklist;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class BookissueReturn
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {


            $validator = validator($request->all(), [
                'comment' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

             $user_auth = user();

            $model = Bookissue::findOrFail($id);

            if($model->issue_status != 'Issued'){
                return response()->json([
                    'message' => 'This book is not issued',
                ], 400);
            }
            $model->issue_status = 'Returned';
            $model->return_date = date('Y-m-d');
            $model->return_at = date('Y-m-d H:i:s');
            $model->return_by = $user_auth->id;
            $model->comment = $request->input('comment');
            $model->save();

            $booklist = Booklist::find($model->booklist_id);
            $booklist->status = 'Available';
            $booklist->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update school',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

   

}
