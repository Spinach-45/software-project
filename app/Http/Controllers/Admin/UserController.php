<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AccountRejected;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * 共用功能：管理員審核帳號、調整角色
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $keyword = trim((string) $request->string('q'));
        $role = (string) $request->string('role');
        $role = array_key_exists($role, User::ROLES) ? $role : '';

        $search = fn () => User::query()
            ->when($role !== '', fn (Builder $query) => $query->where('role', $role))
            ->when($keyword !== '', fn (Builder $query) => $this->matchKeyword($query, $keyword));

        $pending = $search()->where('status', 'pending')->orderBy('created_at')->get();
        $others = $search()->where('status', '!=', 'pending')->orderBy('name')->get();

        $mailProblem = self::mailProblem();

        return view('admin.users.index', compact('pending', 'others', 'keyword', 'role', 'mailProblem'));
    }

    /** 姓名、Email、電話任一個包含關鍵字；不分大小寫，電話可以省略 - 和空格 */
    private function matchKeyword(Builder $query, string $keyword): void
    {
        // % 和 _ 當一般文字比對
        $like = fn (string $text) => '%' . strtr(mb_strtolower($text), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $digits = str_replace(['-', ' '], '', $keyword);

        $query->where(function (Builder $query) use ($like, $keyword, $digits) {
            $query->whereRaw("lower(name) like ? escape '!'", [$like($keyword)])
                ->orWhereRaw("lower(email) like ? escape '!'", [$like($keyword)]);

            if ($digits !== '') {
                $query->orWhereRaw("replace(replace(phone, '-', ''), ' ', '') like ? escape '!'", [$like($digits)]);
            }
        });
    }

    public function update(Request $request, User $user)
    {
        $newlyRejected = $request->input('status') === 'rejected' && ! $user->isRejected();

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(User::STATUSES))],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'rejection_reason' => [Rule::requiredIf($newlyRejected), 'nullable', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => '退回帳號時請填寫退回原因，系統會寄信通知對方。',
            'rejection_reason.max' => '退回原因不可超過 500 個字。',
        ]);

        if ($user->is($request->user()) && ($data['role'] !== 'admin' || $data['status'] !== 'approved')) {
            return back()->withErrors(['user' => '不能移除自己的管理員權限']);
        }

        // 只有退回狀態保留原因；改回其他狀態就清掉。已退回的帳號沒填新原因時沿用舊的
        $reason = trim((string) ($data['rejection_reason'] ?? ''));
        $data['rejection_reason'] = $data['status'] === 'rejected'
            ? ($reason !== '' ? $reason : $user->rejection_reason)
            : null;

        // 已退回的帳號改了退回原因，也重寄一次通知信（之前沒收到信時可以用這個補寄）
        $reasonChanged = $user->isRejected() && $data['status'] === 'rejected'
            && $data['rejection_reason'] !== $user->rejection_reason;

        $user->update($data);

        $notice = ($newlyRejected || $reasonChanged) ? $this->notifyRejected($user) : '';

        return back()->with('status', "已更新 {$user->name} 的帳號{$notice}");
    }

    /** 寄一封測試信到管理員自己的信箱，確認寄信設定正確 */
    public function mailTest(Request $request)
    {
        if ($problem = self::mailProblem()) {
            return back()->withErrors(['mail' => "無法寄測試信：{$problem}"]);
        }

        // 測試信寄到管理員填的信箱；沒填就寄到自己的帳號 Email（範例帳號 admin@example.com 是收不到信的）
        $to = trim((string) $request->input('to')) ?: $request->user()->email;

        validator(['to' => $to], ['to' => ['required', 'email']], [
            'to.email' => '測試信的收件信箱格式不正確。',
        ])->validate();

        try {
            Mail::raw("這是「".config('app.name')."」的寄信測試。收到這封信代表退回通知信可以正常寄出。", function ($message) use ($to) {
                $message->to($to)->subject('【'.config('app.name').'】寄信測試');
            });
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['mail' => '測試信寄送失敗：'.self::describeFailure($e)]);
        }

        return back()->with('status', "已寄出測試信到 {$to}，請到信箱（含垃圾郵件）確認");
    }

    /** 寄退回通知信；沒設定寄信或寄送失敗都不影響退回本身，只記錄下來 */
    private function notifyRejected(User $user): string
    {
        if ($problem = self::mailProblem()) {
            Log::warning('寄信設定不完整，略過退回通知信', ['user_id' => $user->id, 'problem' => $problem]);

            return "（沒有寄出通知信：{$problem}）";
        }

        try {
            Mail::to($user)->send(new AccountRejected($user));
        } catch (Throwable $e) {
            report($e);

            return '，但通知信寄送失敗（'.self::describeFailure($e).'），請另行通知對方';
        }

        return "，已寄退回通知信到 {$user->email}";
    }

    /** 寄信設定缺了什麼；設定完整時回傳 null */
    public static function mailProblem(): ?string
    {
        $missing = fn (array $vars) => '伺服器尚未設定 '.implode('、', $vars).'，設定方式見 docs/寄信設定.md';

        return match (config('mail.default')) {
            'log', null, '' => '伺服器的 MAIL_MAILER 是 log（只寫進記錄檔，不會真的寄出）',
            'gmail' => ($vars = array_keys(array_filter([
                'GOOGLE_CLIENT_ID' => blank(config('services.gmail.client_id')),
                'GOOGLE_CLIENT_SECRET' => blank(config('services.gmail.client_secret')),
                'GMAIL_REFRESH_TOKEN' => blank(config('services.gmail.refresh_token')),
            ]))) ? $missing($vars) : null,
            'smtp' => blank(config('mail.mailers.smtp.username')) || blank(config('mail.mailers.smtp.password'))
                ? $missing(['MAIL_USERNAME', 'MAIL_PASSWORD']) : null,
            default => null,
        };
    }

    /** 把寄信失敗的原因整理成管理員看得懂的一句話 */
    private static function describeFailure(Throwable $e): string
    {
        $text = $e->getMessage();

        return match (true) {
            str_contains($text, 'invalid_grant') => 'GMAIL_REFRESH_TOKEN 已失效或不正確，請照 docs/寄信設定.md 重新產生（OAuth 同意畫面要是「正式版」，否則 7 天就失效）',
            str_contains($text, 'invalid_client') => 'GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET 和產生 refresh token 用的不是同一組',
            str_contains($text, 'unauthorized_client') => 'refresh token 不是用這組 OAuth 用戶端產生的',
            str_contains($text, 'insufficient') || str_contains($text, 'ACCESS_TOKEN_SCOPE_INSUFFICIENT') => 'refresh token 沒有 gmail.send 權限，產生時範圍要填 https://www.googleapis.com/auth/gmail.send',
            str_contains($text, 'has not been used') || str_contains($text, 'SERVICE_DISABLED') => 'Google Cloud 專案還沒啟用 Gmail API',
            default => mb_strimwidth(preg_replace('/\s+/', ' ', $text), 0, 160, '…'),
        };
    }
}
