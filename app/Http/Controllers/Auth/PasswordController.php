<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * 共用功能：用密碼登入的帳號（管理員、測試帳號）修改自己的密碼。
 * 用 Google 登入的帳號沒有密碼，不能用這個頁面。
 */
class PasswordController extends Controller
{
    public function edit(Request $request)
    {
        abort_if($request->user()->google_id, 403, '這個帳號用 Google 登入，沒有密碼可以修改。');

        return view('auth.password');
    }

    public function update(Request $request)
    {
        $user = $request->user();
        abort_if($user->google_id, 403, '這個帳號用 Google 登入，沒有密碼可以修改。');

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => '目前的密碼不正確。',
            'password.different' => '新密碼不能和目前的密碼一樣。',
        ]);

        // 一併換掉 remember_token，之前「記住我」的登入就失效
        // （已經登入中的其他瀏覽器要等 session 過期才會登出）
        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', '密碼已修改。');
    }
}
