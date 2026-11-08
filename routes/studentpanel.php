<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StudentPanel\StudentDashboardController;
use App\Http\Controllers\StudentPanel\StudentInvoiceController;
use App\Http\Controllers\PdfController;


    Route::middleware('auth:sanctum')->group(function () {
         Route::middleware('StudentPanelMiddleware:{school_username}')->group(function () {
             Route::get('/{school_username}/student/dashboard', [StudentDashboardController::class, 'student_dashboard']);
             Route::get('/{school_username}/student/invoice', [StudentDashboardController::class, 'student_invoice']);
             Route::get('/{school_username}/student/payment-history', [StudentDashboardController::class, 'student_payment_history']);
             Route::get('/{school_username}/student/attendance', [StudentDashboardController::class, 'student_attendance']);

             Route::get('/{school_username}/student/result-publish-list',[StudentDashboardController::class, 'student_result_publish_list']);
           
             Route::post('/{school_username}/student/marksheet-download',[PdfController::class, 'generateMarksheetPDF_Student']);
             Route::get('/{school_username}/student/class-room',[StudentDashboardController::class, 'student_class_room']);

         });
    });

?>