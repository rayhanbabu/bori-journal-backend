<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

  Route::middleware('auth:sanctum')->group(function () {
      Route::middleware('Supperadmin')->group(function () {

          Route::post('/master-password-update', [AuthController::class, 'master_password_update']);

     });

  });

?>