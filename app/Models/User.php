<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'status', 'google_id', 'rejection_reason', 'reapplied_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['admin' => '管理員', 'teacher' => '老師', 'user' => '一般使用者'];
    public const STATUSES = ['pending' => '待審核', 'approved' => '已通過', 'rejected' => '已退回', 'blocked' => '已封鎖'];

    /** 註冊和重新申請共用的欄位驗證 */
    public const PROFILE_RULES = [
        'name' => ['required', 'string', 'max:255'],
        // 8 到 15 個數字，可含開頭的 +、空格、-、括號、#（分機）
        'phone' => ['required', 'string', 'max:30', 'regex:/^(?=(?:\D*\d){8,15}\D*$)\+?[\d\- ()#]+$/'],
        'role' => ['required', 'in:teacher,user'], // 不能自己註冊成管理員
    ];

    public const PROFILE_MESSAGES = [
        'phone.required' => '請填寫電話號碼。',
        'phone.max' => '電話號碼太長了。',
        'phone.regex' => '電話號碼格式不正確，例如 0912-345-678 或 049-2910960。',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'reapplied_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isBlocked(): bool
    {
        return $this->status === 'blocked';
    }

    /** 登入被擋時顯示的訊息（退回時附上原因） */
    public function blockedMessage(): string
    {
        return match ($this->status) {
            'blocked' => '這個帳號已被管理員封鎖，無法登入或重新申請',
            'rejected' => '你的帳號申請已被退回'.($this->rejection_reason ? '，原因：'.$this->rejection_reason : ''),
            default => '你的帳號尚未通過審核，請等待管理員審核',
        };
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }
}
