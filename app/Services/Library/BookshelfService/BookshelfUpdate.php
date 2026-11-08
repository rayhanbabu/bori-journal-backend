<?php
namespace App\Services\Library\BookshelfService;

use App\Models\Bookshelf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class BookshelfUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth =user();
            $model = Bookshelf::findOrFail($id);
            $validator = validator($request->all(), [
                'bookshelf_name' => [
                    'required',
                    Rule::unique('bookshelves', 'bookshelf_name')
                        ->ignore($id)
                        ->where(function ($query) use ($school_username, $request) {
                            return $query->where('school_username', $school_username);
                        }),
                ],
               
            ]);
            

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }
          

          $model->bookshelf_name = $request->bookshelf_name;
          $model->bookshelf_status = $request->status;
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
                'message' => 'Failed to update school',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

   

}
