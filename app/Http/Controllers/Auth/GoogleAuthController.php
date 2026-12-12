<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * 共用功能：使用 Google 帳號註冊與登入。註冊新帳號只能走這裡。
 * 新帳號要先選身分，管理員審核通過後才能登入。
 */
class GoogleAuthController extends Controller
{
    /** 把使用者送到 Google 的登入頁 */
    public function redirect()
    {
        $this->ensureEnabled();

        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    /** Google 登入完成後回到這裡 */
    public function callback(Request $request)
    {
        $this->ensureEnabled();

        if (! $request->query('code')) {
            return $this->fail('Google 登入失敗或已取消，請再試一次');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $this->fail('無法向 Google 確認身分，請再試一次');
        }

        if (! $google->getId() || ! $google->getEmail() || empty($google->getRaw()['email_verified'])) {
            return $this->fail('這個 Google 帳號的 Email 尚未驗證，無法使用');
        }

        $email = Str::lower($google->getEmail());

        $user = User::where('google_id', $google->getId())->first()
            ?? $this->linkByEmail($email, $google->getId());

        if ($user) {
            return $this->login($request, $user);
        }

        // 這個 Email 已經綁了另一個 Google 帳號
        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            return $this->fail('這個 Email 已經綁定其他 Google 帳號');
        }

        // 第一次使用：先請使用者選身分，再建立帳號
        $request->session()->put('google_profile', [
            'google_id' => $google->getId(),
            'email' => $email,
            'name' => $google->getName() ?: $email,
        ]);

        return redirect()->route('auth.google.register');
    }

    public function showRegister(Request $request)
    {
        $profile = $request->session()->get('google_profile');

        if (! $profile) {
            return redirect()->route('register');
        }

        return view('auth.google-register', compact('profile'));
    }

    public function register(Request $request)
    {
        // 沒有經過 Google 驗證就沒有這筆資料，不能註冊
        $profile = $request->session()->get('google_profile');

        if (! $profile) {
            return redirect()->route('register');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // 8 到 15 個數字，可含開頭的 +、空格、-、括號、#（分機）
            'phone' => ['required', 'string', 'max:30', 'regex:/^(?=(?:\D*\d){8,15}\D*$)\+?[\d\- ()#]+$/'],
            'role' => ['required', Rule::in(['teacher', 'user'])], // 不能自己註冊成管理員
        ], [
            'phone.required' => '請填寫電話號碼。',
            'phone.max' => '電話號碼太長了。',
            'phone.regex' => '電話號碼格式不正確，例如 0912-345-678 或 049-2910960。',
        ]);

        $request->session()->forget('google_profile');

        if (User::where('email', $profile['email'])->orWhere('google_id', $profile['google_id'])->exists()) {
            return $this->fail('這個帳號已經註冊過了，請直接登入');
        }

        $user = new User($data + [
            'email' => $profile['email'],
            'google_id' => $profile['google_id'],
            'status' => 'pending',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return redirect()->route('login')
            ->with('status', '註冊成功，請等待管理員審核通過後再登入。');
    }

    /** 同一個 Email 已經有帳號（以前用密碼註冊的）：把 Google 帳號綁上去 */
    private function linkByEmail(string $email, string $googleId): ?User
    {
        $user = User::whereRaw('lower(email) = ?', [$email])->whereNull('google_id')->first();

        if (! $user) {
            return null;
        }

        // 以前的註冊沒有驗證 Email，可能是別人先用這個信箱註冊的，
        // 所以綁定時讓原本的密碼失效，之後只能用 Google 登入
        if (! $user->email_verified_at) {
            $user->forceFill(['password' => null, 'remember_token' => null, 'email_verified_at' => now()]);
        }

        $user->forceFill(['google_id' => $googleId])->save();

        return $user;
    }

    private function login(Request $request, User $user)
    {
        if (! $user->isApproved()) {
            return $this->fail($user->status === 'rejected' ? '你的帳號申請已被退回' : '你的帳號尚未通過審核');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function fail(string $message)
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('services.google.client_id') && config('services.google.client_secret'), 404);
    }
}
