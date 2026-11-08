<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\AgentService\SchoolassignService\SchoolassignAdd;
use App\Services\AgentService\SchoolassignService\SchoolassignList;
use App\Services\AgentService\SchoolassignService\SchoolassignUpdate;
use App\Services\AgentService\SchoolassignService\SchoolassignDelete;

class SchoolassignController extends Controller
{
    protected $SchoolassignAdd;
    protected $SchoolassignList;
    protected $SchoolassignUpdate;
    protected $SchoolassignDelete;

    public function __construct(
        SchoolassignAdd $SchoolassignAdd,
        SchoolassignList $SchoolassignList,
        SchoolassignUpdate $SchoolassignUpdate,
        SchoolassignDelete $SchoolassignDelete
    ) {
        $this->SchoolassignAdd = $SchoolassignAdd;
        $this->SchoolassignList = $SchoolassignList;
        $this->SchoolassignUpdate = $SchoolassignUpdate;
        $this->SchoolassignDelete = $SchoolassignDelete;
    }

    public function schoolassign_add(Request $request)
    {
        return $this->SchoolassignAdd->handle($request);
    }

    public function schoolassign(Request $request)
    {
        return $this->SchoolassignList->handle($request);
    }

    public function schoolassign_update(Request $request, $id)
    {
        return $this->SchoolassignUpdate->handle($request, $id);
    }

    public function schoolassign_delete(Request $request, $id)
    {
        return $this->SchoolassignDelete->handle($request, $id);
    }
}
