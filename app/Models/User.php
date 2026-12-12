<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'status', 'google_id', 'rejection_reason'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['admin' => '管理員', 'teacher' => '老師', 'user' => '一般使用者'];
    public const STATUSES = ['pending' => '待審核', 'approved' => '已通過', 'rejected' => '已退回'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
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

    /** 登入被擋時顯示的訊息（退回時附上原因） */
    public function blockedMessage(): string
    {
        if ($this->status !== 'rejected') {
            return '你的帳號尚未通過審核';
        }

        return '你的帳號申請已被退回'.($this->rejection_reason ? '，原因：'.$this->rejection_reason : '');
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
