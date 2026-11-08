<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolDashboardController;
use App\Http\Controllers\PdfController;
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
    require __DIR__.'/setting.php';
    require __DIR__.'/student.php';
    require __DIR__.'/studentaccount.php';
    require __DIR__.'/employee.php';
    require __DIR__.'/admitcard.php';
    require __DIR__.'/student_attendance.php';
    require __DIR__.'/employee_attendance.php';
    require __DIR__.'/mark.php';
    require __DIR__.'/schoolaccount.php';
    require __DIR__.'/website_content.php';
    require __DIR__.'/studentpanel.php';
    require __DIR__.'/settlement.php';
    require __DIR__.'/library.php';
    require __DIR__.'/document.php';
    require __DIR__.'/classroom.php';
    require __DIR__.'/course.php';
    require __DIR__.'/alumni.php';
    require __DIR__.'/sms.php';
    require __DIR__.'/attendance_setting.php';
    require __DIR__.'/manager_website_content.php';


     
    Route::get('/{school_username}/admit-card', [PdfController::class,'AdmitCardAPIService']);

    Route::get('/{school_username}/marksheet', [PdfController::class,'MarksheetAPIService']);

    Route::get('/{school_username}/combined-marksheet', [PdfController::class,'CombinedMarksheetAPIService']);

    Route::get('/{school_username}/combined-marksheet-v2', [PdfController::class,'CombinedMarksheetV2APIService']);

    Route::get('/{school_username}/summary', [PdfController::class,'SummaryAPIService']);

    Route::get('/{school_username}/tabulation', [PdfController::class,'TabulationAPIService']);

   Route::middleware('auth:sanctum')->group(function () {
        Route::get('/{school_username}/school-dashboard', [SchoolDashboardController::class, 'school_dashboard']);
    });