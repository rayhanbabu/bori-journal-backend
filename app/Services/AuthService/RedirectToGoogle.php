<?php

namespace App\Services\AuthService;

use Laravel\Socialite\Facades\Socialite;

class RedirectToGoogle
{
    public function handle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }
}
