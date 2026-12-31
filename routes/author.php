<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Author\AuthorController;
use App\Http\Controllers\AuthorAuthController;
use App\Http\Controllers\SchoolPanel\Reviewer\AuthorReviewerController;
use App\Http\Controllers\SchoolPanel\Reviewer\ReviewerController;


    // Author authentication (JWT)
    Route::prefix('{school_username}/author')->group(function () {
        Route::post('/login', [AuthorAuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('/refresh', [AuthorAuthController::class, 'refresh'])->middleware('throttle:30,1');

        Route::middleware('AuthorJwtMiddleware')->group(function () {
            Route::get('/profile', [AuthorAuthController::class, 'profile']);
            Route::post('/logout', [AuthorAuthController::class, 'logout']);
            Route::post('/logout-all', [AuthorAuthController::class, 'logout_all']);
        });

        // Reviewer application (author's own record)
        Route::middleware('AuthorJwtMiddleware')->group(function () {
            Route::get('/reviewer', [AuthorReviewerController::class, 'reviewer']);
            Route::post('/reviewer-apply', [AuthorReviewerController::class, 'reviewer_apply']);
            Route::post('/reviewer-update', [AuthorReviewerController::class, 'reviewer_update']);
            Route::delete('/reviewer-delete', [AuthorReviewerController::class, 'reviewer_delete']);
        });

    });


    // Author register (API key)
    Route::middleware('ApiKeyMiddleware')->group(function () {
        Route::post('/{school_username}/author-register', [AuthorController::class, 'author_register']);
    });

    // Author list, update, delete (Supperadmin)
    Route::middleware('auth:sanctum')->group(function () {
          Route::middleware('SettingMiddleware:{school_username}')->group(function(){
             Route::get('/{school_username}/author', [AuthorController::class, 'author']);
             Route::post('/{school_username}/author-update/{id}', [AuthorController::class, 'author_update']);
             Route::delete('/{school_username}/author-delete/{id}', [AuthorController::class, 'author_delete']);

             // Reviewer applications (admin)
             Route::get('/{school_username}/reviewer', [ReviewerController::class, 'reviewer']);
             Route::post('/{school_username}/reviewer-verify/{id}', [ReviewerController::class, 'reviewer_verify']);
             Route::delete('/{school_username}/reviewer-delete/{id}', [ReviewerController::class, 'reviewer_delete']);
        });
    });

?>
