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

        return view('admin.users.index', compact('pending', 'others', 'keyword', 'role'));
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
        $newlyRejected = $request->input('status') === 'rejected' && $user->status !== 'rejected';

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

        $user->update($data);

        $notice = $newlyRejected ? $this->notifyRejected($user) : '';

        return back()->with('status', "已更新 {$user->name} 的帳號{$notice}");
    }

    /** 寄退回通知信；沒設定寄信或寄送失敗都不影響退回本身，只記錄下來 */
    private function notifyRejected(User $user): string
    {
        if (! self::mailConfigured()) {
            Log::info('尚未設定寄信，略過退回通知信', ['user_id' => $user->id]);

            return '（尚未設定寄信，沒有寄出通知信）';
        }

        try {
            Mail::to($user)->send(new AccountRejected($user));
        } catch (Throwable $e) {
            report($e);

            return '，但通知信寄送失敗，請另行通知對方';
        }

        return '，已寄信通知對方';
    }

    /** 有沒有設定真的能寄出去的寄信方式 */
    public static function mailConfigured(): bool
    {
        return match (config('mail.default')) {
            'log', null, '' => false,
            'gmail' => filled(config('services.gmail.client_id'))
                && filled(config('services.gmail.client_secret'))
                && filled(config('services.gmail.refresh_token')),
            'smtp' => filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password')),
            default => true,
        };
    }
}
