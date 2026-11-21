<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AuthorAuthService\AuthorLogin;
use App\Services\AuthorAuthService\AuthorRefresh;
use App\Services\AuthorAuthService\AuthorProfile;
use App\Services\AuthorAuthService\AuthorLogout;
use App\Services\AuthorAuthService\AuthorLogoutAll;

class AuthorAuthController extends Controller
{
    protected $AuthorLogin;
    protected $AuthorRefresh;
    protected $AuthorProfile;
    protected $AuthorLogout;
    protected $AuthorLogoutAll;

    public function __construct(
        AuthorLogin $AuthorLogin,
        AuthorRefresh $AuthorRefresh,
        AuthorProfile $AuthorProfile,
        AuthorLogout $AuthorLogout,
        AuthorLogoutAll $AuthorLogoutAll
    ) {
        $this->AuthorLogin = $AuthorLogin;
        $this->AuthorRefresh = $AuthorRefresh;
        $this->AuthorProfile = $AuthorProfile;
        $this->AuthorLogout = $AuthorLogout;
        $this->AuthorLogoutAll = $AuthorLogoutAll;
    }

    public function login(Request $request, $school_username)
    {
        return $this->AuthorLogin->handle($request, $school_username);
    }

    public function refresh(Request $request, $school_username)
    {
        return $this->AuthorRefresh->handle($request, $school_username);
    }

    public function profile(Request $request, $school_username)
    {
        return $this->AuthorProfile->handle($request, $school_username);
    }

    public function logout(Request $request, $school_username)
    {
        return $this->AuthorLogout->handle($request, $school_username);
    }

    public function logout_all(Request $request, $school_username)
    {
        return $this->AuthorLogoutAll->handle($request, $school_username);
    }
}
