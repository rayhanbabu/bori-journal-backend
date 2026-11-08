<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\DeviceService\DeviceAdd;
use App\Services\Attendance\DeviceService\DeviceList;
use App\Services\Attendance\DeviceService\DeviceUpdate;
use App\Services\Attendance\DeviceService\DeviceDelete;

class DeviceController extends Controller
{
    protected $DeviceAdd;
    protected $DeviceList;
    protected $DeviceUpdate;
    protected $DeviceDelete;

    public function __construct(DeviceAdd $DeviceAdd, DeviceList $DeviceList, DeviceUpdate $DeviceUpdate, DeviceDelete $DeviceDelete)
    {
        $this->DeviceAdd = $DeviceAdd;
        $this->DeviceList = $DeviceList;
        $this->DeviceUpdate = $DeviceUpdate;
        $this->DeviceDelete = $DeviceDelete;
    }

    public function device_add(Request $request, $school_username)
    {
        return $this->DeviceAdd->handle($request, $school_username);
    }

    public function device(Request $request, $school_username)
    {
        return $this->DeviceList->handle($request, $school_username);
    }

    public function device_update(Request $request, $school_username, $id)
    {
        return $this->DeviceUpdate->handle($request, $school_username, $id);
    }

    public function device_delete(Request $request, $school_username, $id)
    {
        return $this->DeviceDelete->handle($request, $school_username, $id);
    }
}
