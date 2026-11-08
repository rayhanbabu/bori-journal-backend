<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\SmsController_v1;
use App\Http\Controllers\SmsBuyController;

Route::middleware('auth:sanctum')->group(function () {

    Route::middleware('SmsManagerMiddleware')->group(function () {

       Route::post('sms-buy-add', [SmsBuyController::class, 'sms_buy_add']);
       Route::get('sms-buy-list', [SmsBuyController::class, 'sms_buy_list']);
       Route::post('sms-buy-update/{id}', [SmsBuyController::class, 'sms_buy_update']);
       Route::delete('sms-buy-delete/{id}', [SmsBuyController::class, 'sms_buy_delete']);
       Route::post('sms-buy-status/{id}', [SmsBuyController::class, 'sms_buy_status']);

    });


    Route::middleware('SmsMiddleware:{school_username}')->group(function () {
        Route::get('/sms-log', [SmsController::class, 'sms_log']);
        Route::post('{school_username}/sms-add', [SmsController::class, 'sms_add']);

        Route::post('{school_username}/sms-add-v1', [SmsController_v1::class, 'sms_add_v1']);
        Route::get('/{school_username}/sms-group-list', [SmsController_v1::class, 'sms_group_list']);
        Route::get('/{school_username}/sms-list', [SmsController_v1::class, 'sms_list']);
        Route::get('/{school_username}/sms-group-detail/{smsgroup_id}', [SmsController_v1::class, 'sms_group_detail']);


        Route::post('{school_username}/school-admin-sms-buy-add', [SmsBuyController::class, 'school_admin_sms_buy_add']);

        Route::get('{school_username}/school-admin-sms-buy-list', [SmsBuyController::class, 'school_admin_sms_buy_list']);
        Route::get('{school_username}/available-sms', [SmsBuyController::class, 'available_sms']);
      
    });
});
