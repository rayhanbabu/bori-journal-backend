<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\ArchiveauthorService\ArchiveauthorAdd;
use App\Services\Setting\ArchiveauthorService\ArchiveauthorList;
use App\Services\Setting\ArchiveauthorService\ArchiveauthorUpdate;
use App\Services\Setting\ArchiveauthorService\ArchiveauthorDelete;

class ArchiveauthorController extends Controller
{
    protected $ArchiveauthorAdd;
    protected $ArchiveauthorList;
    protected $ArchiveauthorUpdate;
    protected $ArchiveauthorDelete;

    public function __construct(ArchiveauthorAdd $ArchiveauthorAdd, ArchiveauthorList $ArchiveauthorList, ArchiveauthorUpdate $ArchiveauthorUpdate, ArchiveauthorDelete $ArchiveauthorDelete)
    {
        $this->ArchiveauthorAdd = $ArchiveauthorAdd;
        $this->ArchiveauthorList = $ArchiveauthorList;
        $this->ArchiveauthorUpdate = $ArchiveauthorUpdate;
        $this->ArchiveauthorDelete = $ArchiveauthorDelete;
    }

    public function archiveauthor_add(Request $request, $school_username)
    {
        return $this->ArchiveauthorAdd->handle($request, $school_username);
    }

    public function archiveauthor(Request $request, $school_username)
    {
        return $this->ArchiveauthorList->handle($request, $school_username);
    }

    public function archiveauthor_update(Request $request, $school_username, $id)
    {
        return $this->ArchiveauthorUpdate->handle($request, $school_username, $id);
    }

    public function archiveauthor_delete(Request $request, $school_username, $id)
    {
        return $this->ArchiveauthorDelete->handle($request, $school_username, $id);
    }
}
