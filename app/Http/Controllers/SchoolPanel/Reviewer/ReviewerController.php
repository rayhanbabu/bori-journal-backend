<?php

namespace App\Http\Controllers\SchoolPanel\Reviewer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\ReviewerService\ReviewerList;
use App\Services\ReviewerService\ReviewerVerify;
use App\Services\ReviewerService\ReviewerAdminDelete;

// Admin side: Supperadmin lists, verifies and deletes reviewer applications
class ReviewerController extends Controller
{
    protected $ReviewerList;
    protected $ReviewerVerify;
    protected $ReviewerAdminDelete;

    public function __construct(ReviewerList $ReviewerList, ReviewerVerify $ReviewerVerify, ReviewerAdminDelete $ReviewerAdminDelete)
    {
        $this->ReviewerList = $ReviewerList;
        $this->ReviewerVerify = $ReviewerVerify;
        $this->ReviewerAdminDelete = $ReviewerAdminDelete;
    }

    public function reviewer(Request $request, $school_username)
    {
        return $this->ReviewerList->handle($request, $school_username);
    }

    public function reviewer_verify(Request $request, $school_username, $id)
    {
        return $this->ReviewerVerify->handle($request, $school_username, $id);
    }

    public function reviewer_delete(Request $request, $school_username, $id)
    {
        return $this->ReviewerAdminDelete->handle($request, $school_username, $id);
    }
}
