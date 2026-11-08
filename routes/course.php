<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Course\CoursecategoryController;
use App\Http\Controllers\SchoolPanel\Course\CourseController;
use App\Http\Controllers\SchoolPanel\Course\CoursecontentController;
use App\Http\Controllers\SchoolPanel\Course\CourseuserController;

      Route::get('/{school_username}/course-view', [CourseuserController::class, 'course_view']);
      Route::get('/{school_username}/course-detail/{id}', [CourseuserController::class, 'course_detail']);

  Route::middleware('auth:sanctum')->group(function () {
   
        //  Route::middleware('CourseMiddleware:{school_username}')->group(function () {
        
        //  coursecategory
         Route::get('/{school_username}/coursecategory', [CoursecategoryController::class, 'coursecategory']);
         Route::post('/{school_username}/coursecategory-add', [CoursecategoryController::class, 'coursecategory_add']);
         Route::post('/{school_username}/coursecategory-update/{id}', [CoursecategoryController::class, 'coursecategory_update']);
         Route::delete('/{school_username}/coursecategory-delete/{id}', [CoursecategoryController::class, 'coursecategory_delete']);


         //  course
         Route::get('/{school_username}/course', [CourseController::class, 'course']);
         Route::post('/{school_username}/course-add', [CourseController::class, 'course_add']);
         Route::post('/{school_username}/course-update/{id}', [CourseController::class, 'course_update']);
         Route::delete('/{school_username}/course-delete/{id}', [CourseController::class, 'course_delete']);


              //  coursecontent
         Route::get('/{school_username}/coursecontent', [CoursecontentController::class, 'coursecontent']);
         Route::post('/{school_username}/coursecontent-add', [CoursecontentController::class, 'coursecontent_add']);
         Route::post('/{school_username}/coursecontent-update/{id}', [CoursecontentController::class, 'coursecontent_update']);
         Route::delete('/{school_username}/coursecontent-delete/{id}', [CoursecontentController::class, 'coursecontent_delete']);

     //  });


            //courseuser
            Route::middleware('CourseUserMiddleware:{school_username}')->group(function () {
                 Route::post('/{school_username}/course-enroll', [CourseuserController::class, 'course_enroll']);
                 Route::get('/{school_username}/my-all-course', [CourseuserController::class, 'my_all_course']);
            });


           //My Course
            Route::middleware('MyCourseMiddleware:{school_username}:{course_id}')->group(function () {
                 Route::get('/{school_username}/my-course/{course_id}', [CourseuserController::class, 'my_course']);
            });
          
     });

?>