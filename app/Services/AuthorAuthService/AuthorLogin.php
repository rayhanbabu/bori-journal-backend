<?php

namespace App\Services\AuthorAuthService;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthorLogin
{
    public function __construct(private AuthorTokenService $tokens)
    {
    }

    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), [
            'email' => 'required|email|max:255',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $author = Author::where('school_username', $school_username)
            ->where('email', $request->email)
            ->first();

        if (!$author) {
            // Same hashing work as a real check, so response time does not
            // reveal whether the email exists.
            Hash::make($request->password);

            return $this->invalidCredentials();
        }

        if (!Hash::check($request->password, $author->password)) {
            return $this->invalidCredentials();
        }

        if ((int) $author->status !== 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'Your account is inactive',
            ], 403);
        }

        try {
            $data = DB::transaction(function () use ($author, $request) {
                $familyId = (string) Str::uuid();

                [$refreshPlain, $refreshRow] = $this->tokens->createRefreshToken($author, $familyId, $request);

                $author->last_login_at = now()->toDateTimeString();
                $author->last_login_ip = $request->ip();
                $author->last_login_device = Str::limit((string) $request->userAgent(), 250, '');
                $author->save();

                $access = $this->tokens->issueAccessToken($author, $familyId);

                return $this->tokens->tokenResponse($author, $access, $refreshPlain, $refreshRow);
            });

            return response()->json([
                'message' => 'Login successful',
                'data' => $data,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to login',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function invalidCredentials()
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Invalid email or password',
        ], 401);
    }
}
