<?php

namespace App\Http\Controllers\SchoolPanel\Submission;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\SubmissionService\ReviewerSubmissionList;
use App\Services\SubmissionService\ReviewerReviewStart;
use App\Services\SubmissionService\ReviewerSubmissionDetail;
use App\Services\SubmissionService\ReviewerCommentUpdate;
use App\Services\SubmissionService\ReviewerFinalSubmit;

// Reviewer side (author JWT login + reviewer access)
class ReviewerSubmissionController extends Controller
{
    protected $ReviewerSubmissionList;
    protected $ReviewerReviewStart;
    protected $ReviewerSubmissionDetail;
    protected $ReviewerCommentUpdate;
    protected $ReviewerFinalSubmit;

    public function __construct(
        ReviewerSubmissionList $ReviewerSubmissionList,
        ReviewerReviewStart $ReviewerReviewStart,
        ReviewerSubmissionDetail $ReviewerSubmissionDetail,
        ReviewerCommentUpdate $ReviewerCommentUpdate,
        ReviewerFinalSubmit $ReviewerFinalSubmit
    ) {
        $this->ReviewerSubmissionList = $ReviewerSubmissionList;
        $this->ReviewerReviewStart = $ReviewerReviewStart;
        $this->ReviewerSubmissionDetail = $ReviewerSubmissionDetail;
        $this->ReviewerCommentUpdate = $ReviewerCommentUpdate;
        $this->ReviewerFinalSubmit = $ReviewerFinalSubmit;
    }

    // Final submit of an assignment ({id} = submissionreviewer id): all questions must have a comment
    public function final_submit(Request $request, $school_username, $id)
    {
        return $this->ReviewerFinalSubmit->handle($request, $school_username, $id);
    }

    // Comment (and optional rating) on one review question
    public function reviewer_comment(Request $request, $school_username)
    {
        return $this->ReviewerCommentUpdate->handle($request, $school_username);
    }

    // One assignment ({id} = submissionreviewer id) with submission and question list
    public function submission_detail(Request $request, $school_username, $id)
    {
        return $this->ReviewerSubmissionDetail->handle($request, $school_username, $id);
    }

    // Submissions assigned to me
    public function submission_list(Request $request, $school_username)
    {
        return $this->ReviewerSubmissionList->handle($request, $school_username);
    }

    // Start a review: copy the review step's questions into submissionquestions
    public function review_start(Request $request, $school_username)
    {
        return $this->ReviewerReviewStart->handle($request, $school_username);
    }
}
