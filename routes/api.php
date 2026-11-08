<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolDashboardController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

    require __DIR__.'/auth.php';
    require __DIR__.'/supperadmin.php';
    require __DIR__.'/agent.php';
    require __DIR__.'/manager.php';
    require __DIR__.'/schooladmin.php';
    require __DIR__.'/employee.php';
    require __DIR__.'/website_content.php';
    require __DIR__.'/manager_website_content.php';

   Route::middleware('auth:sanctum')->group(function () {
        Route::get('/{school_username}/school-dashboard', [SchoolDashboardController::class, 'school_dashboard']);
    });