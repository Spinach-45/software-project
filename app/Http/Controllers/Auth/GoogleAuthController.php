<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * 共用功能：使用 Google 帳號註冊與登入（OAuth 2.0）。
 * 沒有設定 GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET 時，這個功能整個關閉。
 * 和一般註冊一樣，新帳號要管理員審核通過後才能登入。
 */
class GoogleAuthController extends Controller
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    /** 把使用者送到 Google 的登入頁 */
    public function redirect(Request $request)
    {
        $this->ensureEnabled();

        // state 用來確認回來的請求是我們自己發起的（防 CSRF）
        $state = Str::random(40);
        $request->session()->put('google_state', $state);

        return redirect()->away(self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => route('auth.google.callback'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    /** Google 登入完成後回到這裡 */
    public function callback(Request $request)
    {
        $this->ensureEnabled();

        $state = $request->session()->pull('google_state');

        if (! $state || ! hash_equals($state, (string) $request->query('state')) || ! $request->query('code')) {
            return $this->fail('Google 登入失敗或已取消，請再試一次');
        }

        try {
            $token = Http::asForm()->post(self::TOKEN_URL, [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => route('auth.google.callback'),
                'grant_type' => 'authorization_code',
                'code' => $request->query('code'),
            ])->throw()->json('access_token');

            $profile = Http::withToken($token)->get(self::USERINFO_URL)->throw()->json();
        } catch (RequestException|ConnectionException $e) {
            report($e);

            return $this->fail('無法向 Google 確認身分，請稍後再試');
        }

        if (empty($profile['sub']) || empty($profile['email']) || empty($profile['email_verified'])) {
            return $this->fail('這個 Google 帳號的 Email 尚未驗證，無法使用');
        }

        $user = User::where('google_id', $profile['sub'])->first()
            ?? $this->linkByEmail($profile['email'], $profile['sub']);

        if ($user) {
            return $this->login($request, $user);
        }

        // 第一次使用：先請他選身分，再建立帳號
        $request->session()->put('google_profile', [
            'google_id' => $profile['sub'],
            'email' => $profile['email'],
            'name' => $profile['name'] ?? $profile['email'],
        ]);

        return redirect()->route('auth.google.register');
    }

    public function showRegister(Request $request)
    {
        $this->ensureEnabled();

        $profile = $request->session()->get('google_profile');

        if (! $profile) {
            return redirect()->route('register');
        }

        return view('auth.google-register', compact('profile'));
    }

    public function register(Request $request)
    {
        $this->ensureEnabled();

        $profile = $request->session()->get('google_profile');

        if (! $profile) {
            return redirect()->route('register');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(['teacher', 'user'])], // 不能自己註冊成管理員
        ]);

        if (User::where('email', $profile['email'])->orWhere('google_id', $profile['google_id'])->exists()) {
            $request->session()->forget('google_profile');

            return $this->fail('這個帳號已經註冊過了，請直接登入');
        }

        $user = new User($data + [
            'email' => $profile['email'],
            'google_id' => $profile['google_id'],
            'status' => 'pending',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $request->session()->forget('google_profile');

        return redirect()->route('login')
            ->with('status', '註冊成功，請等待管理員審核通過後再登入。');
    }

    /** 同一個 Email 已經用密碼註冊過：把 Google 帳號綁上去 */
    private function linkByEmail(string $email, string $googleId): ?User
    {
        $user = User::whereRaw('lower(email) = ?', [Str::lower($email)])->whereNull('google_id')->first();

        if (! $user) {
            return null;
        }

        // 一般註冊沒有驗證 Email，可能是別人先用這個信箱註冊的，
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
