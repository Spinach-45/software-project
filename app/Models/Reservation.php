<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class Reservation extends Model
{
    public const STATUSES = [
        'pending' => '待審核',
        'approved' => '已通過',
        'rejected' => '已退件',
        'checked_out' => '已領用',
        'returned' => '已歸還',
        'cancelled' => '已取消',
    ];

    /** 會佔用教室與物品的狀態。待審核不算，等管理員核准時再檢查一次。 */
    public const OCCUPYING = ['approved', 'checked_out', 'returned'];

    /** 可預約的時間範圍（週表也用這個範圍畫） */
    public const OPEN_HOUR = 8;

    public const CLOSE_HOUR = 22;

    protected $fillable = [
        'user_id', 'room_id', 'date', 'start_time', 'end_time', 'purpose', 'status',
        'review_note', 'reviewed_by', 'reviewed_at', 'checked_out_at', 'returned_at',
    ];

    protected $casts = [
        'date' => 'date',
        'reviewed_at' => 'datetime',
        'checked_out_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)->withPivot('quantity');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** 待審核的可以取消；已通過的要在開始時間之前 */
    public function canCancel(): bool
    {
        if ($this->status === 'pending') {
            return true;
        }

        return $this->status === 'approved'
            && $this->date->copy()->setTimeFromTimeString($this->start_time)->isFuture();
    }

    /** 把資料庫的時間（可能是 10:00 或 10:00:00）統一成 10:00 */
    public static function hhmm(?string $time): string
    {
        return substr((string) $time, 0, 5);
    }

    /** 兩段時間是否重疊（頭尾相接不算） */
    public static function overlaps(string $startA, string $endA, string $startB, string $endB): bool
    {
        return self::hhmm($startA) < self::hhmm($endB) && self::hhmm($startB) < self::hhmm($endA);
    }

    /**
     * 找出和指定時段衝突的已核准預約與課程，回傳說明文字。
     * 預約送出與管理員核准都用這個方法。
     *
     * @return Collection<int, string>
     */
    public static function roomConflicts(int $roomId, string $date, string $start, string $end, ?int $ignoreId = null): Collection
    {
        $reservations = self::query()
            ->where('room_id', $roomId)
            ->whereDate('date', $date)
            ->whereIn('status', self::OCCUPYING)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->get()
            ->filter(fn (self $r) => self::overlaps($r->start_time, $r->end_time, $start, $end))
            ->map(fn (self $r) => '已有核准的預約（'.self::hhmm($r->start_time).'–'.self::hhmm($r->end_time).'）');

        $courses = Course::query()
            ->where('room_id', $roomId)
            ->whereDate('date', $date)
            ->get()
            ->filter(fn (Course $c) => self::overlaps($c->start_time, $c->end_time, $start, $end))
            ->map(fn (Course $c) => '已排課程「'.$c->name.'」（'.self::hhmm($c->start_time).'–'.self::hhmm($c->end_time).'）');

        return $reservations->values()->concat($courses->values());
    }

    /**
     * 檢查物品數量：同時段已核准、已領用的數量加上這次申請，不能超過總數。
     *
     * @param  array<int, int>  $items  物品 id => 數量
     * @return Collection<int, string> 不足的物品說明
     */
    public static function itemShortages(array $items, string $date, string $start, string $end, ?int $ignoreId = null): Collection
    {
        if ($items === []) {
            return collect();
        }

        $inUse = self::query()
            ->whereDate('date', $date)
            ->whereIn('status', ['approved', 'checked_out'])
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->with('items')
            ->get()
            ->filter(fn (self $r) => self::overlaps($r->start_time, $r->end_time, $start, $end))
            ->flatMap(fn (self $r) => $r->items)
            ->groupBy('id')
            ->map(fn ($rows) => $rows->sum('pivot.quantity'));

        return Item::whereIn('id', array_keys($items))->get()
            ->map(function (Item $item) use ($items, $inUse) {
                $left = $item->quantity - ($inUse[$item->id] ?? 0);

                return $items[$item->id] > $left ? "「{$item->name}」這個時段只剩 {$left} 個" : null;
            })
            ->filter()
            ->values();
    }
}
