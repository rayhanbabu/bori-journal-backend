<?php
namespace App\Services\Library\BookService;

use App\Models\Booklist;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BookDelete
{
    public function handle(Request $request,$school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Booklist::findOrFail($id); 
            // Delete agent and user
            $book=Booklist::where('book_number',$model->book_number)->where('school_username',$school_username)->get();
            $model->delete();
            if($book->count() == 1){
                Book::where('id',$book->first()->book_id)->where('school_username',$school_username)->delete();
            }

            DB::commit();
            return response()->json([
                'message' => 'Data deleted successfully',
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


}
