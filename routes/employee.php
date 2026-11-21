<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Employee\EmployeeController;



  Route::middleware('auth:sanctum')->group(function () {

      Route::post('/{school_username}/employee-profile-update', [EmployeeController::class, 'employee_profile_update']);

      Route::middleware('PayrollMiddleware:{school_username}')->group(function () {
            
            Route::post('/{school_username}/employee-add', [EmployeeController::class, 'employee_add']);

            Route::post('/{school_username}/employee-update/{id}', [EmployeeController::class, 'employee_update']);
            Route::delete('/{school_username}/employee-delete/{id}', [EmployeeController::class, 'employee_delete']);


     });

      Route::middleware('PayrollReadMiddleware:{school_username}')->group(function () {

             Route::get('/{school_username}/employee', [EmployeeController::class, 'employee']);

      });

  });

?>
