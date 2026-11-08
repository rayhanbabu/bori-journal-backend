<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\Subject;

use App\Services\Setting\SubjectService\SubjectAdd;
use App\Services\Setting\SubjectService\SubjectList;
use App\Services\Setting\SubjectService\SubjectUpdate;
use App\Services\Setting\SubjectService\SubjectDelete;
use App\Services\Setting\SubjectService\SubjectTransfer;

use App\Exports\SubjectExport;
use Maatwebsite\Excel\Facades\Excel;

class SubjectController extends Controller
{

    protected $SubjectAdd;
    protected $SubjectList;
    protected $SubjectUpdate;
    protected $SubjectDelete;
    protected $SubjectTransfer;

    public function __construct(SubjectAdd $SubjectAdd, SubjectList $SubjectList, SubjectUpdate $SubjectUpdate, SubjectDelete $SubjectDelete, SubjectTransfer $SubjectTransfer)
    {
         $this->SubjectAdd = $SubjectAdd;
         $this->SubjectList = $SubjectList;
         $this->SubjectUpdate = $SubjectUpdate;
         $this->SubjectDelete = $SubjectDelete;
         $this->SubjectTransfer = $SubjectTransfer;
    }

  
      public function subject_add(Request $request,$school_username)
       {
          return $this->SubjectAdd->handle($request,$school_username);
      }

       public function subject(Request $request,$school_username){
           return $this->SubjectList->handle($request,$school_username);
       }

      public function subject_update(Request $request,$school_username, $id)
      {
          return $this->SubjectUpdate->handle($request,$school_username,$id);
      }
   
 
       public function subject_delete(Request $request,$school_username, $id)
       {
           return $this->SubjectDelete->handle($request ,$school_username , $id);
       }

         public function subject_transfer(Request $request, $school_username)
       {
           return $this->SubjectTransfer->handle($request ,$school_username);
       }

