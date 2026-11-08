<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StudentMiddleware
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

     
        if (in_array($roleType, ['Supperadmin', 'Manager'])) {
            return $next($request);
        }

        
        if ($roleType === 'Agent' && agent_has_school_access($school_username)) {
            return $next($request);
        }

       
        if ($roleType === 'School' && user()->username === $school_username) {
             if(user()->school->student_access== "All"){
                 return $next($request);
            }
        }

      
        if ($roleType === 'Employee' && user()->employee?->school_username === $school_username) {
             if(user()->employee?->school_info?->school?->student_access== "All"){
             $permissions = user()->permissions();
                if ($permissions->where('permission_role', 'StudentInfromation')->where('permission_type', 'All')->exists()) {
                   return $next($request);
              }
            }
        }

        
       if ($roleType === 'Employee' && user()->employee?->school_username === $school_username) {
          if(user()->employee?->school_info?->school?->student_access== "All"){
              $permissions = user()->permissions();
                $filters = [
                    'sessionyear_id' => $request->sessionyear_id,
                    'programyear_id' => $request->programyear_id,
                    'level_id'       => $request->level_id,
                    'faculty_id'     => $request->faculty_id,
                    'department_id'  => $request->department_id,
                    'section_id'     => $request->section_id,
                 ];

            $query = $permissions->where('permission_role', 'StudentInfromationByGroup')->where('permission_type', 'All')
            ->where(function ($q) use ($filters) {
                $q->where($filters);
            });

              if ($query->exists()) {
                    return $next($request);
              }
          }
        }

      
        return response()->json([
            'status'  => 'error',
            'message' => 'Forbidden: You are not authorized to perform this action.',
         ], 403);
    }
}
