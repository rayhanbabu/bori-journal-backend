<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MyCourseMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {

             $school_username = $request->route('school_username');
             $courser_id = $request->route('course_id');
            if(!user()){
                return response()->json([
                    'status' => 'error',
                    'message' => 'User not authenticated'
                ], 401);
            }

        

          if (my_course($school_username, $courser_id)) {
              return $next($request);
            }

          return response()->json([
             'status'  => 'error',
             'message' => 'Forbidden: You are not authorized to perform this action.',
          ], 403);
    }
}
