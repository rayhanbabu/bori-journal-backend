<?php

namespace App\Services\AuthService;

use Laravel\Socialite\Facades\Socialite;

class HandleGoogleCallback
{
    public function handle()
    {
        $user = Socialite::driver('google')->stateless()->user();

        return response()->json([
            'id' => $user->getId(),
            'name' => $user->getName(),
            'email' => $user->getEmail(),
        ]);
    }
}
