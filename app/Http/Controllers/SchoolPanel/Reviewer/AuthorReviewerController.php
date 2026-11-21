<?php

namespace App\Http\Controllers\SchoolPanel\Reviewer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\ReviewerService\ReviewerApply;
use App\Services\ReviewerService\ReviewerShow;
use App\Services\ReviewerService\ReviewerUpdate;
use App\Services\ReviewerService\ReviewerDelete;

// Author side: an author manages their own reviewer application
class AuthorReviewerController extends Controller
{
    protected $ReviewerApply;
    protected $ReviewerShow;
    protected $ReviewerUpdate;
    protected $ReviewerDelete;

    public function __construct(ReviewerApply $ReviewerApply, ReviewerShow $ReviewerShow, ReviewerUpdate $ReviewerUpdate, ReviewerDelete $ReviewerDelete)
    {
        $this->ReviewerApply = $ReviewerApply;
        $this->ReviewerShow = $ReviewerShow;
        $this->ReviewerUpdate = $ReviewerUpdate;
        $this->ReviewerDelete = $ReviewerDelete;
    }

    public function reviewer_apply(Request $request, $school_username)
    {
        return $this->ReviewerApply->handle($request, $school_username);
    }

    public function reviewer(Request $request, $school_username)
    {
        return $this->ReviewerShow->handle($request, $school_username);
    }

    public function reviewer_update(Request $request, $school_username)
    {
        return $this->ReviewerUpdate->handle($request, $school_username);
    }

    public function reviewer_delete(Request $request, $school_username)
    {
        return $this->ReviewerDelete->handle($request, $school_username);
    }
}
