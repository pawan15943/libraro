<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminLoginService;
use Illuminate\Http\Request;

/** Second step of the admin login: the code from the authenticator app. */
class AdminCodeController extends Controller
{
    public function __construct(private AdminLoginService $login)
    {
        $this->middleware('guest');
    }

    public function show(Request $request)
    {
        return $this->login->pendingUser($request) ? view('auth.login_code') : redirect()->route('login.administrator');
    }

    public function store(Request $request)
    {
        return $this->login->attemptCode($request);
    }
}
