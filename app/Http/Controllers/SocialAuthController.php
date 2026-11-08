<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\User_role;
use App\Models\School;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\PasswordResetMail;
use App\Models\Employeepermission;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
   

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

        public function handleGoogleCallback()
        {
            $google_user = Socialite::driver('google')->stateless()->user();

            $email = $google_user->getEmail();

            if (!$email) {
                return redirect('https://misdu-lms.vercel.app/login?status=error&message=Google email not found');
            }

            $user = User::with([
                'user_role',
                'school:id,school_username',
                'employee.school_info.school:id,school_username',
                'student.school_info.school:id,school_username',
                'alumni.school_info.school:id,school_username',
            ])->where('email', $email)->first();

            if (!$user || $user->count() == 0) {
                return redirect('https://misdu-lms.vercel.app/login?status=error&message=User not found');
            }

            $roleType = $user->user_role->role_type ;

            if(!$roleType) {
                return redirect('https://misdu-lms.vercel.app/login?status=error&message=Role missing');
            }

          
            if($roleType === 'School'){
                $school_username = $user->username;
            } elseif ($roleType === 'Employee') {
                $school_username = $user->employee?->school_username;
            } elseif ($roleType === 'Student') {
                $school_username = $user->student?->school_username;
            } elseif ($roleType === 'Alumni') {
                $school_username = $user->alumni?->school_username;
            }else {
                return redirect('https://misdu-lms.vercel.app/login?status=error&message=Invalid role type');
            }


            if($school_username != "DepartmentofMa999002"){
                 return redirect('https://misdu-lms.vercel.app/login?status=error&message=Unauthorized domain');
             }

           $school = School::where('school_username', $school_username)->first();

           if(!$school && !$school->domain_name){
                return redirect('https://misdu-lms.vercel.app/login?status=error&message=Domain not found');
            }
 
            $plainToken = Str::random(64);
            $hashedToken = hash('sha256', $plainToken);

             Cache::put('sso_'.$hashedToken, [
                'user_id' => $user->id,
                'domain' => $school->domain_name
              ], now()->addMinutes(2));

            return redirect('https://misdu-lms.vercel.app/google-login?sso_token=' . $plainToken);
        }



     public function verify_session(Request $request)
     {
         $plainToken = $request->sso_token;
         $hashedToken = hash('sha256', $plainToken);

         $data = Cache::get('sso_'.$hashedToken);

         if (!$data) {
             return response()->json(['error' => 'Invalid or expired token'], 401);
         }

         // one-time use
         Cache::forget('sso_'.$hashedToken);

         $user = User::find($data['user_id']);

          Auth::login($user);
          $token = $user->createToken('auth-token')->plainTextToken;

         return response()->json([
             'message' => 'Login successful',
             'token' => $token,
             'data' =>user(),
          ], 200);
    
}



    


}
