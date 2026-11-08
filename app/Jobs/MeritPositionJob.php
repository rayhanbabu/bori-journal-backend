<?php

namespace App\Jobs;

use App\Models\Finalresult;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MeritPositionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $data;
    public $schoolUsername;

    public $tries = 3;
    public $backoff = 10;

    public function __construct(array $data, string $schoolUsername)
    {
        $this->data = $data;
        $this->schoolUsername = $schoolUsername;
        $this->afterCommit();
    }

    public function handle()
    {
        DB::transaction(function () {
            $baseQuery = Finalresult::join('enrolls', 'finalresults.enroll_id', '=', 'enrolls.id')
                ->where('finalresults.school_username', $this->schoolUsername)
                ->where('finalresults.exam_id', $this->data['exam_id'])
                ->where('enrolls.sessionyear_id', $this->data['sessionyear_id'])
                ->where('enrolls.programyear_id', $this->data['programyear_id'])
                ->where('enrolls.level_id', $this->data['level_id'])
                ->where('enrolls.faculty_id', $this->data['faculty_id'])
                ->where('enrolls.department_id', $this->data['department_id']);

            $sectionRanks = (clone $baseQuery)
                ->where('enrolls.section_id', $this->data['section_id'])
                ->select(
                    'finalresults.id',
                    DB::raw('RANK() OVER (
                        ORDER BY finalresults.gpa DESC,
                                 finalresults.calculation_total_mark DESC,
                                 enrolls.roll ASC
                    ) as merit_position')
                )->get();

            foreach ($sectionRanks as $row) {
                Finalresult::whereId($row->id)
                    ->update(['merit_position' => $row->merit_position]);
            }

            $classRanks = (clone $baseQuery)
                ->select(
                    'finalresults.id',
                    DB::raw('RANK() OVER (
                        ORDER BY finalresults.gpa DESC,
                                 finalresults.calculation_total_mark DESC,
                                 enrolls.roll ASC
                    ) as class_merit_position')
                )->get();

            foreach ($classRanks as $row) {
                Finalresult::whereId($row->id)
                    ->update(['class_merit_position' => $row->class_merit_position]);
            }
        });
    }

    public function failed(\Throwable $exception)
    {
        Log::error('MeritPositionJob failed: ' . $exception->getMessage(), [
            'school_username' => $this->schoolUsername,
            'data' => $this->data,
            'exception' => $exception->getMessage(),
        ]);
    }
}
