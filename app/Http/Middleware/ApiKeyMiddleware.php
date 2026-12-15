<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $apiKey = (string) $request->header('X-API-KEY');
        $expectedKey = (string) config('services.api_access_key');

        if ($expectedKey !== '' && hash_equals($expectedKey, $apiKey)) {
            return $next($request);
        }

        return response()->json(['message' => 'Unauthorized. Invalid API key.'], 401);
    }
}
