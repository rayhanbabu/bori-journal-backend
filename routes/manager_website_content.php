<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\WebsiteContent\WebApiController;
use App\Http\Controllers\Manager\WebsiteContent\ManagerPageCategoryController;
use App\Http\Controllers\Manager\WebsiteContent\ManagerPageController;



    //Public Routes (fixed school_username: rayhanbabu)
    Route::middleware('ApiKeyMiddleware')->group(function () {
          Route::get('/manager/web/page-category', [WebApiController::class,'page_category'])
               ->defaults('school_username', 'rayhanbabu');
          Route::get('/manager/web/page', [WebApiController::class,'page'])
               ->defaults('school_username', 'rayhanbabu');
    });


        Route::middleware('auth:sanctum')->group(function () {

       
       
         

     Route::middleware('ManagerWebsiteContentMiddleware')->group(function () {

          // Page Category Routes
           Route::get('/pagecategory', [ManagerPageCategoryController::class, 'pageCategory']);
           Route::get('/page', [ManagerPageController::class, 'page']);
         

           Route::post('/pagecategory-add', [ManagerPageCategoryController::class, 'pageCategory_add']);
           Route::post('/pagecategory-update/{id}', [ManagerPageCategoryController::class, 'pageCategory_update']);
           Route::delete('/pagecategory-delete/{id}', [ManagerPageCategoryController::class, 'pageCategory_delete']);
        
           // Page Routes
           Route::post('/page-add', [ManagerPageController::class, 'page_add']);
           Route::post('/page-update/{id}', [ManagerPageController::class, 'page_update']);
           Route::delete('/page-delete/{id}', [ManagerPageController::class, 'page_delete']);

        });

  });

?>
