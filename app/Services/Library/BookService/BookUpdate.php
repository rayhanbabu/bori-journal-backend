<?php
namespace App\Services\Library\BookService;

use App\Models\Booklist;
use App\Models\Booklistauthor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class BookUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth =user();
            $booklist = Booklist::findOrFail($id);
            $validator = validator($request->all(), [
                'book_name' => [
                    'required',
                    Rule::unique('books', 'book_name')
                        ->ignore($booklist->book_id)
                        ->where(function ($query) use ($school_username, $request) {
                            return $query->where('school_username', $school_username);
                        }),
                 ],
                  'publisher_id' => 'required|exists:publishers,id',
                  'bookcategory_id' => 'required|exists:bookcategories,id',
                  'bookshelf_id' => 'required|exists:bookshelves,id',
                  'author_id' => 'required|array',
                  'author_id.*'      => 'integer|exists:authors,id',   

               
            ]);
            

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

           
              $author_ids = array_unique(array_filter($request->author_id));

          
              $booklist->book->book_name = $request->book_name;
          
              $booklist->status = $request->status;
              $booklist->publisher_id = $request->publisher_id;
              $booklist->bookcategory_id = $request->bookcategory_id;
              $booklist->bookshelf_id = $request->bookshelf_id;
              $booklist->purchase_year = $request->purchase_year;
              $booklist->publisher_place = $request->publisher_place;
              $booklist->edition = $request->edition;
              $booklist->total_page = $request->total_page;
              $booklist->volume = $request->volume;
              $booklist->isbn_no = $request->isbn_no;
              $booklist->source = $request->source;
              $booklist->price = $request->price;
              $booklist->cover = $request->cover;
              $booklist->book_description = $request->book_description;
              $booklist->purchase_date = $request->purchase_date;

              $booklist->updated_by = $user_auth->id; 

        
          
              $booklist->save();
              $booklist->book->save();

                // Update authors
                Booklistauthor::where('booklist_id', $booklist->id)->delete();
                foreach ($author_ids as $author_id) {
                    $booklistAuthor = new Booklistauthor();
                    $booklistAuthor->school_username = $school_username;
                    $booklistAuthor->booklist_id = $booklist->id;
                    $booklistAuthor->author_id = $author_id; 
                    $booklistAuthor->save();
                }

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