       public function subject_export(Request $request ,$school_username)
        {
          $validator = validator($request->all(), [
                'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                'programyear_id' => 'required|integer|exists:programyears,id',
                'level_id' => 'required|integer|exists:levels,id',
                'faculty_id' => 'required|integer|exists:faculties,id',
                'department_id' => 'required|integer|exists:departments,id',
                'section_id' => 'required|integer|exists:sections,id',  
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

               $subject_group = $request->sessionyear_id."-".$request->programyear_id."-".$request->level_id
                 ."-".$request->faculty_id."-".$request->department_id."-".$request->section_id;


       $filters = [
           ['sessionyear_id', '=', $request->sessionyear_id],
           ['programyear_id', '=', $request->programyear_id],
           ['level_id', '=', $request->level_id],
           ['faculty_id', '=', $request->faculty_id],
           ['department_id', '=', $request->department_id],
           ['section_id', '=', $request->section_id],
           ['school_username', '=', $school_username],
        ];

        return Excel::download(new SubjectExport($filters), 'subjects-' . $subject_group . '.xlsx');
     }



   public function subject_import(Request $request, $school_username)
{
    $user_auth = user();
    $sessionyear_id = $request->input('sessionyear_id');
    $programyear_id = $request->input('programyear_id');
    $level_id = $request->input('level_id');
    $faculty_id = $request->input('faculty_id');
    $department_id = $request->input('department_id');
    $section_id = $request->input('section_id');

    $validator = validator($request->all(), [
        'sessionyear_id' => 'required|integer|exists:sessionyears,id',
        'programyear_id' => 'required|integer|exists:programyears,id',
        'level_id' => 'required|integer|exists:levels,id',
        'faculty_id' => 'required|integer|exists:faculties,id',
        'department_id' => 'required|integer|exists:departments,id',
        'section_id' => 'required|integer|exists:sections,id',
        'file' => 'required|mimes:xlsx,xls,csv|max:2048',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'message' => 'Validation failed',
            'errors' => $validator->errors(),
        ], 422);
    }

    $subject_group = "$sessionyear_id-$programyear_id-$level_id-$faculty_id-$department_id-$section_id";

    $exists = Subject::where([
        ['school_username', $school_username],
        ['sessionyear_id', $request->sessionyear_id],
        ['programyear_id', $request->programyear_id],
        ['level_id', $request->level_id],
        ['faculty_id', $request->faculty_id],
        ['department_id', $request->department_id],
    ])->exists();

    if ($exists) {
        return response()->json([
            'message' => 'Subject already exists in the target session',
        ], 400);
    }

    $file = $request->file('file');
    
    // Create extension to reader type mapping
    $readerTypeMap = [
        'xlsx' => \Maatwebsite\Excel\Excel::XLSX,
        'xls'  => \Maatwebsite\Excel\Excel::XLS,
        'csv'  => \Maatwebsite\Excel\Excel::CSV,
    ];
    
    $extension = strtolower($file->getClientOriginalExtension());
    $readerType = $readerTypeMap[$extension] ?? null;

    // Handle invalid extensions (shouldn't happen due to validation, but safe-guard)
    if (!$readerType) {
        return response()->json([
            'message' => 'Unsupported file type. Valid types: xlsx, xls, csv',
        ], 422);
    }

    DB::beginTransaction();

    try {
        // Read file with explicit reader type
        $data = Excel::toCollection(
            null, 
            $file->getRealPath(), 
            null, 
            $readerType  // Explicit reader type passed here
        )->first();

        foreach ($data->skip(1) as $row) {
            $subject_name = $this->excelString($row[0] ?? null);
            if (!$subject_name) {
                continue;
            }

            $subject = new Subject();
            $subject->school_username = $school_username;
            $subject->sessionyear_id = $sessionyear_id;
            $subject->programyear_id = $programyear_id;
            $subject->level_id = $level_id;
            $subject->faculty_id = $faculty_id;
            $subject->department_id = $department_id;
            $subject->section_id = $section_id;
            $subject->subject_group = $subject_group;
            $subject->subject_name = $subject_name;
            $subject->subject_code = $this->excelString($row[1] ?? null);
            $subject->serial = $this->excelInteger($row[2] ?? null);
            $subject->gpa_calculation = $this->excelInteger($row[3] ?? null);
            $subject->input_lavel1 = $this->excelString($row[4] ?? null);
            $subject->input_lavel2 = $this->excelString($row[5] ?? null);
            $subject->input_lavel3 = $this->excelString($row[6] ?? null);
            $subject->input_lavel4 = $this->excelString($row[7] ?? null);
            $subject->input_number1 = $this->excelInteger($row[8] ?? null);
            $subject->input_number2 = $this->excelInteger($row[9] ?? null);
            $subject->input_number3 = $this->excelInteger($row[10] ?? null);
            $subject->input_number4 = $this->excelInteger($row[11] ?? null);
            $subject->total_number = $this->excelInteger($row[12] ?? null);
            $subject->pass_number1 = $this->excelInteger($row[13] ?? null);
            $subject->pass_number2 = $this->excelInteger($row[14] ?? null);
            $subject->pass_number3 = $this->excelInteger($row[15] ?? null);
            $subject->pass_number4 = $this->excelInteger($row[16] ?? null);
            $subject->subject_category = $this->excelString($row[17] ?? null) ?? 'Fixed';
            $subject->religion_id = $this->excelNullableInteger($row[18] ?? null);
            $subject->subject_type = $this->excelString($row[19] ?? null) ?? 'Single';
            $subject->created_by = $user_auth->id;
            $subject->save();
        }

        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'Subjects imported successfully!'
        ], 200);

    } catch (\Exception $e) {
        DB::rollBack();

        return response()->json([
            'message' => 'Failed to import Subjects',
            'error' => $e->getMessage(),
        ], 500);
    }
}

    private function excelString($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $cleaned = trim(preg_replace('/\x{00A0}/u', ' ', (string) $value));

        return $cleaned === '' ? null : $cleaned;
    }

    private function excelInteger($value): int
    {
        $cleaned = preg_replace('/[^\d.-]+/u', '', (string) $value);
        $cleaned = trim((string) $cleaned);

        if ($cleaned === '' || !is_numeric($cleaned)) {
            return 0;
        }

        return (int) $cleaned;
    }

    private function excelNullableInteger($value): ?int
    {
        $cleaned = preg_replace('/[^\d.-]+/u', '', (string) $value);
        $cleaned = trim((string) $cleaned);

        if ($cleaned === '' || !is_numeric($cleaned)) {
            return null;
        }

        return (int) $cleaned;
    }

}
