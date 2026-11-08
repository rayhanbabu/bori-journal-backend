<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Library\AuthorController;
use App\Http\Controllers\SchoolPanel\Library\PublisherController;
use App\Http\Controllers\SchoolPanel\Library\BookshelfController;
use App\Http\Controllers\SchoolPanel\Library\BookcategoryController;
use App\Http\Controllers\SchoolPanel\Library\BookController;
use App\Http\Controllers\SchoolPanel\Library\BookissueController;

  Route::middleware('auth:sanctum')->group(function () {
   
     Route::middleware('LibraryMiddleware:{school_username}')->group(function () {
           // author
           Route::get('/{school_username}/author', [AuthorController::class, 'author']);
           Route::post('/{school_username}/author-add', [AuthorController::class, 'author_add']);
           Route::post('/{school_username}/author-update/{id}', [AuthorController::class, 'author_update']);
           Route::delete('/{school_username}/author-delete/{id}', [AuthorController::class, 'author_delete']); 
                  
                  
          // publisher
          Route::get('/{school_username}/publisher', [PublisherController::class, 'publisher']);
          Route::post('/{school_username}/publisher-add', [PublisherController::class, 'publisher_add']);
          Route::post('/{school_username}/publisher-update/{id}', [PublisherController::class, 'publisher_update']);
          Route::delete('/{school_username}/publisher-delete/{id}', [PublisherController::class, 'publisher_delete']);   

         // bookshelf
         Route::get('/{school_username}/bookshelf', [BookshelfController::class, 'bookshelf']);
         Route::post('/{school_username}/bookshelf-add', [BookshelfController::class, 'bookshelf_add']);
         Route::post('/{school_username}/bookshelf-update/{id}', [BookshelfController::class, 'bookshelf_update']);
         Route::delete('/{school_username}/bookshelf-delete/{id}', [BookshelfController::class, 'bookshelf_delete']);
                  
        //  bookcategory
         Route::get('/{school_username}/bookcategory', [BookcategoryController::class, 'bookcategory']);
         Route::post('/{school_username}/bookcategory-add', [BookcategoryController::class, 'bookcategory_add']);
         Route::post('/{school_username}/bookcategory-update/{id}', [BookcategoryController::class, 'bookcategory_update']);
         Route::delete('/{school_username}/bookcategory-delete/{id}', [BookcategoryController::class, 'bookcategory_delete']);


         // book
         Route::get('/{school_username}/book', [BookController::class, 'book']);
         Route::get('/{school_username}/unique-book', [BookController::class, 'unique_book']);
         Route::post('/{school_username}/book-add', [BookController::class, 'book_add']);
         Route::post('/{school_username}/book-update/{id}', [BookController::class, 'book_update']);
         Route::delete('/{school_username}/book-delete/{id}', [BookController::class, 'book_delete']);
         Route::post('/{school_username}/book-copy/{id}', [BookController::class, 'book_copy']);


         //bookissue
         Route::get('/{school_username}/bookissue', [BookissueController::class, 'bookissue']);
         Route::post('/{school_username}/bookissue-add', [BookissueController::class, 'bookissue_add']);
         Route::post('/{school_username}/bookissue-return/{id}', [BookissueController::class, 'bookissue_return']);
         Route::delete('/{school_username}/bookissue-delete/{id}', [BookissueController::class, 'bookissue_delete']);
       
        
        
        
      });
          
          });

?>