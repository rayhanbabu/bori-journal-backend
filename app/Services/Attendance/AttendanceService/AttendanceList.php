<?php

namespace App\Services\Attendance\AttendanceService;

use App\Models\Attendance;
use App\Models\Classdate;
use Illuminate\Http\Request;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\AttendanceListResource;

class AttendanceList
{
   
   public function handle(Request $request,$school_username)
     {
       
    // Search
    if ($request->has('student_id') ) {
        $student_id = $request->student_id;
        $query = Attendance::query();
        $query->with('classdate','enroll.student');
        $query->select('attendances.*')->with('enroll.student','enroll.sessionyear','enroll.programyear','enroll.level','enroll.faculty','enroll.department','enroll.section','classdate.subject');
        $query->where('school_username', $school_username);


        $query->whereHas('enroll', function ($q) use ($student_id) {
            $q->where('student_id', $student_id);
        });

          $query->whereHas('enroll', function ($q) use ($request) {
                    $filterFields = [
                        'sessionyear_id',
                        'programyear_id',
                        'level_id',
                        'faculty_id',
                        'department_id',
                        'section_id',
                    ];

                    foreach ($filterFields as $field) {
                        if ($request->filled($field)) {
                            $q->where($field, $request->$field);
                        }
                    }
                });

       if ($request->has('attendance_group')) {
            $query->whereHas('enroll', function ($q) use ($request) {
                $q->where('enroll_group', $request->attendance_group);
           });
       }


      if ($request->has('subject_id')) {    
          $query->whereHas('classdate', function ($q) use ($request) {
              $q->where('subject_id', $request->subject_id);
          });
      }
     
     
    }else{
            $query = Classdate::query()
            ->with([
                'attendances' => function ($q) {
                    $q->join('enrolls', 'attendances.enroll_id', '=', 'enrolls.id')
                    ->where('enrolls.enroll_status', 1)
                    // Natural-style sorting for roll strings:
                    // numeric rolls (e.g. 1, 2, 43) are sorted numerically,
                    // non-numeric rolls (e.g. P-01) are sorted lexicographically.
                    ->orderByRaw("
                        CASE
                            WHEN enrolls.roll REGEXP '^[0-9]+$' THEN 0
                            ELSE 1
                        END asc,
                        CASE
                            WHEN enrolls.roll REGEXP '^[0-9]+$' THEN CAST(enrolls.roll AS UNSIGNED)
                            ELSE NULL
                        END asc,
                        enrolls.roll asc
                    ")
                    ->select('attendances.*'); // keep only attendance fields
                },
                'attendances.enroll.student',
                'sessionyear',
                'programyear',
                'level',
                'faculty',
                'department',
                'section',
                'subject'
            ])
        ->where('classdates.school_username', $school_username);
        if ($request->has('subject_id')) {
              $query->where('subject_id', $request->subject_id);
         }

         if ($request->has('date')) {
              $query->where('date', $request->date);
          }

            if ($request->has('attendance_group')) {
                $query->where('attendance_group', $request->attendance_group);
           }

           if ($request->has('access_group')) {
                $query->where('attendance_group', $request->access_group);
           }


                if ($request->has('sessionyear_id')) {
                      $query->where('sessionyear_id', $request->sessionyear_id);
                }

                if ($request->has('programyear_id')) {
                    $query->where('programyear_id', $request->programyear_id);
                }

                if ($request->has('level_id')) {
                    $query->where('level_id', $request->level_id);
                }

                if ($request->has('faculty_id')) {
                    $query->where('faculty_id', $request->faculty_id);
                }

                if ($request->has('department_id')) {
                    $query->where('department_id', $request->department_id);
                }

                if ($request->has('section_id')) {
                    $query->where('section_id', $request->section_id);
                }

        }

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
      

        $result = $query->paginate($perPage, ['*'], 'page', $page);


       if($request->has('student_id') ) {
             $sortField = $request->get('sortField', 'date');
             $sortDirection = $request->get('sortDirection', 'asc');
             $query->orderBy($sortField, $sortDirection);
             $resource= AttendanceListResource::collection($result);
       }else{
           $resource= AttendanceResource::collection($result);
       }
       

        return response()->json([
                'data' =>$resource, 
                'total' => $result->total(),
                'per_page' => $result->perPage(),
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'from' => $result->firstItem(),
                'to' => $result->lastItem()
            
        ]);
    }
}
