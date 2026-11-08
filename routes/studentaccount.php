<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\StudentAccount\FeeController;
use App\Http\Controllers\SchoolPanel\StudentAccount\InvoiceController;
use App\Http\Controllers\SchoolPanel\StudentAccount\PaymentController;
use App\Http\Controllers\SchoolPanel\StudentAccount\WaiverController;

Route::middleware('auth:sanctum')->group(function () {
    Route::middleware('StudentFinanceMiddleware:{school_username}')->group(function () {
        Route::post('/{school_username}/fee-add', [FeeController::class, 'fee_add']);
        Route::post('/{school_username}/fee-transfer', [FeeController::class, 'fee_transfer']);
        Route::post('/{school_username}/fee-update/{id}', [FeeController::class, 'fee_update']);

        Route::post('/{school_username}/auto-invoice-add', [InvoiceController::class, 'invoice_add']);
        Route::post('/{school_username}/invoice-single-add', [InvoiceController::class, 'invoice_single_add']);
        Route::post('/{school_username}/invoice-custom-add', [InvoiceController::class, 'invoice_custom_add']);

        Route::post('/{school_username}/payment-add', [PaymentController::class, 'payment_add']);

        Route::post('/{school_username}/waiver-add', [WaiverController::class, 'waiver_add']);
        Route::post('/{school_username}/waiver-update/{id}', [WaiverController::class, 'waiver_update']);
        Route::post('/{school_username}/waiver-status/{id}', [WaiverController::class, 'waiver_status']);
    });

    Route::middleware('StudentFinanceDeleteMiddleware:{school_username}')->group(function () {
        Route::delete('/{school_username}/fee-delete/{id}', [FeeController::class, 'fee_delete']);
        Route::delete('/{school_username}/invoice-delete/{id}', [InvoiceController::class, 'invoice_delete']);
        Route::delete('/{school_username}/invoice-group-delete/{id}', [InvoiceController::class, 'invoice_group_delete']);
        Route::post('/{school_username}/payment-delete/{id}', [PaymentController::class, 'payment_delete']);
        Route::post('/{school_username}/partial-payment-delete/{id}', [PaymentController::class, 'partial_payment_delete']);
        Route::delete('/{school_username}/waiver-delete/{id}', [WaiverController::class, 'waiver_delete']);
    });

    Route::middleware('StudentReadFinanceMiddleware:{school_username}')->group(function () {
        Route::get('/{school_username}/fee', [FeeController::class, 'fee']);
        Route::get('/{school_username}/invoice', [InvoiceController::class, 'invoice']);

        Route::get('/{school_username}/payment', [PaymentController::class, 'payment']);
        Route::get('/{school_username}/payment-created-by', [PaymentController::class, 'payment_create_by']);
        Route::get('/{school_username}/payment-report', [PaymentController::class, 'payment_report']);
        Route::get('/{school_username}/payment-type-summary', [PaymentController::class, 'payment_type_summary']);

        Route::get('/{school_username}/waiver', [WaiverController::class, 'waiver']);
    });
});
