<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CourseUserMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {

           $school_username = $request->route('school_username');
            if(!user()){
                return response()->json([
                    'status' => 'error',
                    'message' => 'User not authenticated'
                ], 401);
            }

           $roleType = user()->user_role->role_type;

          if (($roleType === 'Student' && user()->student->school_username == $school_username)
               || ($roleType === 'Employee' && user()->employee->school_username == $school_username)
               || ($roleType === 'Alumni' && user()->alumni->school_username == $school_username)
             ){
              return $next($request);
            }

          return response()->json([
             'status'  => 'error',
             'message' => 'Forbidden: You are not authorized to perform this action.',
          ], 403);
    }
}
