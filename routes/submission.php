<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Submission\SubmissionController;


    // Author article submission (JWT)
    Route::prefix('{school_username}/author')->group(function () {
        Route::middleware('AuthorJwtMiddleware')->group(function () {

            Route::get('/submission-list', [SubmissionController::class, 'submission_list']);
            Route::post('/submission-article-add', [SubmissionController::class, 'submission_article_add']);
            Route::post('/submission-article-add/{id}', [SubmissionController::class, 'submission_article_update'])->whereNumber('id');

            // Upload a file to submission {id}
            Route::post('/submission-file/{id}', [SubmissionController::class, 'submission_file_add'])->whereNumber('id');

            // Download a file of your own submission ({id} = submission file id)
            Route::get('/submission-file-download/{id}', [SubmissionController::class, 'submission_file_download'])->whereNumber('id');

        });
    });

    // Admin (Supperadmin) access to submission files
    Route::middleware('auth:sanctum')->group(function () {
        Route::middleware('Supperadmin')->group(function () {
            Route::get('/{school_username}/submission-file-download/{id}', [SubmissionController::class, 'admin_submission_file_download'])->whereNumber('id');
        });
    });

?>
