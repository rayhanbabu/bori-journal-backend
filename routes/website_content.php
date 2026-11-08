<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\WebsiteContent\GpaCategoryController;
use App\Http\Controllers\SchoolPanel\WebsiteContent\GpaListController;
use App\Http\Controllers\SchoolPanel\WebsiteContent\PageCategoryController;
use App\Http\Controllers\SchoolPanel\WebsiteContent\PageController;
use App\Http\Controllers\SchoolPanel\WebsiteContent\WebApiController;



    //Public Routes
    Route::middleware('ApiKeyMiddleware')->group(function () {
          Route::get('/{school_username}/web/school-info', [WebApiController::class,'school_info']);
          Route::get('/{school_username}/web/student-list', [WebApiController::class,'student_list']);
          Route::get('/{school_username}/web/gpa-category', [WebApiController::class,'gpa_category']);
          Route::get('/{school_username}/web/gpa', [WebApiController::class,'gpa']);
          Route::get('/{school_username}/web/page-category', [WebApiController::class,'page_category']);
          Route::get('/{school_username}/web/page', [WebApiController::class,'page']);
          Route::get('/{school_username}/web/employee', [WebApiController::class,'employee']);
          Route::get('/{school_username}/web/employee-designation', [WebApiController::class,'employee_designation']);
          Route::get('/{school_username}/web/employee-unit', [WebApiController::class,'employee_unit']);
    });


        Route::middleware('auth:sanctum')->group(function () {

         Route::get('/{school_username}/gpacategory', [GpaCategoryController::class, 'gpaCategory']);
         Route::get('/{school_username}/pagecategory', [PageCategoryController::class, 'pageCategory']);
         Route::get('/{school_username}/page', [PageController::class, 'page']);
         Route::get('/{school_username}/gpalist', [GpaListController::class, 'gpaList']);

     

     Route::middleware('WebsiteContentMiddleware:{school_username}')->group(function () {

          Route::post('/{school_username}/gpacategory-add', [GpaCategoryController::class, 'gpaCategory_add']);
          Route::post('/{school_username}/gpacategory-update/{id}', [GpaCategoryController::class, 'gpaCategory_update']);
          Route::delete('/{school_username}/gpacategory-delete/{id}', [GpaCategoryController::class, 'gpaCategory_delete']);

 
      
          Route::post('/{school_username}/pagecategory-add', [PageCategoryController::class, 'pageCategory_add']);
          Route::post('/{school_username}/pagecategory-update/{id}', [PageCategoryController::class, 'pageCategory_update']);
          Route::delete('/{school_username}/pagecategory-delete/{id}', [PageCategoryController::class, 'pageCategory_delete']);

         
            Route::post('/{school_username}/gpalist-add', [GpaListController::class, 'gpaList_add']);
            Route::post('/{school_username}/gpalist-update/{id}', [GpaListController::class, 'gpaList_update']);
            Route::delete('/{school_username}/gpalist-delete/{id}', [GpaListController::class, 'gpaList_delete']);


              // Page Routes
            
            Route::post('/{school_username}/page-add', [PageController::class, 'page_add']);
            Route::post('/{school_username}/page-update/{id}', [PageController::class, 'page_update']);
            Route::delete('/{school_username}/page-delete/{id}', [PageController::class, 'page_delete']);

        });

  });

?>