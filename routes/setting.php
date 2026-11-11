<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Setting\DesignationController;
use App\Http\Controllers\SchoolPanel\Setting\EmployeePermissionController;
use App\Http\Controllers\SchoolPanel\Setting\ContactusController;



         Route::post('/{school_username}/contactus-add', [ContactusController::class, 'contactus_add']);
      Route::middleware('auth:sanctum')->group(function () {
             Route::get('/{school_username}/designation', [DesignationController::class, 'designation']);
             Route::get('/{school_username}/permission_role', [EmployeePermissionController::class, 'permission_role']);
             Route::get('/{school_username}/permission', [EmployeePermissionController::class, 'permission']);

            Route::middleware('SettingMiddleware:{school_username}')->group(function(){

               // designation
               Route::post('/{school_username}/designation-add', [DesignationController::class, 'designation_add']);
               Route::post('/{school_username}/designation-update/{id}', [DesignationController::class, 'designation_update']);
               Route::delete('/{school_username}/designation-delete/{id}', [DesignationController::class, 'designation_delete']);

           });

          Route::middleware('ContactUsMiddleware:{school_username}')->group(function(){
              // Contactus
             Route::get('/{school_username}/contactus', [ContactusController::class, 'contactus']);
             Route::post('/{school_username}/contactus-update/{id}', [ContactusController::class, 'contactus_update']);
             Route::delete('/{school_username}/contactus-delete/{id}', [ContactusController::class, 'contactus_delete']);

             });


             //Employee  Permission
             Route::middleware('PermissionMiddleware:{school_username}')->group(function(){
                Route::post('/{school_username}/permission-add', [EmployeePermissionController::class, 'permission_add']);
                Route::post('/{school_username}/permission-update/{id}', [EmployeePermissionController::class, 'permission_update']);
                Route::delete('/{school_username}/permission-delete/{id}', [EmployeePermissionController::class, 'permission_delete']);
            });

     });

?>
