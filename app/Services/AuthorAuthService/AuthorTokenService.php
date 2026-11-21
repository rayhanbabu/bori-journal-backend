<?php

namespace App\Services\AuthorAuthService;

use App\Models\Author;
use App\Models\AuthorRefreshToken;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;
use UnexpectedValueException;

class AuthorTokenService
{
    private const ALGORITHM = 'HS256';
    private const TOKEN_TYPE = 'author_access';

    /**
     * Create a signed access token (JWT) for one login session.
     *
     * @return array{token: string, expires_at: int}
     */
    public function issueAccessToken(Author $author, string $sessionId): array
    {
        $now = time();
        $expiresAt = $now + (int) config('author_jwt.access_ttl');

        $payload = [
            'iss' => config('author_jwt.issuer'),
            'aud' => config('author_jwt.audience'),
            'sub' => (string) $author->id,
            'sch' => $author->school_username,
            'typ' => self::TOKEN_TYPE,
            'sid' => $sessionId,                    // refresh token family = login session
            'ver' => (int) $author->token_version,  // bumped on logout-all
            'jti' => (string) Str::uuid(),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $expiresAt,
        ];

        return [
            'token' => JWT::encode($payload, $this->secret(), self::ALGORITHM),
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Check the signature, time claims, issuer, audience and type.
     * Throws a php-jwt exception (ExpiredException, SignatureInvalidException, ...)
     * or UnexpectedValueException when the token is not valid.
     */
    public function decodeAccessToken(string $token): object
    {
        JWT::$leeway = (int) config('author_jwt.leeway', 0);

        $payload = JWT::decode($token, new Key($this->secret(), self::ALGORITHM));

        if (($payload->typ ?? null) !== self::TOKEN_TYPE
            || ($payload->iss ?? null) !== config('author_jwt.issuer')
            || ($payload->aud ?? null) !== config('author_jwt.audience')
            || empty($payload->sub)
            || empty($payload->sid)
            || !isset($payload->ver)) {
            throw new UnexpectedValueException('Invalid token claims');
        }

        return $payload;
    }

    /**
     * Create and store a new refresh token. Only its hash is saved.
     *
     * @return array{0: string, 1: AuthorRefreshToken}  [plain token, stored row]
     */
    public function createRefreshToken(Author $author, string $familyId, Request $request): array
    {
        $plain = bin2hex(random_bytes(64));

        $row = AuthorRefreshToken::create([
            'author_id' => $author->id,
            'family_id' => $familyId,
            'token_hash' => $this->hashRefreshToken($plain),
            'token_version' => (int) $author->token_version,
            'expires_at' => now()->addSeconds((int) config('author_jwt.refresh_ttl')),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]);

        return [$plain, $row];
    }

    public function hashRefreshToken(string $plain): string
    {
        return hash_hmac('sha256', $plain, $this->secret());
    }

    /**
     * Revoke every still-active refresh token in one login session.
     */
    public function revokeFamily(string $familyId, string $reason): int
    {
        return AuthorRefreshToken::where('family_id', $familyId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'revoked_reason' => $reason]);
    }

    /**
     * Revoke every still-active refresh token of one author.
     */
    public function revokeAllForAuthor(int $authorId, string $reason): int
    {
        return AuthorRefreshToken::where('author_id', $authorId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'revoked_reason' => $reason]);
    }

    /**
     * The JSON body returned by login and refresh.
     */
    public function tokenResponse(Author $author, array $access, string $refreshPlain, AuthorRefreshToken $refreshRow): array
    {
        return [
            'access_token' => $access['token'],
            'refresh_token' => $refreshPlain,
            'token_type' => 'Bearer',
            'expires_in' => $access['expires_at'] - time(),
            'access_token_expires_at' => date(DATE_ATOM, $access['expires_at']),
            'refresh_token_expires_at' => $refreshRow->expires_at->toAtomString(),
            'author' => $author,
        ];
    }

    private function secret(): string
    {
        $secret = config('author_jwt.secret');

        if (!is_string($secret) || strlen($secret) < 32) {
            throw new RuntimeException('AUTHOR_JWT_SECRET is missing or shorter than 32 characters.');
        }

        return $secret;
    }
}
