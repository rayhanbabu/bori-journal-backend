<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Student\StudentController;

  Route::middleware('auth:sanctum')->group(function () {
      Route::middleware('StudentMiddleware:{school_username}')->group(function () {

            Route::post('/{school_username}/student-add', [StudentController::class, 'student_add']);
        
            Route::post('/{school_username}/student-update/{id}', [StudentController::class, 'student_update']);
            Route::delete('/{school_username}/student-delete/{id}', [StudentController::class, 'student_delete']);
            Route::post('/{school_username}/student-group-delete', [StudentController::class, 'student_group_delete']);


            // english_name, bangla_name, phone, email, gender, relgion_id,roll  excel Sheet
            Route::post('/{school_username}/student-import', [StudentController::class,'student_import']);
            Route::post('/{school_username}/student-transfer', [StudentController::class,'student_transfer']);
            Route::post('/{school_username}/student-subject/{id}', [StudentController::class,'student_subject']);
            Route::post('/{school_username}/student-mark', [StudentController::class,'student_mark']);
            Route::post('/{school_username}/mark-delete', [StudentController::class,'mark_delete']);
           

       
         Route::get('/{school_username}/student-export', [StudentController::class, 'student_export']);

         // Studetn migration 
          Route::get('/{school_username}/student-merit-list', [StudentController::class, 'student_merit_list']);
          Route::post('/{school_username}/student-migration', [StudentController::class,'student_migration']);

       });


      Route::middleware('SupperManager')->group(function () {
           Route::post('/{school_username}/running-enroll', [StudentController::class,'running_enroll']);
           Route::post('/{school_username}/enroll-group-wise-delete', [StudentController::class,'enroll_group_wise_delete']);
           Route::delete('/{school_username}/student-enroll-delete/{enroll_id}', [StudentController::class,'student_enroll_delete']);

          
          // One subject delete with enrollment
         Route::post('/{school_username}/one-subject-delete', [StudentController::class,'one_subject_delete']);
         Route::post('/{school_username}/student-combined_result-status', [StudentController::class,'student_combined_result_status']);
          
         Route::post('/{school_username}/one-subject-one-student-delete', [StudentController::class,'one_subject_delete_one_student']);

   
           });

      
      Route::middleware('StudentReadMiddleware:{school_username}')->group(function () {
             Route::get('/{school_username}/student', [StudentController::class, 'student']);
             Route::get('/{school_username}/student-view/{id}', [StudentController::class, 'student_view']);
             
      });


     

  });



?>