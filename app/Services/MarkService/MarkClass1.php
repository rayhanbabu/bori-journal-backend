<?php

namespace App\Services\MarkService;

use App\Models\Mark;
use Illuminate\Http\Request;
use App\Models\Finalresult;

class MarkClass1
{
   
   public function handle(Request $request,$school_username)
     {


            $validator = validator($request->all(), [
                'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                'programyear_id' => 'required|integer|exists:programyears,id',
                'level_id' => 'required|integer|exists:levels,id',
                'faculty_id' => 'required|integer|exists:faculties,id',
                'department_id' => 'required|integer|exists:departments,id',
                'section_id' => 'required|integer|exists:sections,id',  
                'exam_id' => 'required|integer|exists:exams,id',
            ]);

        

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }


            $sessionyear_id = $request->sessionyear_id;
            $programyear_id = $request->programyear_id;
            $level_id       = $request->level_id;
            $faculty_id     = $request->faculty_id;
            $department_id     = $request->department_id;
            $section_id     = $request->section_id;
            $exam_id        = $request->exam_id;
          
            

             $query = Finalresult::query();
             $query->join('enrolls', 'finalresults.enroll_id', '=', 'enrolls.id');  // Ordering Roll Assingn
                  $query->with([
                      'enroll.sessionyear:id,sessionyear_name',
                      'enroll.programyear:id,programyear_name',
                      'enroll.level:id,level_name',
                      'enroll.faculty:id,faculty_name',
                      'enroll.department:id,department_name',
                      'enroll.section:id,section_name',
                      'exam:id,exam_name',
                      'enroll.student:id,english_name',
                      ]);

             $query->where('finalresults.school_username', $school_username)
                    ->where('finalresults.exam_id', $exam_id);
             $query->where('enrolls.sessionyear_id', $sessionyear_id)
                    ->where('enrolls.programyear_id', $programyear_id)
                    ->where('enrolls.level_id', $level_id)
                    ->where('enrolls.faculty_id', $faculty_id)
                    ->where('enrolls.department_id', $department_id)
                    ->where('enrolls.section_id', $section_id);
             $query->where('enrolls.enroll_status',1);

            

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

        $query->select('finalresults.*','enrolls.roll');

     
        $perPage = (int) $request->input('perPage', 250);
        $page = (int) $request->input('page', 1);
     

         $result = $query->paginate($perPage, ['*'], 'page', $page);

         $enrollIds = collect($result->items())->pluck('enroll_id')->filter()->unique()->values();

         $attendanceMarks = Mark::query()
            ->with('subject:id,subject_name,subject_category,serial,input_number4,pass_number4,total_number')
            ->join('subjects', 'marks.subject_id', '=', 'subjects.id')
            ->where('marks.school_username', $school_username)
            ->where('marks.exam_id', $exam_id)
            ->whereIn('marks.enroll_id', $enrollIds)
            ->where('subjects.subject_category', 'Attendance')
            ->whereHas('enroll', function ($q) use (
                $sessionyear_id,
                $programyear_id,
                $level_id,
                $faculty_id,
                $department_id,
                $section_id
            ) {
                $q->where('sessionyear_id', $sessionyear_id)
                    ->where('programyear_id', $programyear_id)
                    ->where('level_id', $level_id)
                    ->where('faculty_id', $faculty_id)
                    ->where('department_id', $department_id)
                    ->where('section_id', $section_id)
                    ->where('enroll_status', 1);
            })
            ->select('marks.*')
            ->get()
            ->keyBy('enroll_id');

         $data = collect($result->items())->map(function ($item) use ($attendanceMarks) {
            $item->mark = $attendanceMarks->get($item->enroll_id);
            return $item;
         })->values();

          return response()->json([
                'data' => $data, 
                'total' => $result->total(),
                'per_page' => $result->perPage(),
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'from' => $result->firstItem(),
                'to' => $result->lastItem()
            
        ]);
    }

}
