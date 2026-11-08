<?php
namespace App\Services\MarkService;

use App\Models\Mark;
use App\Models\Classdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\Finalresult;
use App\Models\Markinfo;

class MeritPosition
{
    public function handle(Request $request, $school_username)
    {
      

      DB::beginTransaction();
      try {
        $user_auth = user();
        $validated = $request->validate([
        'sessionyear_id' => 'required|integer|exists:sessionyears,id',
        'programyear_id' => 'required|integer|exists:programyears,id',
        'level_id'       => 'required|integer|exists:levels,id',
        'faculty_id'     => 'required|integer|exists:faculties,id',
        'department_id'  => 'required|integer|exists:departments,id',
        'section_id'     => 'required|integer|exists:sections,id',
        'exam_id'        => 'required|integer|exists:exams,id',
    ]);

    DB::transaction(function () use ($validated, $school_username) {

        /**
         * Base query (common filters)
         */
        $baseQuery = Finalresult::join('enrolls', 'finalresults.enroll_id', '=', 'enrolls.id')
            ->where('finalresults.school_username', $school_username)
            ->where('finalresults.exam_id', $validated['exam_id'])
            ->where('enrolls.sessionyear_id', $validated['sessionyear_id'])
            ->where('enrolls.programyear_id', $validated['programyear_id'])
            ->where('enrolls.level_id', $validated['level_id'])
            ->where('enrolls.faculty_id', $validated['faculty_id'])
            ->where('enrolls.department_id', $validated['department_id']);

        /**
         * ==============================
         * Section-wise Merit Position
         * ==============================
         */
        $sectionResults = (clone $baseQuery)
            ->where('enrolls.section_id', $validated['section_id'])
            ->select(
                'finalresults.id',
                DB::raw(
                    'RANK() OVER (
                        ORDER BY finalresults.gpa DESC,
                                 finalresults.calculation_total_mark DESC,
                                 enrolls.roll ASC
                    ) AS merit_position'
                )
            )
            ->get();

        foreach ($sectionResults as $row) {
            Finalresult::where('id', $row->id)
                ->update(['merit_position' => $row->merit_position]);
        }

        /**
         * ==============================
         * Class-wise Merit Position
         * ==============================
         */
        $classResults = (clone $baseQuery)
            ->select(
                'finalresults.id',
                DB::raw(
                    'RANK() OVER (
                        ORDER BY finalresults.gpa DESC,
                                 finalresults.calculation_total_mark DESC,
                                 enrolls.roll ASC
                    ) AS class_merit_position'
                )
            )
            ->get();

        foreach ($classResults as $row) {
            Finalresult::where('id', $row->id)
                ->update(['class_merit_position' => $row->class_merit_position]);
        }
       });
           

          

                
         
            DB::commit();
            return response()->json([
                'finalresults' => 'Merit positions updated successfully',
            ], 200);

     } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Failed to Submit agent',
            'error'   => $e->getMessage(),
        ], 500);
     }

  }

   

   }
