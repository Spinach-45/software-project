<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * 共用功能：註冊被退回的人看到退回原因，修改資料後重新送出申請（回到待審核）。
 * 用密碼或 Google 登入確認是本人後才會進來；被封鎖的帳號不能重新申請。
 */
class ReapplyController extends Controller
{
    private const SESSION_KEY = 'reapply_user_id';

    /** 登入時確認身分後呼叫：記住是誰，帶到重新申請頁 */
    public static function start(Request $request, User $user)
    {
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $user->id);

        return redirect()->route('reapply');
    }

    public function show(Request $request)
    {
        $user = $this->applicant($request);

        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.reapply', compact('user'));
    }

    public function store(Request $request)
    {
        $user = $this->applicant($request);

        if (! $user) {
            return redirect()->route('login')
                ->withErrors(['email' => '請重新登入後再送出申請']);
        }

        $data = $request->validate(User::PROFILE_RULES, User::PROFILE_MESSAGES);

        $user->update($data + [
            'status' => 'pending',
            'rejection_reason' => null,
            'reapplied_at' => now(),
        ]);

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('login')
            ->with('status', '已重新送出申請，請等待管理員審核通過後再登入。');
    }

    /** 目前在重新申請的帳號；狀態已經不是退回（例如被封鎖）就不能再申請 */
    private function applicant(Request $request): ?User
    {
        $user = User::find($request->session()->get(self::SESSION_KEY));

        if (! $user || ! $user->isRejected()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $user;
    }
}
