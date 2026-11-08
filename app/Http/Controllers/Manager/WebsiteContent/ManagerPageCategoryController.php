<?php

namespace App\Http\Controllers\Manager\WebsiteContent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\WebsiteContent\PageCategoryService\PageCategoryAdd;
use App\Services\WebsiteContent\PageCategoryService\PageCategoryList;
use App\Services\WebsiteContent\PageCategoryService\PageCategoryUpdate;
use App\Services\WebsiteContent\PageCategoryService\PageCategoryDelete;

class ManagerPageCategoryController extends Controller
{
    protected $school_username = 'rayhanbabu';

    protected $PageCategoryAdd;
    protected $PageCategoryList;
    protected $PageCategoryUpdate;
    protected $PageCategoryDelete;

    public function __construct(
        PageCategoryAdd $PageCategoryAdd,
        PageCategoryList $PageCategoryList,
        PageCategoryUpdate $PageCategoryUpdate,
        PageCategoryDelete $PageCategoryDelete
    ) {
        $this->PageCategoryAdd = $PageCategoryAdd;
        $this->PageCategoryList = $PageCategoryList;
        $this->PageCategoryUpdate = $PageCategoryUpdate;
        $this->PageCategoryDelete = $PageCategoryDelete;
    }

    public function pageCategory_add(Request $request)
    {
        return $this->PageCategoryAdd->handle($request, $this->school_username);
    }

    public function pageCategory(Request $request)
    {
        return $this->PageCategoryList->handle($request, $this->school_username);
    }

    public function pageCategory_update(Request $request, $id)
    {
        return $this->PageCategoryUpdate->handle($request, $this->school_username, $id);
    }

    public function pageCategory_delete(Request $request, $id)
    {
        return $this->PageCategoryDelete->handle($request, $this->school_username, $id);
    }
}
