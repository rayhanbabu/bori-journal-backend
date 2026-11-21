<?php

namespace App\Services\AuthorAuthService;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthorLogoutAll
{
    public function __construct(private AuthorTokenService $tokens)
    {
    }

    public function handle(Request $request, $school_username)
    {
        // Set by AuthorJwtMiddleware
        $authorId = $request->attributes->get('author')->id;

        try {
            $revoked = DB::transaction(function () use ($authorId) {
                $author = Author::whereKey($authorId)->lockForUpdate()->firstOrFail();

                // Every access token carries the old version, so all are rejected now.
                $author->token_version = (int) $author->token_version + 1;
                $author->save();

                return $this->tokens->revokeAllForAuthor($author->id, 'logout_all');
            });

            return response()->json([
                'message' => 'Logged out from all devices',
                'revoked_sessions' => $revoked,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to logout from all devices',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
