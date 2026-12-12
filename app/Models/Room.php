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
