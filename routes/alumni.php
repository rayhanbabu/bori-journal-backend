<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Alumni\AlumniController;

      Route::post('/{school_username}/alumni-register', [AlumniController::class, 'alumni_register']);

      Route::middleware('auth:sanctum')->group(function () {
   
         // Route::middleware('AlumniMiddleware:{school_username}')->group(function () {

               // alumni
           Route::get('/{school_username}/alumni', [AlumniController::class, 'alumni']);
           Route::post('/{school_username}/alumni-add', [AlumniController::class, 'alumni_add']);
           Route::post('/{school_username}/alumni-update/{id}', [AlumniController::class, 'alumni_update']);
           Route::delete('/{school_username}/alumni-delete/{id}', [AlumniController::class, 'alumni_delete']); 
           Route::post('/{school_username}/alumni-status', [AlumniController::class, 'alumni_status']);
                  
         // });
          
      });

?>