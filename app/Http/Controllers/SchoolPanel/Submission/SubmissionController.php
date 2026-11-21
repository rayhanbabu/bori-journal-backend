<?php

namespace App\Http\Controllers\SchoolPanel\Submission;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\SubmissionService\SubmissionArticleAdd;
use App\Services\SubmissionService\SubmissionArticleUpdate;
use App\Services\SubmissionService\SubmissionList;
use App\Services\SubmissionService\SubmissionFileAdd;
use App\Services\SubmissionService\SubmissionFileDownload;

class SubmissionController extends Controller
{
    protected $SubmissionArticleAdd;
    protected $SubmissionArticleUpdate;
    protected $SubmissionList;
    protected $SubmissionFileAdd;
    protected $SubmissionFileDownload;

    public function __construct(SubmissionArticleAdd $SubmissionArticleAdd, SubmissionArticleUpdate $SubmissionArticleUpdate, SubmissionList $SubmissionList, SubmissionFileAdd $SubmissionFileAdd, SubmissionFileDownload $SubmissionFileDownload)
    {
        $this->SubmissionArticleAdd = $SubmissionArticleAdd;
        $this->SubmissionArticleUpdate = $SubmissionArticleUpdate;
        $this->SubmissionList = $SubmissionList;
        $this->SubmissionFileAdd = $SubmissionFileAdd;
        $this->SubmissionFileDownload = $SubmissionFileDownload;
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
