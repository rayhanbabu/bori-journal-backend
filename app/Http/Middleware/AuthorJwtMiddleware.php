<?php

namespace App\Http\Middleware;

use App\Models\Author;
use App\Models\AuthorRefreshToken;
use App\Services\AuthorAuthService\AuthorTokenService;
use Closure;
use DomainException;
use Firebase\JWT\ExpiredException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use UnexpectedValueException;

class AuthorJwtMiddleware
{
    public function __construct(private AuthorTokenService $tokens)
    {
    }

    /**
     * Accept only a valid, unexpired author access token whose session and
     * token version are still active. Puts the author on the request as
     * $request->attributes->get('author').
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return $this->unauthorized('Access token is missing');
        }

        try {
            $payload = $this->tokens->decodeAccessToken($token);
        } catch (ExpiredException $e) {
            return $this->unauthorized('Access token has expired');
        } catch (UnexpectedValueException | DomainException $e) {
            // Bad signature, malformed token, not yet valid, wrong claims
            return $this->unauthorized('Invalid access token');
        }

        // Token must be used under the school it was issued for
        if (($payload->sch ?? null) !== $request->route('school_username')) {
            return $this->unauthorized('Token does not belong to this school');
        }

        $author = Author::find($payload->sub);

        if (!$author || (int) $author->status !== 1) {
            return $this->unauthorized('Account is inactive or does not exist');
        }

        if ($author->school_username !== $payload->sch) {
            return $this->unauthorized('Token does not belong to this school');
        }

        // Logout from all devices (or password change) raised the version
        if ((int) $payload->ver !== (int) $author->token_version) {
            return $this->unauthorized('Access token has been revoked');
        }

        // The login session must still have an active refresh token.
        // Logout revokes it, so this session's access tokens stop working at once.
        $sessionActive = AuthorRefreshToken::where('family_id', $payload->sid)
            ->where('author_id', $author->id)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->exists();

        if (!$sessionActive) {
            return $this->unauthorized('Session has been logged out');
        }

        $request->attributes->set('author', $author);
        $request->attributes->set('author_jwt', $payload);

        return $next($request);
    }

    private function unauthorized(string $message): Response
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 401);
    }
}
