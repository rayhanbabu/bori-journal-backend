<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Attendance\WeekendController;
use App\Http\Controllers\SchoolPanel\Attendance\HolidayController;
use App\Http\Controllers\SchoolPanel\Attendance\ShiftController;
use App\Http\Controllers\SchoolPanel\Attendance\DeviceController;
use App\Http\Controllers\SchoolPanel\Attendance\WorkplaceController;
use App\Http\Controllers\SchoolPanel\Attendance\UnitController;
use App\Http\Controllers\SchoolPanel\Attendance\SubunitController;
use App\Http\Controllers\SchoolPanel\Attendance\LeavepolicyController;
use App\Http\Controllers\SchoolPanel\Attendance\LeavecategoryController;
use App\Http\Controllers\SchoolPanel\Attendance\LeaveconfigerController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/{school_username}/weekend', [WeekendController::class, 'weekend']);
    Route::get('/{school_username}/holiday', [HolidayController::class, 'holiday']);
    Route::get('/{school_username}/shift', [ShiftController::class, 'shift']);
    Route::get('/{school_username}/device', [DeviceController::class, 'device']);
    Route::get('/{school_username}/workplace', [WorkplaceController::class, 'workplace']);
    Route::get('/{school_username}/unit', [UnitController::class, 'unit']);
    Route::get('/{school_username}/subunit', [SubunitController::class, 'subunit']);
    Route::get('/{school_username}/leavepolicy', [LeavepolicyController::class, 'leavepolicy']);
    Route::get('/{school_username}/leavecategory', [LeavecategoryController::class, 'leavecategory']);
    Route::get('/{school_username}/leaveconfiger', [LeaveconfigerController::class, 'leaveconfiger']);

    Route::middleware('SettingMiddleware:{school_username}')->group(function () {
        // weekend
        Route::post('/{school_username}/weekend-add', [WeekendController::class, 'weekend_add']);
        Route::post('/{school_username}/weekend-update/{id}', [WeekendController::class, 'weekend_update']);
        Route::delete('/{school_username}/weekend-delete/{id}', [WeekendController::class, 'weekend_delete']);

        // holiday
        Route::post('/{school_username}/holiday-add', [HolidayController::class, 'holiday_add']);
        Route::post('/{school_username}/holiday-update/{id}', [HolidayController::class, 'holiday_update']);
        Route::delete('/{school_username}/holiday-delete/{id}', [HolidayController::class, 'holiday_delete']);

        // shift
        Route::post('/{school_username}/shift-add', [ShiftController::class, 'shift_add']);
        Route::post('/{school_username}/shift-update/{id}', [ShiftController::class, 'shift_update']);
        Route::delete('/{school_username}/shift-delete/{id}', [ShiftController::class, 'shift_delete']);

      
        // workplace
        Route::post('/{school_username}/workplace-add', [WorkplaceController::class, 'workplace_add']);
        Route::post('/{school_username}/workplace-update/{id}', [WorkplaceController::class, 'workplace_update']);
        Route::delete('/{school_username}/workplace-delete/{id}', [WorkplaceController::class, 'workplace_delete']);

        // unit
        Route::post('/{school_username}/unit-add', [UnitController::class, 'unit_add']);
        Route::post('/{school_username}/unit-update/{id}', [UnitController::class, 'unit_update']);
        Route::delete('/{school_username}/unit-delete/{id}', [UnitController::class, 'unit_delete']);

        // subunit
        Route::post('/{school_username}/subunit-add', [SubunitController::class, 'subunit_add']);
        Route::post('/{school_username}/subunit-update/{id}', [SubunitController::class, 'subunit_update']);
        Route::delete('/{school_username}/subunit-delete/{id}', [SubunitController::class, 'subunit_delete']);

        // leavepolicy
        Route::post('/{school_username}/leavepolicy-add', [LeavepolicyController::class, 'leavepolicy_add']);
        Route::post('/{school_username}/leavepolicy-update/{id}', [LeavepolicyController::class, 'leavepolicy_update']);
        Route::delete('/{school_username}/leavepolicy-delete/{id}', [LeavepolicyController::class, 'leavepolicy_delete']);

        // leavecategory
        Route::post('/{school_username}/leavecategory-add', [LeavecategoryController::class, 'leavecategory_add']);
        Route::post('/{school_username}/leavecategory-update/{id}', [LeavecategoryController::class, 'leavecategory_update']);
        Route::delete('/{school_username}/leavecategory-delete/{id}', [LeavecategoryController::class, 'leavecategory_delete']);

        // leaveconfiger
        Route::post('/{school_username}/leaveconfiger-add', [LeaveconfigerController::class, 'leaveconfiger_add']);
        Route::post('/{school_username}/leaveconfiger-update/{id}', [LeaveconfigerController::class, 'leaveconfiger_update']);
        Route::delete('/{school_username}/leaveconfiger-delete/{id}', [LeaveconfigerController::class, 'leaveconfiger_delete']);

      
        });


        Route::middleware('SupperManager')->group(function () {

          // device
          Route::post('/{school_username}/device-add', [DeviceController::class, 'device_add']);
          Route::post('/{school_username}/device-update/{id}', [DeviceController::class, 'device_update']);
          Route::delete('/{school_username}/device-delete/{id}', [DeviceController::class, 'device_delete']);
  


        });
});
