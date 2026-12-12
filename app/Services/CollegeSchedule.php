<?php

namespace App\Services;

use App\Http\Controllers\Spaces\SpaceController;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 讀取管院「教室排課檢視」的公開課表（唯讀）。
 * https://cmncnu1112.github.io/ncnu-cm-systems/classroom/desktop.html
 *
 * 只留下日期、時間、教室、名稱、使用類別；承辦人等個人資料不保存。
 */
class CollegeSchedule
{
    /** 房號不是數字的教室 */
    private const ALIASES = ['默契咖啡' => '352'];

    /**
     * 某一天的課表，讀不到時回傳 null。一次抓一整週並快取 30 分鐘。
     *
     * @return array<int, array{code: string, start: string, end: string, title: string, type: string}>|null
     */
    public function forDate(Carbon $date): ?array
    {
        // 網址設成空字串代表停用（自動化測試用）
        if (!config('services.college_schedule.url')) {
            return [];
        }

        $week = $this->week($date->copy()->startOfWeek());

        if ($week === null) {
            return null;
        }

        return array_values(array_filter($week, fn (array $e) => $e['date'] === $date->toDateString()));
    }

    /**
     * 某間教室在指定時段和管院課表衝突的說明文字，讀不到課表時回傳 null。
     *
     * @return Collection<int, string>|null
     */
    public function conflicts(Room $room, string $date, string $start, string $end): ?Collection
    {
        $events = $this->forDate(Carbon::parse($date));

        if ($events === null) {
            return null;
        }

        $code = SpaceController::planCode($room->code);

        return collect($events)
            ->filter(fn (array $e) => $e['code'] === $code && Reservation::overlaps($e['start'], $e['end'], $start, $end))
            ->map(fn (array $e) => '管院課表「' . $e['title'] . '」（' . Reservation::hhmm($e['start']) . '–' . Reservation::hhmm($e['end']) . '）')
            ->values();
    }

    private function week(Carbon $monday): ?array
    {
        $key = 'college-schedule:' . $monday->toDateString();
        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached === 'failed' ? null : $cached;
        }

        try {
            $events = $this->fetch($monday, $monday->copy()->addDays(6));
            Cache::put($key, $events, now()->addMinutes(30));

            return $events;
        } catch (Throwable $e) {
            report($e);
            // 失敗也記 2 分鐘，避免管院系統掛掉時每次開頁面都要等
            Cache::put($key, 'failed', now()->addMinutes(2));

            return null;
        }
    }

    private function fetch(Carbon $from, Carbon $to): array
    {
        $body = json_encode([
            'fn' => 'getCoursesByRange',
            'args' => [$from->toDateString(), $to->toDateString()],
            'token' => '',
        ]);

        $result = Http::timeout(20)
            ->withBody($body, 'text/plain;charset=utf-8')
            ->post(config('services.college_schedule.url'))
            ->throw()
            ->json();

        if (!($result['ok'] ?? false) || !is_array($result['data'] ?? null)) {
            throw new \RuntimeException('管院課表回傳格式不符');
        }

        $events = [];
        foreach ($result['data'] as $row) {
            $code = self::roomCode((string) ($row['classroom'] ?? ''));

            if ($code === null || empty($row['date']) || empty($row['startTime']) || empty($row['endTime'])) {
                continue;
            }

            $events[] = [
                'date' => $row['date'],
                'code' => $code,
                'start' => $row['startTime'],
                'end' => $row['endTime'],
                'title' => (string) ($row['title'] ?? ''),
                'type' => (string) ($row['useType'] ?? ''),
            ];
        }

        return $events;
    }

    /** 管院的教室名稱轉成房號：R228 → 228、R255會議室 → 255、B11 → B11；沒有房號的回傳 null */
    public static function roomCode(string $classroom): ?string
    {
        if (isset(self::ALIASES[$classroom])) {
            return self::ALIASES[$classroom];
        }

        return preg_match('/^R?(B?\d{2,4}(?:-\d)?)/u', trim($classroom), $m)
            ? SpaceController::planCode($m[1])
            : null;
    }
}
