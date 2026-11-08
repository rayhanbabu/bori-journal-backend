<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\ClassRoom\ClassRoomController;


        Route::middleware('auth:sanctum')->group(function () {

           Route::middleware('ClassRoomMiddleware:{school_username}')->group(function () {
           // Page Routes
            Route::get('/{school_username}/classroom', [ClassRoomController::class, 'classroom_list']);
            Route::post('/{school_username}/classroom-add', [ClassRoomController::class, 'classroom_add']);
            Route::post('/{school_username}/classroom-update/{id}', [ClassRoomController::class, 'classroom_update']);
            Route::delete('/{school_username}/classroom-delete/{id}', [ClassRoomController::class, 'classroom_delete']);

           });

  });

?>