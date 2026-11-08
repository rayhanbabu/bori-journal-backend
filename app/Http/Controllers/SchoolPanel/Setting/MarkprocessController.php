<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\MarkprocessService\MarkprocessAdd;
use App\Services\Setting\MarkprocessService\MarkprocessList;
use App\Services\Setting\MarkprocessService\MarkprocessUpdate;
use App\Services\Setting\MarkprocessService\MarkprocessDelete;

class MarkprocessController extends Controller
{
    protected $MarkprocessAdd;
    protected $MarkprocessList;
    protected $MarkprocessUpdate;
    protected $MarkprocessDelete;

    public function __construct(
        MarkprocessAdd $MarkprocessAdd,
        MarkprocessList $MarkprocessList,
        MarkprocessUpdate $MarkprocessUpdate,
        MarkprocessDelete $MarkprocessDelete
    ) {
        $this->MarkprocessAdd = $MarkprocessAdd;
        $this->MarkprocessList = $MarkprocessList;
        $this->MarkprocessUpdate = $MarkprocessUpdate;
        $this->MarkprocessDelete = $MarkprocessDelete;
    }

    public function markprocess_add(Request $request, $school_username)
    {
        return $this->MarkprocessAdd->handle($request, $school_username);
    }

    public function markprocess(Request $request, $school_username)
    {
        return $this->MarkprocessList->handle($request, $school_username);
    }

    public function markprocess_update(Request $request, $school_username, $id)
    {
        return $this->MarkprocessUpdate->handle($request, $school_username, $id);
    }

    public function markprocess_delete(Request $request, $school_username, $id)
    {
        return $this->MarkprocessDelete->handle($request, $school_username, $id);
    }
}
