<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SmsManagerMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!user()) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not authenticated',
            ], 401);
        }

        $roleType = user()->user_role->role_type;

        // Supperadmin: access anytime
        if ($roleType === 'Supperadmin') {
            return $next($request);
        }

        // Manager: when sms_access is Yes
        if ($roleType === 'Manager' && user()->sms_access === 'Yes') {
            return $next($request);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Forbidden: You are not authorized to perform this action.',
        ], 403);
    }
}
