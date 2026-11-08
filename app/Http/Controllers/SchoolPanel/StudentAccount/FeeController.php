<?php

namespace App\Http\Controllers\SchoolPanel\StudentAccount;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\StudentAccount\FeeService\FeeAdd;
use App\Services\StudentAccount\FeeService\FeeList;
use App\Services\StudentAccount\FeeService\FeeUpdate;
use App\Services\StudentAccount\FeeService\FeeDelete;
use App\Services\StudentAccount\FeeService\FeeTransfer;

class FeeController extends Controller
{
    protected $FeeAdd;
    protected $FeeList;
    protected $FeeUpdate;
    protected $FeeDelete;
    protected $FeeTransfer;

    public function __construct(
        FeeAdd $FeeAdd,
        FeeList $FeeList,
        FeeUpdate $FeeUpdate,
        FeeDelete $FeeDelete,
        FeeTransfer $FeeTransfer
    ) {
        $this->FeeAdd = $FeeAdd;
        $this->FeeList = $FeeList;
        $this->FeeUpdate = $FeeUpdate;
        $this->FeeDelete = $FeeDelete;
        $this->FeeTransfer = $FeeTransfer;
    }

    public function fee_add(Request $request, $school_username)
    {
        return $this->FeeAdd->handle($request, $school_username);
    }

    public function fee(Request $request, $school_username)
    {
        return $this->FeeList->handle($request, $school_username);
    }

    public function fee_update(Request $request, $school_username, $id)
    {
        return $this->FeeUpdate->handle($request, $school_username, $id);
    }

    public function fee_delete(Request $request, $school_username, $id)
    {
        return $this->FeeDelete->handle($request, $school_username, $id);
    }

    public function fee_transfer(Request $request, $school_username)
    {
        return $this->FeeTransfer->handle($request, $school_username);
    }
}
