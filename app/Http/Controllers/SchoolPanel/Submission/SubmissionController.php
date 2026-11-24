<?php

namespace App\Http\Controllers\SchoolPanel\Submission;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\SubmissionService\SubmissionArticleAdd;
use App\Services\SubmissionService\SubmissionArticleUpdate;
use App\Services\SubmissionService\SubmissionList;
use App\Services\SubmissionService\SubmissionFileAdd;
use App\Services\SubmissionService\SubmissionFileDownload;
use App\Services\SubmissionService\SubmissionTitleUpdate;
use App\Services\SubmissionService\SubmissionAuthorAdd;
use App\Services\SubmissionService\SubmissionSubmit;
use App\Services\SubmissionService\SubmissionDetail;
use App\Services\SubmissionService\SubmissionAuthorResponse;
use App\Services\SubmissionService\SubmissionAuthorFinalSubmit;

class SubmissionController extends Controller
{
    protected $SubmissionAuthorFinalSubmit;
    protected $SubmissionDetail;
    protected $SubmissionAuthorResponse;
    protected $SubmissionArticleAdd;
    protected $SubmissionArticleUpdate;
    protected $SubmissionList;
    protected $SubmissionFileAdd;
    protected $SubmissionFileDownload;
    protected $SubmissionTitleUpdate;
    protected $SubmissionAuthorAdd;
    protected $SubmissionSubmit;

    public function __construct(SubmissionArticleAdd $SubmissionArticleAdd, SubmissionArticleUpdate $SubmissionArticleUpdate, SubmissionList $SubmissionList, SubmissionFileAdd $SubmissionFileAdd, SubmissionFileDownload $SubmissionFileDownload, SubmissionTitleUpdate $SubmissionTitleUpdate, SubmissionAuthorAdd $SubmissionAuthorAdd, SubmissionSubmit $SubmissionSubmit, SubmissionDetail $SubmissionDetail, SubmissionAuthorResponse $SubmissionAuthorResponse, SubmissionAuthorFinalSubmit $SubmissionAuthorFinalSubmit)
    {
        $this->SubmissionAuthorFinalSubmit = $SubmissionAuthorFinalSubmit;
        $this->SubmissionAuthorResponse = $SubmissionAuthorResponse;
        $this->SubmissionDetail = $SubmissionDetail;
        $this->SubmissionSubmit = $SubmissionSubmit;
        $this->SubmissionTitleUpdate = $SubmissionTitleUpdate;
        $this->SubmissionAuthorAdd = $SubmissionAuthorAdd;
        $this->SubmissionArticleAdd = $SubmissionArticleAdd;
        $this->SubmissionArticleUpdate = $SubmissionArticleUpdate;
        $this->SubmissionList = $SubmissionList;
        $this->SubmissionFileAdd = $SubmissionFileAdd;
        $this->SubmissionFileDownload = $SubmissionFileDownload;
    }

    // Author: one own submission ({id} = submission id) with forwarded reviews
    public function submission_detail(Request $request, $school_username, $id)
    {
        return $this->SubmissionDetail->handle($request, $school_username, $id);
    }

    // Author: final submit of responses to one review ({id} = submissionreviewer id)
    public function final_submit(Request $request, $school_username, $id)
    {
        return $this->SubmissionAuthorFinalSubmit->handle($request, $school_username, $id);
    }

    // Author: response to one forwarded reviewer comment
    public function author_response(Request $request, $school_username)
    {
        return $this->SubmissionAuthorResponse->handle($request, $school_username);
    }

    // Author: title, abstract and keywords of their own draft submission
    public function submission_title(Request $request, $school_username, $id)
    {
        return $this->SubmissionTitleUpdate->handle($request, $school_username, $id);
    }

    // Author: add (or update by email) a co-author of their own draft submission
    public function submission_author(Request $request, $school_username, $id)
    {
        return $this->SubmissionAuthorAdd->handle($request, $school_username, $id);
    }

    // Author: final submit (Draft -> Submitted) after the completeness checks
    public function submission_status(Request $request, $school_username, $id)
    {
        return $this->SubmissionSubmit->handle($request, $school_username, $id);
    }

    // Author: download a file of their own submission
    public function submission_file_download(Request $request, $school_username, $id)
    {
        return $this->SubmissionFileDownload->forAuthor($request, $school_username, $id);
    }

    // Supperadmin: download any submission file of the school
    public function admin_submission_file_download(Request $request, $school_username, $id)
    {
        return $this->SubmissionFileDownload->forAdmin($request, $school_username, $id);
    }

    public function submission_file_add(Request $request, $school_username, $id)
    {
        return $this->SubmissionFileAdd->handle($request, $school_username, $id);
    }
    public function submission_list(Request $request, $school_username)
    {
        return $this->SubmissionList->handle($request, $school_username);
    }

    public function submission_article_add(Request $request, $school_username)
    {
        return $this->SubmissionArticleAdd->handle($request, $school_username);
    }

    public function submission_article_update(Request $request, $school_username, $id)
    {
        return $this->SubmissionArticleUpdate->handle($request, $school_username, $id);
    }
}
