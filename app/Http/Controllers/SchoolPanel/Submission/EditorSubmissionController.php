<?php

namespace App\Http\Controllers\SchoolPanel\Submission;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\SubmissionService\EditorSubmissionList;
use App\Services\SubmissionService\SubmissionFileDownload;
use App\Services\SubmissionService\EditorReviewerList;
use App\Services\SubmissionService\EditorReviewerAssign;
use App\Services\SubmissionService\EditorReviewerRemove;
use App\Services\SubmissionService\EditorSubmissionStatus;
use App\Services\SubmissionService\EditorSubmissionDetail;
use App\Services\SubmissionService\EditorCommentUpdate;
use App\Services\SubmissionService\EditorFinalSubmit1;
use App\Services\SubmissionService\EditorAuthorResponseUpdate;
use App\Services\SubmissionService\EditorFinalSubmit2;

// Editor side (staff: Supperadmin or the School itself)
class EditorSubmissionController extends Controller
{
    protected $EditorSubmissionList;
    protected $SubmissionFileDownload;
    protected $EditorReviewerList;
    protected $EditorReviewerAssign;
    protected $EditorReviewerRemove;
    protected $EditorSubmissionStatus;
    protected $EditorSubmissionDetail;
    protected $EditorCommentUpdate;
    protected $EditorFinalSubmit1;
    protected $EditorAuthorResponseUpdate;
    protected $EditorFinalSubmit2;

    public function __construct(EditorSubmissionList $EditorSubmissionList, SubmissionFileDownload $SubmissionFileDownload, EditorReviewerList $EditorReviewerList, EditorReviewerAssign $EditorReviewerAssign, EditorSubmissionDetail $EditorSubmissionDetail, EditorCommentUpdate $EditorCommentUpdate, EditorFinalSubmit1 $EditorFinalSubmit1, EditorAuthorResponseUpdate $EditorAuthorResponseUpdate, EditorFinalSubmit2 $EditorFinalSubmit2, EditorReviewerRemove $EditorReviewerRemove, EditorSubmissionStatus $EditorSubmissionStatus)
    {
        $this->EditorFinalSubmit2 = $EditorFinalSubmit2;
        $this->EditorAuthorResponseUpdate = $EditorAuthorResponseUpdate;
        $this->EditorFinalSubmit1 = $EditorFinalSubmit1;
        $this->EditorSubmissionList = $EditorSubmissionList;
        $this->SubmissionFileDownload = $SubmissionFileDownload;
        $this->EditorReviewerList = $EditorReviewerList;
        $this->EditorReviewerAssign = $EditorReviewerAssign;
        $this->EditorReviewerRemove = $EditorReviewerRemove;
        $this->EditorSubmissionStatus = $EditorSubmissionStatus;
        $this->EditorSubmissionDetail = $EditorSubmissionDetail;
        $this->EditorCommentUpdate = $EditorCommentUpdate;
    }

    // Second decision ({id} = submissionreviewer id): Finish, or ForwardNextStep (new assignment, step + 1)
    public function final_submit2(Request $request, $school_username, $id)
    {
        return $this->EditorFinalSubmit2->handle($request, $school_username, $id);
    }

    // Edit the author's response on one review question (before the second decision)
    public function author_response(Request $request, $school_username)
    {
        return $this->EditorAuthorResponseUpdate->handle($request, $school_username);
    }

    // Forward a completed review to the author ({id} = submissionreviewer id)
    public function final_submit1(Request $request, $school_username, $id)
    {
        return $this->EditorFinalSubmit1->handle($request, $school_username, $id);
    }

    // Edit a reviewer's comment on one review question (before forwarding to author)
    public function reviewer_comment(Request $request, $school_username)
    {
        return $this->EditorCommentUpdate->handle($request, $school_username);
    }

    // One submission ({id} = submission id) with reviewers, questions and comments
    public function submission_detail(Request $request, $school_username, $id)
    {
        return $this->EditorSubmissionDetail->handle($request, $school_username, $id);
    }

    // Assign a reviewer to a submission
    public function reviewer_assign(Request $request, $school_username)
    {
        return $this->EditorReviewerAssign->handle($request, $school_username);
    }

    // Final decision ({id} = submission id): Accepted (copied to the archive), Rejected or Primary_Rejected
    public function submission_status(Request $request, $school_username, $id)
    {
        return $this->EditorSubmissionStatus->handle($request, $school_username, $id);
    }

    // Remove a Pending or Canceled reviewer from a submission step
    public function reviewer_remove(Request $request, $school_username)
    {
        return $this->EditorReviewerRemove->handle($request, $school_username);
    }

    // Reviewers available to assign
    public function reviewer_list(Request $request, $school_username)
    {
        return $this->EditorReviewerList->handle($request, $school_username);
    }

    public function submission_list(Request $request, $school_username)
    {
        return $this->EditorSubmissionList->handle($request, $school_username);
    }

    // Any submission file of this school
    public function submission_file_download(Request $request, $school_username, $id)
    {
        return $this->SubmissionFileDownload->forAdmin($request, $school_username, $id);
    }
}
