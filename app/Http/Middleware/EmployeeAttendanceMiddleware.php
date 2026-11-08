<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EmployeeAttendanceMiddleware
{
   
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

      
        if (in_array($roleType, ['Supperadmin', 'Manager'])) {
            return $next($request);
        }

        if ($roleType === 'Agent' && agent_has_school_access($school_username)) {
            return $next($request);
        }

        if ($roleType === 'School' && user()->username === $school_username) {
            if(user()->school->employee_attedance_access== "All"){
                 return $next($request);
               }
        }


      

    


     return response()->json([
         'status'  => 'error',
         'message' => 'Forbidden: You are not authorized to perform this action.',
     ], 403);

    }
}
