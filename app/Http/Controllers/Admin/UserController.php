<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(User::STATUSES))],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ]);

        if ($user->is($request->user()) && ($data['role'] !== 'admin' || $data['status'] !== 'approved')) {
            return back()->withErrors(['user' => '不能移除自己的管理員權限']);
        }

        $user->update($data);

        return back()->with('status', "已更新 {$user->name} 的帳號");
    }
}
