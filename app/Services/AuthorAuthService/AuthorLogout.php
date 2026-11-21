<?php

namespace App\Services\AuthorAuthService;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthorLogout
{
    public function __construct(private AuthorTokenService $tokens)
    {
    }

    public function handle(Request $request, $school_username)
    {
        // Set by AuthorJwtMiddleware
        $payload = $request->attributes->get('author_jwt');

        try {
            // Revoking the session's refresh tokens also rejects every access
            // token of this session: AuthorJwtMiddleware requires an active
            // refresh token in the token's session (sid).
            DB::transaction(function () use ($payload) {
                $this->tokens->revokeFamily($payload->sid, 'logout');
            });

            return response()->json([
                'message' => 'Logged out successfully',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to logout',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
