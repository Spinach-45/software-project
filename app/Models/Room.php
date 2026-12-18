<?php

namespace App\Models;

use App\Http\Controllers\Spaces\SpaceController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Room extends Model
{
    protected $fillable = [
        'code', 'name', 'floor', 'type', 'capacity', 'equipment', 'description',
        'panorama_path', 'map_x', 'map_y', 'is_reservable',
    ];

    protected $casts = ['is_reservable' => 'boolean'];

    /** 沒有自己的 360 全景時，先放這張示意圖 */
    public const PLACEHOLDER_PANORAMA = 'images/panoramas/201panorama.webp';

    /**
     * 教室設備的固定選項：管理員新增／編輯教室時只能從這裡勾選，不能自由輸入。
     * 項目取自 config/room_equipment.php 目前用到的所有設備；要加新設備就改這裡。
     */
    public const EQUIPMENT_OPTIONS = [
        '投影機', '投影螢幕', '布幕', '白板', '移動式白板',
        '智慧講桌', '資訊講桌', '有線麥克風', '無線麥克風', '擴大機',
        '無線網路', '冷氣', '冷氣與電扇', '咖啡機', '冰箱', '沙發',
    ];

    /**
     * 表單上可勾選的設備：固定選項，加上這間教室原本就有、但不在固定選項裡的舊資料
     * （保留下來，避免編輯時被悄悄刪掉）。
     */
    public static function equipmentChoices(?self $room = null): array
    {
        return array_values(array_unique(array_merge(
            self::EQUIPMENT_OPTIONS,
            $room ? $room->equipmentList() : [],
        )));
    }

    /** 把勾選的設備依選項順序排好，存成以「、」分隔的字串（沒勾就是 null） */
    public static function joinEquipment(array $selected, array $choices): ?string
    {
        $ordered = array_values(array_intersect($choices, $selected));

        return $ordered ? implode('、', $ordered) : null;
    }

    /** 設備欄位拆成一項一項（用「、」或逗號分隔） */
    public function equipmentList(): array
    {
        return preg_split('/\s*[、,，]\s*/u', trim((string) $this->equipment), -1, PREG_SPLIT_NO_EMPTY);
    }

    /** 教室照片的網址（public/images/rooms/{房號}-{序號}.webp） */
    public function photoUrls(): array
    {
        $code = SpaceController::planCode($this->code);

        if (! preg_match('/^B?\d{2,4}(-\d)?$/', $code)) {
            return [];
        }

        $urls = [];
        for ($i = 1; file_exists(public_path("images/rooms/{$code}-{$i}.webp")); $i++) {
            $urls[] = asset("images/rooms/{$code}-{$i}.webp");
        }

        return $urls;
    }

    /** 這間教室自己的 360 全景網址：管理員上傳的優先，其次是 public/images/panoramas/{房號數字}panorama.webp */
    public function ownPanoramaUrl(): ?string
    {
        if ($this->panorama_path && Storage::disk('public')->exists($this->panorama_path)) {
            return asset('storage/' . $this->panorama_path);
        }

        $number = preg_replace('/\D+/', '', (string) $this->code);
        $path = "images/panoramas/{$number}panorama.webp";

        return $number !== '' && file_exists(public_path($path)) ? asset($path) : null;
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
