<?php

namespace App\Services\AuthorAuthService;

use Illuminate\Http\Request;

class AuthorProfile
{
    public function handle(Request $request, $school_username)
    {
        // Set by AuthorJwtMiddleware after the access token was validated
        $author = $request->attributes->get('author');

        return response()->json([
            'status' => 'success',
            'data' => $author,
        ], 200);
    }
}
