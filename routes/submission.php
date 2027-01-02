<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Submission\SubmissionController;
use App\Http\Controllers\SchoolPanel\Submission\EditorSubmissionController;
use App\Http\Controllers\SchoolPanel\Submission\ReviewerSubmissionController;


    // Author article submission (JWT)
    Route::prefix('{school_username}/author')->group(function () {
        Route::middleware('AuthorJwtMiddleware')->group(function () {

            Route::get('/submission-list', [SubmissionController::class, 'submission_list']);

            // One own submission ({id} = submission id) with forwarded reviews
            Route::get('/submission-detail/{id}', [SubmissionController::class, 'submission_detail'])->whereNumber('id');

            // Response to one forwarded reviewer comment
            Route::post('/author-response', [SubmissionController::class, 'author_response']);

            // Final submit of responses to one review ({id} = submissionreviewer id)
            Route::post('/final-submit/{id}', [SubmissionController::class, 'final_submit'])->whereNumber('id');

            Route::post('/submission-article-add', [SubmissionController::class, 'submission_article_add']);
            Route::post('/submission-article-add/{id}', [SubmissionController::class, 'submission_article_update'])->whereNumber('id');

            // Title, abstract and keywords of submission {id}
            Route::post('/submission-title/{id}', [SubmissionController::class, 'submission_title'])->whereNumber('id');

            // Add a co-author to submission {id}
            Route::post('/submission-author/{id}', [SubmissionController::class, 'submission_author'])->whereNumber('id');

            // Final submit of submission {id}: submission_status=Submitted
            Route::post('/submission-status/{id}', [SubmissionController::class, 'submission_status'])->whereNumber('id');

            // Upload a file to submission {id}
            Route::post('/submission-file/{id}', [SubmissionController::class, 'submission_file_add'])->whereNumber('id');

            // Download a file of your own submission, or an anonymous file of a
            // submission assigned to you as reviewer ({id} = submission file id)
            Route::get('/submission-file-download/{id}', [SubmissionController::class, 'submission_file_download'])->whereNumber('id');

        });
    });

    // Reviewer (author JWT + verified reviewer of this school)
    Route::prefix('{school_username}/reviewer')->group(function () {
        Route::middleware(['AuthorJwtMiddleware', 'ReviewerMiddleware'])->group(function () {

            Route::get('/submission-list', [ReviewerSubmissionController::class, 'submission_list']);

            // One assignment ({id} = submissionreviewer id) with its question list
            Route::get('/submission-detail/{id}', [ReviewerSubmissionController::class, 'submission_detail'])->whereNumber('id');

            // Start review of an assignment: inserts its review_step questions
            Route::post('/review_start', [ReviewerSubmissionController::class, 'review_start']);

            // Comment (and optional rating) on one review question
            Route::post('/reviewer-comment', [ReviewerSubmissionController::class, 'reviewer_comment']);

            // Final submit ({id} = submissionreviewer id): all questions must have a comment
            Route::post('/final-submit/{id}', [ReviewerSubmissionController::class, 'final_submit'])->whereNumber('id');

        });
    });

    // Editor (staff, Sanctum): Supperadmin, or the School for its own school
    Route::prefix('{school_username}/editor')->group(function () {
        Route::middleware(['auth:sanctum', 'EditorMiddleware'])->group(function () {

            Route::get('/submission-list', [EditorSubmissionController::class, 'submission_list']);

            // One submission ({id} = submission id) with reviewers, questions and comments
            Route::get('/submission-detail/{id}', [EditorSubmissionController::class, 'submission_detail'])->whereNumber('id');

            // Edit a reviewer's comment on one review question (before forwarding to author)
            Route::post('/reviewer-comment', [EditorSubmissionController::class, 'reviewer_comment']);

            // Forward a completed review to the author ({id} = submissionreviewer id)
            Route::post('/final-submit1/{id}', [EditorSubmissionController::class, 'final_submit1'])->whereNumber('id');

            // Edit the author's response on one review question (before the second decision)
            Route::post('/author-response', [EditorSubmissionController::class, 'author_response']);

            // Second decision ({id} = submissionreviewer id): Finish, or ForwardNextStep (new assignment, step + 1)
            Route::post('/final-submit2/{id}', [EditorSubmissionController::class, 'final_submit2'])->whereNumber('id');
            Route::get('/reviewer-list', [EditorSubmissionController::class, 'reviewer_list']);
            Route::post('/reviewer-assign', [EditorSubmissionController::class, 'reviewer_assign']);

            // Remove a reviewer (only while review_status is Pending or Canceled)
            Route::post('/reviewer-remove', [EditorSubmissionController::class, 'reviewer_remove']);

            // Download any submission file of this school ({id} = submission file id)
            Route::get('/submission-file-download/{id}', [EditorSubmissionController::class, 'submission_file_download'])->whereNumber('id');

            // Final decision on submission {id}: Accepted (also copied to the archive with its authors), Rejected or Primary_Rejected
            Route::post('/submission-status/{id}', [EditorSubmissionController::class, 'submission_status'])->whereNumber('id');

        });
    });

    // Admin (Supperadmin) access to submission files
    Route::middleware('auth:sanctum')->group(function () {
        Route::middleware('Supperadmin')->group(function () {
            Route::get('/{school_username}/submission-file-download/{id}', [SubmissionController::class, 'admin_submission_file_download'])->whereNumber('id');
        });
    });

?>
