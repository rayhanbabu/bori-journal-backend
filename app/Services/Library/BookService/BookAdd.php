<?php

namespace App\Services\Library\BookService;

use App\Models\Book;
use App\Models\Booklist;
use App\Models\Booklistauthor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class BookAdd
{
    public function handle(Request $request,$school_username)
    {

        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'book_name' => [
                    'required',
                     Rule::unique('books', 'book_name')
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

            $author_ids = $request->author_id;
            $author_ids = is_array($author_ids) ? $author_ids : [$author_ids];
            $author_ids = array_unique($author_ids); // Remove duplicates
            $author_ids = array_filter($author_ids); 

    

        $start_number = 10000;
        $lastBook = Book::where('school_username', $school_username)
                                ->orderBy('book_number', 'desc')
                                ->first();

         $newBookNumber = $lastBook ? $lastBook->book_number + 1 : $start_number;

            $user_auth =user();
        
            $model = new Book();
            $model->school_username = $school_username;
            $model->book_name = $request->book_name;
            $model->book_number = $newBookNumber;
            $model->created_by = $user_auth->id; 
            $model->save();

              $booklist = new Booklist();
              $booklist->school_username = $school_username;
              $booklist->book_id = $model->id;
              $booklist->book_number = $model->book_number;
              $booklist->book_code = $model->book_number.'-'. 1; 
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
              $booklist->created_by = $user_auth->id; 
              $booklist->status = 'Available';

              $booklist->save();

                // Attach authors to the book
                foreach ($author_ids as $author_id) {
                    $booklistAuthor = new Booklistauthor();
                    $booklistAuthor->school_username = $school_username;
                    $booklistAuthor->booklist_id = $booklist->id;
                    $booklistAuthor->author_id = $author_id; 
                    $booklistAuthor->save();
                }





            DB::commit();

            return response()->json([
                  'message' => 'Data added successfully',
              ], 200);

         } catch (\Exception $e) {
              DB::rollback();
           
              return response()->json([
                  'message' => 'Failed to Add ',
                  'error' => $e->getMessage(),
              ], 500);
        }
    }

 
}
