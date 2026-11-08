<?php

namespace App\Http\Controllers\SchoolPanel\Document;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\TestimonialService\TestimonialAdd;
use App\Services\TestimonialService\TestimonialList;
use App\Services\TestimonialService\TestimonialUpdate;
use App\Services\TestimonialService\TestimonialDelete;

class TestimonialController extends Controller
{

    protected $TestimonialAdd;
    protected $TestimonialList;
    protected $TestimonialUpdate;
    protected $TestimonialDelete;

    public function __construct(TestimonialAdd $TestimonialAdd, TestimonialList $TestimonialList, TestimonialUpdate $TestimonialUpdate, TestimonialDelete $TestimonialDelete)
    {
         $this->TestimonialAdd = $TestimonialAdd;
         $this->TestimonialList = $TestimonialList;
         $this->TestimonialUpdate = $TestimonialUpdate;
         $this->TestimonialDelete = $TestimonialDelete;
    }

  
     public function testimonial_add(Request $request,$school_username)
     {
          return $this->TestimonialAdd->handle($request,$school_username);
     }

     public function testimonial(Request $request,$school_username){
           return $this->TestimonialList->handle($request,$school_username);
     }

      public function testimonial_update(Request $request,$school_username, $id)
      {
          return $this->TestimonialUpdate->handle($request,$school_username,$id);
      }
   
 
       public function testimonial_delete(Request $request,$school_username, $id)
       {
           return $this->TestimonialDelete->handle($request ,$school_username , $id);
       }




}
