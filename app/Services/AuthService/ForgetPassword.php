<?php

namespace App\Services\AuthService;

use App\Mail\PasswordResetMail;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ForgetPassword
{
    public function handle(Request $request)
    {
        $validator = validator($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $email = $request->input('email');

        $user = User::with([
            'user_role',
            'school:id,school_username',

            'employee.school_info.school:id,school_username',
            'student.school_info.school:id,school_username',
            'alumni.school_info.school:id,school_username',
        ])
            ->where('email', $email)
            ->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found'
            ], 400);
        }

        $roleType = $user->user_role->role_type;

        if ($roleType === 'School') {
            $school_username = $user->username;
        } else if ($roleType === 'Employee') {
            $school_username = $user->employee?->school_username ?? null;
        } else if ($roleType === 'Student') {
            $school_username = $user->student?->school_username ?? null;
        } else if ($roleType === 'Alumni') {
            $school_username = $user->alumni?->school_username ?? null;
        }

        $school = School::where('school_username', $school_username)->first();
        $domain_name = $school ? $school->admin_url : null;
        $resetToken = Str::random(60);
        $user->forget_reset_code = $resetToken;
        $user->forget_reset_time = now();
        $user->save();

        Mail::to($email)->send(new PasswordResetMail($user, $resetToken, $domain_name));

        return response()->json([
            'status' => 'success',
            'message' => 'Password reset link sent to your email',
            'domain_name' => $domain_name,
        ], 200);
    }
}
