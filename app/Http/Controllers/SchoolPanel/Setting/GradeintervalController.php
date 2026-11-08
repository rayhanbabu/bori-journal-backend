<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\GradeintervalService\GradeintervalAdd;
use App\Services\Setting\GradeintervalService\GradeintervalList;
use App\Services\Setting\GradeintervalService\GradeintervalUpdate;
use App\Services\Setting\GradeintervalService\GradeintervalDelete;

class GradeintervalController extends Controller
{
    protected $GradeintervalAdd;
    protected $GradeintervalList;
    protected $GradeintervalUpdate;
    protected $GradeintervalDelete;

    public function __construct(GradeintervalAdd $GradeintervalAdd, GradeintervalList $GradeintervalList,
     GradeintervalUpdate $GradeintervalUpdate, GradeintervalDelete $GradeintervalDelete)
    {
        $this->GradeintervalAdd = $GradeintervalAdd;
        $this->GradeintervalList = $GradeintervalList;
        $this->GradeintervalUpdate = $GradeintervalUpdate;
        $this->GradeintervalDelete = $GradeintervalDelete;
    }

    public function gradeinterval_add(Request $request, $school_username)
    {
        return $this->GradeintervalAdd->handle($request, $school_username);
    }

    public function gradeinterval(Request $request, $school_username)
    {
        return $this->GradeintervalList->handle($request, $school_username);
    }

    public function gradeinterval_update(Request $request, $school_username, $id)
    {
        return $this->GradeintervalUpdate->handle($request, $school_username, $id);
    }

    public function gradeinterval_delete(Request $request, $school_username, $id)
    {
        return $this->GradeintervalDelete->handle($request, $school_username, $id);
    }
}
