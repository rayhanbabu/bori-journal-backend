<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SocialAuthController;


  
   Route::post('/login', [AuthController::class, 'login']);
   Route::post('/login-v1', [AuthController::class, 'login_v1']);
   Route::post('/{school_username}/login-v2', [AuthController::class, 'login_v2']); 
   Route::post('/master-login', [AuthController::class, 'master_login']);
   Route::post('/forget-password', [AuthController::class, 'forget_password']);
   Route::post('/reset-password/{forget_reset_code}', [AuthController::class, 'reset_password']);

   Route::post('/verify-session', [SocialAuthController::class, 'verify_session']);



 Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::get('/employee/permission-access', [AuthController::class, 'permission_access']);
        Route::get('/{school_user}/school-profile', [AuthController::class, 'school_profile']);
        Route::middleware('SettingMiddleware:{school_username}')->group(function () {
            Route::post('/{school_username}/school-counter-update', [AuthController::class, 'school_counter_update']);
        });
        Route::post('/password-change', [AuthController::class, 'password_change']);


    
 });


?>