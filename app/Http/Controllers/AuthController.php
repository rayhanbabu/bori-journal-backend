<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AuthService\ForgetPassword;
use App\Services\AuthService\HandleGoogleCallback;
use App\Services\AuthService\Login;
use App\Services\AuthService\LoginV1;
use App\Services\AuthService\LoginV2;
use App\Services\AuthService\Logout;
use App\Services\AuthService\ManagerList;
use App\Services\AuthService\MasterLogin;
use App\Services\AuthService\MasterPasswordUpdate;
use App\Services\AuthService\PasswordChange;
use App\Services\AuthService\PermissionAccess;
use App\Services\AuthService\RedirectToGoogle;
use App\Services\AuthService\ResetPassword;
use App\Services\AuthService\SchoolProfile;
use App\Services\AuthService\User;
use App\Services\SchoolAdminService\SchoolCounterUpdate;

class AuthController extends Controller
{
    protected $RedirectToGoogle;
    protected $HandleGoogleCallback;
    protected $Login;
    protected $LoginV1;
    protected $LoginV2;
    protected $User;
    protected $PermissionAccess;
    protected $ManagerList;
    protected $SchoolProfile;
    protected $SchoolCounterUpdate;
    protected $Logout;
    protected $ForgetPassword;
    protected $ResetPassword;
    protected $PasswordChange;
    protected $MasterPasswordUpdate;
    protected $MasterLogin;

    public function __construct(
        RedirectToGoogle $RedirectToGoogle,
        HandleGoogleCallback $HandleGoogleCallback,
        Login $Login,
        LoginV1 $LoginV1,
        LoginV2 $LoginV2,
        User $User,
        PermissionAccess $PermissionAccess,
        ManagerList $ManagerList,
        SchoolProfile $SchoolProfile,
        SchoolCounterUpdate $SchoolCounterUpdate,
        Logout $Logout,
        ForgetPassword $ForgetPassword,
        ResetPassword $ResetPassword,
        PasswordChange $PasswordChange,
        MasterPasswordUpdate $MasterPasswordUpdate,
        MasterLogin $MasterLogin
    ) {
        $this->RedirectToGoogle = $RedirectToGoogle;
        $this->HandleGoogleCallback = $HandleGoogleCallback;
        $this->Login = $Login;
        $this->LoginV1 = $LoginV1;
        $this->LoginV2 = $LoginV2;
        $this->User = $User;
        $this->PermissionAccess = $PermissionAccess;
        $this->ManagerList = $ManagerList;
        $this->SchoolProfile = $SchoolProfile;
        $this->SchoolCounterUpdate = $SchoolCounterUpdate;
        $this->Logout = $Logout;
        $this->ForgetPassword = $ForgetPassword;
        $this->ResetPassword = $ResetPassword;
        $this->PasswordChange = $PasswordChange;
        $this->MasterPasswordUpdate = $MasterPasswordUpdate;
        $this->MasterLogin = $MasterLogin;
    }

    public function redirectToGoogle()
    {
        return $this->RedirectToGoogle->handle();
    }

    public function handleGoogleCallback()
    {
        return $this->HandleGoogleCallback->handle();
    }

    public function login(Request $request)
    {
        return $this->Login->handle($request);
    }

    public function login_v1(Request $request)
    {
        return $this->LoginV1->handle($request);
    }

    public function login_v2(Request $request)
    {
        return $this->LoginV2->handle($request);
    }

    public function master_login(Request $request)
    {
        return $this->MasterLogin->handle($request);
    }

    public function user(Request $request)
    {
        return $this->User->handle($request);
    }

    public function permission_access(Request $request)
    {
        return $this->PermissionAccess->handle($request);
    }

    public function manager_list(Request $request)
    {
        return $this->ManagerList->handle($request);
    }

    public function school_profile(Request $request, $school_username)
    {
        return $this->SchoolProfile->handle($request, $school_username);
    }

    public function school_counter_update(Request $request, $school_username)
    {
        return $this->SchoolCounterUpdate->handle($request, $school_username);
    }

    public function logout(Request $request)
    {
        return $this->Logout->handle($request);
    }

    public function forget_password(Request $request)
    {
        return $this->ForgetPassword->handle($request);
    }

    public function reset_password(Request $request)
    {
        return $this->ResetPassword->handle($request);
    }

    public function password_change(Request $request)
    {
        return $this->PasswordChange->handle($request);
    }

    public function master_password_update(Request $request)
    {
        return $this->MasterPasswordUpdate->handle($request);
    }
}
