<?php

namespace App\Services\ClassRoomService;

use App\Models\Classroom;
use Illuminate\Http\Request;


class ClassRoomList
{

    public function handle(Request $request,$school_username) {
        $query = Classroom::query();
        $query->with(['subject:id,subject_name,subject_code',
              'sessionyear:id,sessionyear_name',
             'programyear:id,programyear_name',
             'level:id,level_name,level_category',
             'faculty:id,faculty_name',
             'department:id,department_name',
             'section:id,section_name',
             'creator:id,name',
             'updater:id,name']);
        $query->where('school_username', $school_username);

    $filters = [
        'viewById' => 'id',
        'sessionyear_id',
        'programyear_id',
        'level_id',
        'faculty_id',
        'department_id',
        'section_id',
        'subject_id',
        'category_type',
        'content_type',
        'classroom_group',
    ];

      foreach ($filters as $requestKey => $dbColumn) {
         if (is_int($requestKey)) $requestKey = $dbColumn;
         if ($request->filled($requestKey)) {
             $query->where($dbColumn, $request->$requestKey);
          }
       }
   
      if($request->has('search')) {
          $search = $request->search;
          $query->where(function ($q) use ($search) {
               $q->where('title', 'like', "%$search%")
                  ->orWhere('description', 'like', "%$search%");
              });
         }

       if($request->has('status')) {
           $query->where('status', $request->status);
         }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
       
        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
             'data' => $result->items(),
             'total' => $result->total(),
             'per_page' => $result->perPage(),
             'current_page' => $result->currentPage(),
             'last_page' => $result->lastPage(),
        ]);
    }
}
