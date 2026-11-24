<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Editors are staff users (Sanctum login):
 *  - Supperadmin: any school
 *  - School: only its own school ({school_username} in the URL)
 * Use after auth:sanctum.
 */
class EditorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = user();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not authenticated',
            ], 401);
        }

        $roleType = $user->user_role->role_type ?? null;

        if ($roleType === 'Supperadmin') {
            return $next($request);
        }

        if ($roleType === 'School' && $user->username === $request->route('school_username')) {
            return $next($request);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Forbidden: You are not authorized to perform this action.',
        ], 403);
    }
}
