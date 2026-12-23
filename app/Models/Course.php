<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Course extends Model
{
    protected $fillable = ['name', 'teacher_id', 'room_id', 'date', 'start_time', 'end_time', 'note'];

    protected $casts = ['date' => 'date'];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * 衝突時給其他老師看的聯絡資訊，只含姓名、email、電話；還沒指派老師就回傳 null。
     *
     * @return array{name: string, email: string, phone: ?string}|null
     */
    public function teacherContact(): ?array
    {
        return $this->teacher?->only(['name', 'email', 'phone']);
    }
}
