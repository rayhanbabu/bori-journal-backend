<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Attendance\LeaveapplyController;
use App\Http\Controllers\SchoolPanel\Attendance\ShiftgroupController;
use App\Http\Controllers\SchoolPanel\Attendance\RosterController;

    Route::middleware('auth:sanctum')->group(function () {
       
    Route::get('/{school_username}/shiftgroup', [ShiftgroupController::class, 'shiftgroup']);
     Route::get('/{school_username}/roster-employee-list/{employee_id}', [RosterController::class, 'roster_employee_list']);

     
    // leaveapply
    Route::get('/{school_username}/leaveapply', [LeaveapplyController::class, 'leaveapply']);
    Route::get('/{school_username}/remaining-leave/{employee_id}/{year}', [LeaveapplyController::class, 'remaining_leave']);
    Route::post('/{school_username}/leaveapply-add', [LeaveapplyController::class, 'leaveapply_add']);
    Route::post('/{school_username}/leaveapply-update/{id}', [LeaveapplyController::class, 'leaveapply_update']);
    Route::delete('/{school_username}/leaveapply-delete/{id}', [LeaveapplyController::class, 'leaveapply_delete']);

     Route::middleware('EmployeeAttendanceMiddleware:{school_username}')->group(function () {

   
 
    Route::get('/{school_username}/roster-list', [RosterController::class, 'roster_list']);
    
       

        Route::post('/{school_username}/leaveapply-second-approve/{id}', [LeaveapplyController::class, 'leaveapply_second_approve']);

        // shiftgroup
        Route::post('/{school_username}/shiftgroup-add', [ShiftgroupController::class, 'shiftgroup_add']);
        Route::post('/{school_username}/shiftgroup-update/{id}', [ShiftgroupController::class, 'shiftgroup_update']);
        Route::delete('/{school_username}/shiftgroup-delete/{id}', [ShiftgroupController::class, 'shiftgroup_delete']);

        // roster
        Route::post('/{school_username}/roster-shift-update-single-shiftgroup/{id}', [RosterController::class, 'roster_shift_update_single_shiftgroup']);
        Route::post('/{school_username}/roster-shift-update-multiple-shiftgroup', [RosterController::class, 'roster_shift_update_multiple_shiftgroup']);
        Route::post('/{school_username}/roster-rotation-update', [RosterController::class, 'roster_rotation_update']);
        Route::post('/{school_username}/employee-roster-override-update/{employee_id}', [RosterController::class, 'employee_roster_override_update']);
      


     
             });

       
             
            
         

        
          

         

    

    });


 
?>


