<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Room extends Model
{
    protected $fillable = [
        'code', 'name', 'floor', 'type', 'capacity', 'equipment', 'description',
        'photo_path', 'panorama_path', 'map_x', 'map_y', 'is_reservable',
    ];

    protected $casts = ['is_reservable' => 'boolean'];

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /** 教室照片網址；檔案不存在時回傳 null */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->resolveImageUrl($this->photo_path);
    }

    /** 360 全景照片網址；檔案不存在時回傳 null（列表、管理頁、詳細頁都用這個判斷） */
    public function getPanoramaUrlAttribute(): ?string
    {
        return $this->resolveImageUrl($this->panorama_path);
    }

    /**
     * 圖片有兩種來源：
     * - 隨專案提交的圖片：images/... （放在 public/ 底下）
     * - 管理員上傳的圖片：panoramas/... （放在 storage/app/public，需 php artisan storage:link）
     */
    protected function resolveImageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'images/')) {
            return file_exists(public_path($path)) ? asset($path) : null;
        }

        return Storage::disk('public')->exists($path) ? asset('storage/' . $path) : null;
    }
}
