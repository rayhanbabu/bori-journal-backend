<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\WebsiteContent\PageCategoryController;
use App\Http\Controllers\SchoolPanel\WebsiteContent\PageController;
use App\Http\Controllers\SchoolPanel\WebsiteContent\WebApiController;



    //Public Routes
    Route::middleware('ApiKeyMiddleware')->group(function () {
          Route::get('/{school_username}/web/school-info', [WebApiController::class,'school_info']);
          Route::get('/{school_username}/web/page-category', [WebApiController::class,'page_category']);
          Route::get('/{school_username}/web/page', [WebApiController::class,'page']);
          Route::get('/{school_username}/web/employee', [WebApiController::class,'employee']);
          Route::get('/{school_username}/web/employee-designation', [WebApiController::class,'employee_designation']);
          Route::get('/{school_username}/web/volume', [WebApiController::class,'volume']);
          Route::get('/{school_username}/web/issue', [WebApiController::class,'issue']);
          Route::get('/{school_username}/web/archive', [WebApiController::class,'archive']);
          Route::get('/{school_username}/web/articletype', [WebApiController::class,'articletype']);
          Route::get('/{school_username}/web/supplementaryfile', [WebApiController::class,'supplementaryfile']);
          Route::get('/{school_username}/web/contribution', [WebApiController::class,'contribution']);
          Route::get('/{school_username}/web/university', [WebApiController::class,'university']);
    });


        Route::middleware('auth:sanctum')->group(function () {

         Route::get('/{school_username}/pagecategory', [PageCategoryController::class, 'pageCategory']);
         Route::get('/{school_username}/page', [PageController::class, 'page']);

     

     Route::middleware('WebsiteContentMiddleware:{school_username}')->group(function () {

          Route::post('/{school_username}/pagecategory-add', [PageCategoryController::class, 'pageCategory_add']);
          Route::post('/{school_username}/pagecategory-update/{id}', [PageCategoryController::class, 'pageCategory_update']);
          Route::delete('/{school_username}/pagecategory-delete/{id}', [PageCategoryController::class, 'pageCategory_delete']);

              // Page Routes
            
            Route::post('/{school_username}/page-add', [PageController::class, 'page_add']);
            Route::post('/{school_username}/page-update/{id}', [PageController::class, 'page_update']);
            Route::delete('/{school_username}/page-delete/{id}', [PageController::class, 'page_delete']);

        });

  });

?>