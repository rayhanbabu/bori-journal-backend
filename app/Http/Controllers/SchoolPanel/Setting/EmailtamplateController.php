<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\EmailtamplateService\EmailtamplateAdd;
use App\Services\Setting\EmailtamplateService\EmailtamplateList;
use App\Services\Setting\EmailtamplateService\EmailtamplateUpdate;
use App\Services\Setting\EmailtamplateService\EmailtamplateDelete;

class EmailtamplateController extends Controller
{
    protected $EmailtamplateAdd;
    protected $EmailtamplateList;
    protected $EmailtamplateUpdate;
    protected $EmailtamplateDelete;

    public function __construct(EmailtamplateAdd $EmailtamplateAdd, EmailtamplateList $EmailtamplateList, EmailtamplateUpdate $EmailtamplateUpdate, EmailtamplateDelete $EmailtamplateDelete)
    {
        $this->EmailtamplateAdd = $EmailtamplateAdd;
        $this->EmailtamplateList = $EmailtamplateList;
        $this->EmailtamplateUpdate = $EmailtamplateUpdate;
        $this->EmailtamplateDelete = $EmailtamplateDelete;
    }

    public function emailtamplate_add(Request $request, $school_username)
    {
        return $this->EmailtamplateAdd->handle($request, $school_username);
    }

    public function emailtamplate(Request $request, $school_username)
    {
        return $this->EmailtamplateList->handle($request, $school_username);
    }

    public function emailtamplate_update(Request $request, $school_username, $id)
    {
        return $this->EmailtamplateUpdate->handle($request, $school_username, $id);
    }

    public function emailtamplate_delete(Request $request, $school_username, $id)
    {
        return $this->EmailtamplateDelete->handle($request, $school_username, $id);
    }
}
