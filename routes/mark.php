<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Mark\MarkController;

    Route::middleware('auth:sanctum')->group(function () {
       Route::middleware('MarkUpdateMiddleware:{school_username}')->group(function () {
          //  Route::post('/{school_username}/mark-update', [MarkController::class, 'mark_update']);
        });

       Route::middleware('MarkInfromationMiddleware:{school_username}')->group(function () {
            Route::post('/{school_username}/mark-final-submit', [MarkController::class, 'mark_final_submit']);
            Route::post('/{school_username}/result-publish', [MarkController::class, 'result_publish']);
            Route::post('/{school_username}/merit-position', [MarkController::class, 'merit_position']);
            Route::post('/{school_username}/mark-update-class', [MarkController::class, 'mark_update_class']);
            Route::post('/{school_username}/mark-update-total-class', [MarkController::class, 'mark_update_total_class']);
            Route::post('/{school_username}/mark-teacher-submit', [MarkController::class, 'mark_teacher_submit']);
            Route::post('/{school_username}/mark-update', [MarkController::class, 'mark_update']);
            Route::post('/{school_username}/combined-mark-submit', [MarkController::class, 'combined_mark_submit']);
        });

         Route::middleware('MarkInfromationReadMiddleware:{school_username}')->group(function () {
             Route::get('/{school_username}/mark', [MarkController::class, 'mark']);
             Route::get('/{school_username}/mark-class', [MarkController::class, 'mark_class']);   
             Route::get('/{school_username}/combined-mark', [MarkController::class, 'combined_mark']);
         
             });
    });

?>