<?php

namespace App\Services\MarkService;

use App\Models\Mark;
use App\Models\User;
use App\Models\Classdate;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarkList
{
   
   public function handle(Request $request,$school_username)
     {

         $school=School::with('user:id,profile_picture')->where('school_username', $school_username)->select('id','user_id','school_username','english_name','short_address')->first();

          if($request->has('GroupBySubject') && $request->GroupBySubject==1) {
                  $query = Mark::query();
                  $query->join('enrolls', 'marks.enroll_id', '=', 'enrolls.id')
                     ->join('subjects', 'marks.subject_id', '=', 'subjects.id') // Added join for subjects
                     ->where('marks.school_username', $school_username)
                     ->where('marks.exam_id', $request->exam_id)
                     ->where('enrolls.sessionyear_id', $request->sessionyear_id)
                     ->where('enrolls.programyear_id', $request->programyear_id)
                     ->where('enrolls.level_id', $request->level_id)
                     ->where('enrolls.faculty_id', $request->faculty_id)
                     ->where('enrolls.department_id', $request->department_id)
                     ->where('enrolls.section_id', $request->section_id);
                 $query->with('subject','exam:id,exam_name');
                 $query->where('enrolls.enroll_status',1);

               if($request->filled('permission_role') && $request->permission_role == 'MarkInfromationBySubject') {
                   if ($request->filled('subject_id')) {
                       $query->where('marks.subject_id', $request->subject_id);
                   }
                }
  
                $query->select(
                    'marks.subject_id',
                    DB::raw('COUNT(marks.id) as total_students'),
                    DB::raw('SUM(CASE WHEN marks.gpa > 0 THEN 1 ELSE 0 END) as total_pass'),
                    DB::raw('SUM(marks.attendance_status) as total_attendance'),
                    DB::raw('MAX(marks.exam_id) as exam_id'),
                    DB::raw('MAX(enrolls.sessionyear_id) as sessionyear_id'),
                    DB::raw('MAX(enrolls.programyear_id) as programyear_id'),
                    DB::raw('MAX(enrolls.level_id) as level_id'),
                    DB::raw('MAX(enrolls.faculty_id) as faculty_id'),
                    DB::raw('MAX(enrolls.department_id) as department_id'),
                    DB::raw('MAX(enrolls.section_id) as section_id'),
                    DB::raw('MAX(marks.final_submited_at) as final_submited_at'),
                    DB::raw('MAX(marks.final_submited_by) as final_submited_by'),
                    DB::raw('MAX(marks.teacher_submited_by) as teacher_submited_by'),
                    DB::raw('MAX(marks.teacher_submited_at) as teacher_submited_at'),
                    DB::raw('MAX(marks.teacher_submit_status) as teacher_submit_status'),
                    DB::raw('MAX(CASE WHEN marks.final_submit_status = 1 THEN 1 ELSE 0 END) as final_submit_status'),
                    DB::raw('MAX(subjects.serial) as subject_serial'),
                )->groupBy('marks.subject_id'); // Important: include any selected non-aggregates here

                // Apply sorting
               // $sortField = $request->get('sortField', 'subject_serial'); // sortField should match the alias or actual column name in select
                $sortField = 'subject_serial'; 
                $sortDirection = $request->get('sortDirection', 'asc');

                $query->orderBy($sortField, $sortDirection);

                // Get results
                $result = $query->get();

                $userIds = $result->map(function ($item) {
                    $attrs = $item->getAttributes();
                    return [
                        $attrs['final_submited_by'] ?? null,
                        $attrs['teacher_submited_by'] ?? null,
                    ];
                })->flatten()->filter()->unique()->values()->all();

                $userNames = $userIds
                    ? User::whereIn('id', $userIds)->pluck('name', 'id')->all()
                    : [];

                $result->transform(function ($item) use ($userNames) {
                    $attrs = $item->getAttributes();
                    $finalId = $attrs['final_submited_by'] ?? null;
                    $teacherId = $attrs['teacher_submited_by'] ?? null;
                    $item->final_submited_by_name = $userNames[$finalId] ?? null;
                    $item->teacher_submited_by_name = $userNames[$teacherId] ?? null;
                    return $item;
                });

              

                return response()->json([
                    'data' => $result
                ]);
         }


        $query = Mark::query();
        $query->join('enrolls', 'marks.enroll_id', '=', 'enrolls.id');  // Ordering Roll Assingn
        $query->with([
           'student','subject.combined_subject',
           'enroll.sessionyear:id,sessionyear_name',
           'enroll.programyear:id,programyear_name',
           'enroll.level:id,level_name',
           'enroll.faculty:id,faculty_name',
           'enroll.department:id,department_name',
           'enroll.section:id,section_name',
           'exam:id,exam_name',
           'teacher_submited_by:id,name',
           'final_submited_by:id,name'
        ]);
        $query->where('marks.school_username', $school_username);
       
      
         if ($request->filled('subject_id')) {
              $query->where('marks.subject_id', $request->subject_id);
          }

        
        if ($request->has('final_submited_by')) {
            $query->where('marks.final_submited_by', $request->final_submited_by);
        }

         if ($request->filled('exam_id')) {
             $query->where('marks.exam_id', $request->exam_id);
          }
    
              $query->whereHas('enroll', function ($q) use ($request) {
                 $filterFields = [
                    'sessionyear_id',
                    'programyear_id',
                    'level_id',
                    'faculty_id',
                    'department_id',
                    'section_id',
                    'student_id',
                    'enroll_status',
                 
                ];

                foreach ($filterFields as $field) {
                    if ($request->filled($field)) {
                        $q->where($field, $request->$field);
                    }
                }
            });
            
        $sortField = $request->get('sortField', 'roll');
        $sortDirection = $request->get('sortDirection', 'asc');
         if ($sortField === 'roll') {
            // Natural-style sorting for roll strings:
            // numeric rolls (e.g. 1, 2, 43) are sorted numerically,
            // non-numeric rolls (e.g. P-01) are sorted lexicographically.
            $query->orderByRaw("
                CASE
                    WHEN roll REGEXP '^[0-9]+$' THEN 0
                    ELSE 1
                END {$sortDirection},
                CASE
                    WHEN roll REGEXP '^[0-9]+$' THEN CAST(roll AS UNSIGNED)
                    ELSE NULL
                END {$sortDirection},
                roll {$sortDirection}
            ");
        } else {
            $query->orderBy($sortField, strtolower($sortDirection));
        }

        $query->select('marks.*','enrolls.roll');

     
        $perPage = (int) $request->input('perPage', 250);
        $page = (int) $request->input('page', 1);
     

        $result = $query->paginate($perPage, ['*'], 'page', $page);
 
    
        return response()->json([
                'data' =>$result->items(), 
                'total' => $result->total(),
                'per_page' => $result->perPage(),
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'from' => $result->firstItem(),
                'to' => $result->lastItem(),
                'school' => $school
            
        ]);
    }
}
