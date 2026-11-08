<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Settlement\SettlementController;

  Route::middleware('auth:sanctum')->group(function () {

        Route::get('/settlement', [SettlementController::class, 'settlement_list']);
      Route::middleware('SupperManager')->group(function () {
            Route::post('/settlement-add', [SettlementController::class, 'settlement_add']);
            Route::post('/settlement-update/{id}', [SettlementController::class, 'settlement_update']);
            Route::delete('/settlement-delete/{id}', [SettlementController::class, 'settlement_delete']);
     });

  });

?>