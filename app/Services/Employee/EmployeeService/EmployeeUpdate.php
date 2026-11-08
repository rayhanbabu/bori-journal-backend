<?php
namespace App\Services\Employee\EmployeeService;

use App\Models\Deviceuser;
use App\Models\Employee;
use App\Models\Employeeroster;
use App\Models\Roster;
use App\Models\Shiftgroup;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EmployeeUpdate
{
    public function handle($request, $school_username, $id)
    {

        DB::beginTransaction();
        try {
            $user_auth = user();
            $Employee = Employee::findOrFail($id);

            $deviceUser = Deviceuser::query()
                ->where('school_username', $school_username)
                ->where('user_id', $Employee->user_id)
                ->first();

            $validator = validator($request->all(), [
                 'english_name' => 'required',
                 'bangla_name' => 'nullable|string',
                 'email' => 'required|unique:users,email,' . $Employee->user_id,
                 'phone' => 'required|unique:users,phone,' . $Employee->user_id,
                 'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:600',
                 'document' => 'nullable|file|mimes:pdf|max:5120',
                 'religion_id' => 'nullable|integer|exists:religions,id',
                 'gender' => 'nullable|string',
                 'workplace_id' => 'nullable|integer|exists:workplaces,id',
                 'unit_id' => 'nullable|integer|exists:units,id',
                 'subunit_id' => 'nullable|integer|exists:subunits,id',
                 'designation_id' => 'nullable|integer|exists:designations,id',
                 'leavepolicy_id' => 'nullable|integer|exists:leavepolicies,id',
                 'shift_id' => 'nullable|integer|exists:shifts,id',
                 'status' => 'nullable',
                 'biography' => 'nullable|string',
                 'biography_bn' => 'nullable|string',
                 'device_user_id' => 'nullable|integer|unique:deviceusers,device_user_id,' . ($deviceUser?->id ?? 'NULL') . ',id,school_username,' . $school_username,
                 'serial' => 'nullable|integer|unique:employees,serial,' . $id . ',id,school_username,' . $school_username,
               
            ]);
            

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

             $Employee->user->name = $request->english_name;
             $Employee->user->email = $request->email;
             $Employee->user->phone = $request->phone;
             $Employee->user->status = $request->status;

            

             $Employee->bangla_name = $request->bangla_name;
             $Employee->english_name = $request->english_name;
             $Employee->gender= $request->gender;
             $Employee->religion_id = $request->religion_id;
             $Employee->relationship = $request->relationship;
             $Employee->blood_group = $request->blood_group;
             $Employee->joining_date = $request->joining_date;
             $Employee->index_number = $request->index_number;
             $Employee->tin_number = $request->tin_number;
             $Employee->dob = $request->dob;
             $Employee->father_name = $request->father_name;
             $Employee->mother_name = $request->mother_name;
             $Employee->spouse_name = $request->spouse_name;
             $Employee->present_address = $request->present_address;
             $Employee->permanent_address = $request->permanent_address;
             $Employee->biography = $request->biography;
             $Employee->biography_bn = $request->biography_bn;
             $Employee->designation_id = $request->designation_id;
             $Employee->leavepolicy_id = $request->leavepolicy_id;
             $Employee->workplace_id = $request->workplace_id;
             $Employee->unit_id = $request->unit_id;
             $Employee->subunit_id = $request->subunit_id;
             $Employee->account_name = $request->account_name;
             $Employee->account_number = $request->account_number;
             $Employee->bank_name = $request->bank_name;
             $Employee->branch_name = $request->branch_name;
             $Employee->employee_type = $request->employee_type;

             $Employee->serial = $request->serial ;
             $Employee->updated_by = $user_auth->id;

             if ($request->hasFile('profile_picture')) {
                 $this->handleProfilePictureUpload($request, $Employee);
              }

             if ($request->hasFile('document')) {
                 $this->handleDocumentUpload($request, $Employee);
             }

              $previousShiftgroupId = $Employee->shiftgroup_id;

              if ($request->filled('shiftgroup_id')) {
                $Employee->shiftgroup_id = Shiftgroup::query()
                    ->where('school_username', $school_username)
                    ->findOrFail($request->shiftgroup_id)->id;
              }

           
             $Employee->user->save();
             $Employee->save();

            if (
                $request->filled('shiftgroup_id')
                && (int) $previousShiftgroupId !== (int) $Employee->shiftgroup_id
            ) {
                $this->syncEmployeerostersForShiftgroup(
                    $Employee,
                    $school_username,
                    $user_auth->id
                );
            }

            if ($request->filled('device_user_id')) {
                Deviceuser::updateOrCreate(
                    [
                        'school_username' => $school_username,
                        'user_id' => $Employee->user_id,
                        'user_type' => 'Employee',
                    ],
                    [
                        'device_user_id' => (int) $request->device_user_id,
                    ]
                );
            } elseif ($deviceUser) {
                $deviceUser->delete();
            }

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update school',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

   
    private function handleProfilePictureUpload($request, $Employee)
    {
        $path = public_path('uploads/admin') . '/' . $Employee->user->profile_picture;
        if ($Employee->user->profile_picture && File::exists($path)) {
            File::delete($path);
        }
        $image = $request->file('profile_picture');
        $fileName = 'profile_picture' . rand() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/admin'), $fileName);
        $Employee->user->profile_picture = $fileName;
    }

    private function handleDocumentUpload($request, $Employee)
    {
        $path = public_path('uploads/admin') . '/' . $Employee->document;
        if ($Employee->document && File::exists($path)) {
            File::delete($path);
        }
        $file = $request->file('document');
        $fileName = 'document' . rand() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/admin'), $fileName);
        $Employee->document = $fileName;
    }

    private function syncEmployeerostersForShiftgroup(
        Employee $employee,
        string $school_username,
        int $userId
    ): void {
        $today = Carbon::today()->toDateString();

        Employeeroster::query()
            ->where('employee_id', $employee->id)
            ->whereDate('date', '>=', $today)
            ->delete();

        $rosters = Roster::query()
            ->where('school_username', $school_username)
            ->where('shiftgroup_id', $employee->shiftgroup_id)
            ->whereDate('date', '>=', $today)
            ->orderBy('date')
            ->get();

        foreach ($rosters as $roster) {
            Employeeroster::create([
                'school_username' => $school_username,
                'date' => $roster->date->format('Y-m-d'),
                'employee_id' => $employee->id,
                'shiftgroup_id' => $roster->shiftgroup_id,
                'shift_id' => $roster->shift_id,
                'roster_id' => $roster->id,
                'is_weekend' => (bool) $roster->is_weekend,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
        }
    }
}

