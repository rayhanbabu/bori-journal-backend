<?php
namespace App\Services\Course\CoursecategoryService;

use App\Models\Coursecategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class CoursecategoryUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth =user();
            $model = Coursecategory::findOrFail($id);
            $validator = validator($request->all(), [
                'coursecategory_name' => [
                    'required',
                    Rule::unique('coursecategories', 'coursecategory_name')
                        ->ignore($id)
                        ->where(function ($query) use ($school_username, $request) {
                            return $query->where('school_username', $school_username);
                        }),
                ],
               
            ]);
            

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }
          

          $model->coursecategory_name = $request->coursecategory_name;
          $model->coursecategory_status = $request->status;
          $model->updated_by = $user_auth->id; 
          
          $model->save();

          DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update coursecategory',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

   

}
