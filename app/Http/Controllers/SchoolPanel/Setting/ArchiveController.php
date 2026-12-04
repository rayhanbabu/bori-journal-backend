<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\ArchiveService\ArchiveAdd;
use App\Services\Setting\ArchiveService\ArchiveList;
use App\Services\Setting\ArchiveService\ArchiveUpdate;
use App\Services\Setting\ArchiveService\ArchiveDelete;

class ArchiveController extends Controller
{
    protected $ArchiveAdd;
    protected $ArchiveList;
    protected $ArchiveUpdate;
    protected $ArchiveDelete;

    public function __construct(ArchiveAdd $ArchiveAdd, ArchiveList $ArchiveList, ArchiveUpdate $ArchiveUpdate, ArchiveDelete $ArchiveDelete)
    {
        $this->ArchiveAdd = $ArchiveAdd;
        $this->ArchiveList = $ArchiveList;
        $this->ArchiveUpdate = $ArchiveUpdate;
        $this->ArchiveDelete = $ArchiveDelete;
    }

    public function archive_add(Request $request, $school_username)
    {
        return $this->ArchiveAdd->handle($request, $school_username);
    }

    public function archive(Request $request, $school_username)
    {
        return $this->ArchiveList->handle($request, $school_username);
    }

    public function archive_update(Request $request, $school_username, $id)
    {
        return $this->ArchiveUpdate->handle($request, $school_username, $id);
    }

    public function archive_delete(Request $request, $school_username, $id)
    {
        return $this->ArchiveDelete->handle($request, $school_username, $id);
    }
}
