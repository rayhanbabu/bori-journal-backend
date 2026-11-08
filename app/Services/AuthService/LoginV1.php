<?php

namespace App\Services\AuthService;

use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use App\Services\AuthService\MasterLogin;

class LoginV1
{
    public function handle(Request $request)
    {
        $validator = validator($request->all(), [
            'phone' => 'required|string',
            'login_type' => 'required|in:Student,All',
            'student_id' => 'required_if:login_type,Student',
            'password' => 'required_if:login_type,All',
            'user_type' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $key = 'login_attempts:' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Too many login attempts. Please try again later.'
            ], 429);
        }

        if($request->filled('user_type') && $request->user_type == 'ancova'){
             return (new MasterLogin())->handle($request);
        }

        if ($request->login_type == 'Student') {
            $student = User::join('students', 'users.id', '=', 'students.user_id')
                ->where('users.sms_phone', $request->phone)
                ->where('students.id', $request->student_id)
                ->where('users.status', 1)
                ->select('users.id', 'students.school_username')
                ->first();

            if (!$student) {
                RateLimiter::hit($key, 60);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Phone number or student id is incorrect',
                ], 400);
            }

            $studentLoginAccess = School::where('school_username', $student->school_username)
                ->value('student_login_access');

            if ($studentLoginAccess !== 'Yes') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Account is inactive. Please contact support.',
                ], 400);
            }

            $user = User::find($student->id);

            Auth::login($user);
            RateLimiter::clear($key);

            $token = $user->createToken('auth-token')->plainTextToken;

            return response()->json([
                'message' => 'Login successful',
                'token' => $token,
                'data' => user(),
            ], 200);
        } else {
            if (!Auth::attempt(['phone' => $request->phone, 'password' => $request->password])) {
                RateLimiter::hit($key, 60);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Phone number or password is incorrect',
                ], 400);
            }

            $user = Auth::user();

            if ($user->status == 0) {
                Auth::logout();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Account is inactive. Please contact support.'
                ], 400);
            }

            if (($user->user_role->role_type ?? null) === 'Employee') {
                $employeeLoginAccess = School::where('school_username', $user->employee?->school_username)
                    ->value('employee_login_access');

                if ($employeeLoginAccess !== 'Yes') {
                    Auth::logout();
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Account is inactive. Please contact support.'
                    ], 400);
                }
            }

            RateLimiter::clear($key);

            $token = $user->createToken('auth-token')->plainTextToken;

            return response()->json([
                'message' => 'Login successful',
                'token' => $token,
                'data' => user(),
            ], 200);
        }
    }
}
