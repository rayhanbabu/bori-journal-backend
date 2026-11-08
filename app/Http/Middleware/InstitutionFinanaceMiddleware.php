<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InstitutionFinanaceMiddleware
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
               if(user()->school->institution_finance_access == "All"){
                 return $next($request);
               }
         }

       
        if ($roleType === 'Employee' && user()->employee?->school_username === $school_username) {
            if(user()->employee?->school_info?->school?->institution_finance_access == "All"){
                $permissions = user()->permissions();
               if ($permissions->where('permission_role', 'InstitutionFinanace')->where('permission_type', 'All')->exists()) {
                  return $next($request);
               }
           }

        }

        // Unauthorized
         return response()->json([
             'status'  => 'error',
             'message' => 'Forbidden: You are not authorized to perform this action.',
         ], 403);
     }
}
