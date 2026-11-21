<?php

namespace App\Services\AuthorAuthService;

use App\Models\Author;
use App\Models\AuthorRefreshToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthorRefresh
{
    public function __construct(private AuthorTokenService $tokens)
    {
    }

    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), [
            'refresh_token' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $hash = $this->tokens->hashRefreshToken($request->refresh_token);

        try {
            // Returning from the closure commits, so revocations made while
            // rejecting a token are saved. Only exceptions roll back.
            $result = DB::transaction(function () use ($hash, $request, $school_username) {

                // Lock the row: two requests with the same token cannot both rotate it.
                $current = AuthorRefreshToken::where('token_hash', $hash)->lockForUpdate()->first();

                if (!$current) {
                    return $this->fail('Invalid refresh token');
                }

                // Already used or revoked: treat as theft and end the whole session.
                if ($current->revoked_at !== null) {
                    $this->tokens->revokeFamily($current->family_id, 'reuse_detected');
                    return $this->fail('Refresh token has been revoked');
                }

                if ($current->expires_at->isPast()) {
                    $current->update(['revoked_at' => now(), 'revoked_reason' => 'expired']);
                    return $this->fail('Refresh token has expired');
                }

                $author = Author::whereKey($current->author_id)->lockForUpdate()->first();

                // Token belongs to another school: reject without revoking,
                // the owner's session stays valid under the right school.
                if ($author && $author->school_username !== $school_username) {
                    return $this->fail('Invalid refresh token');
                }

                if (!$author || (int) $author->status !== 1) {
                    $this->tokens->revokeFamily($current->family_id, 'account_inactive');
                    return $this->fail('Your account is inactive', 403);
                }

                // Issued before a logout-all or password change.
                if ((int) $current->token_version !== (int) $author->token_version) {
                    $this->tokens->revokeFamily($current->family_id, 'version_mismatch');
                    return $this->fail('Refresh token has been revoked');
                }

                // Rotate: new token in the same session, old one revoked and linked.
                [$refreshPlain, $refreshRow] = $this->tokens->createRefreshToken($author, $current->family_id, $request);

                $current->update([
                    'revoked_at' => now(),
                    'revoked_reason' => 'rotated',
                    'replaced_by_id' => $refreshRow->id,
                ]);

                $access = $this->tokens->issueAccessToken($author, $current->family_id);

                return [
                    'ok' => true,
                    'data' => $this->tokens->tokenResponse($author, $access, $refreshPlain, $refreshRow),
                ];
            });

            if (!$result['ok']) {
                return response()->json([
                    'status' => 'error',
                    'message' => $result['message'],
                ], $result['code']);
            }

            return response()->json([
                'message' => 'Token refreshed successfully',
                'data' => $result['data'],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to refresh token',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function fail(string $message, int $code = 401): array
    {
        return ['ok' => false, 'message' => $message, 'code' => $code];
    }
}
