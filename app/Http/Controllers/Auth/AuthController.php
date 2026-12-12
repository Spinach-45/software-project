<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * 共用功能：密碼登入、登出。三個模組共用同一套帳號。
 * 註冊只能透過 Google（見 GoogleAuthController）。
 */
class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function showLogin(Request $request)
    {
        // 直接點右上角「登入」時，清掉之前被擋下時記住的頁面，登入後回首頁
        if (! $request->has('from')) {
            $request->session()->forget('url.intended');
        }

        return view('auth.login', ['from' => $request->query('from')]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => '帳號或密碼錯誤'])->onlyInput('email');
        }

        if (! Auth::user()->isApproved()) {
            $user = Auth::user();
            Auth::logout();

            // 被退回的人：密碼正確代表是本人，帶到重新申請頁
            if ($user->isRejected()) {
                return ReapplyController::start($request, $user);
            }

            $message = $user->blockedMessage();

            return back()->withErrors(['email' => $message])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
