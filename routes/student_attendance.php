<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Attendance\AttendanceController;
use App\Http\Controllers\SchoolPanel\Attendance\StudentattendanceController;

    Route::middleware('auth:sanctum')->group(function () {

    Route::get('/{school_username}/attendance-log-list', [StudentattendanceController::class, 'attendance_log_list']);
      
    
    Route::middleware('StudentAttendanceMiddleware:{school_username}')->group(function () {

            //old attendance routes
            Route::get('/{school_username}/attendance', [AttendanceController::class, 'attendance']);
            Route::post('/{school_username}/attendance-add', [AttendanceController::class, 'attendance_add']);
            Route::post('/{school_username}/attendance-update', [AttendanceController::class, 'attendance_update']);
            //Route::delete('/{school_username}/attendance-delete/{id}', [AttendanceController::class, 'attendance_delete']);

             Route::post('/{school_username}/attendance/final-submission', [AttendanceController::class, 'attendance_final_submission']);
             


             //new attendance routes
             Route::post('/{school_username}/attendance-demo-send', [StudentattendanceController::class, 'attendance_demo_send']);
         
             Route::get('/{school_username}/attendance-report-list', [StudentattendanceController::class, 'attendance_report_list']);
             Route::get('/{school_username}/attendance-monthly-report', [StudentattendanceController::class, 'attendance_monthly_report']);
             Route::get('/{school_username}/attendance-list', [StudentattendanceController::class, 'attendance_list']);
      
             Route::post('/{school_username}/attendance-manual-update', [StudentattendanceController::class, 'attendance_manual_update']);

             Route::post('/{school_username}/attendance-final-submission', [StudentattendanceController::class, 'attendance_final_submission']);
          
          
             Route::post('/{school_username}/attendance-create', [StudentattendanceController::class, 'attendance_create']);
             Route::post('/{school_username}/attendance-delete', [StudentattendanceController::class, 'attendance_delete']);
      
          
             });

       
             
            
         

        
          

         

    

    });


 
?>


