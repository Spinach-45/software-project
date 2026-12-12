<?php

namespace App\Http\Controllers\Courses;

use App\Models\Course;
use App\Models\Room;
use App\Services\CollegeSchedule;
use Illuminate\Validation\ValidationException;

/** 排課不能撞到管院課表（新增、修改、拖拉移動都要檢查） */
trait ChecksCollegeSchedule
{
    /**
     * 撞課表就丟出驗證錯誤。回傳要接在成功訊息後面的提醒（課表讀不到時）。
     * 教室、日期、時間都沒改時不檢查，才能單純修改名稱或備註。
     *
     * @param  array{date: string, start_time: string, end_time: string}  $data
     */
    private function ensureNoCollegeConflict(?int $roomId, array $data, string $errorKey, ?Course $current = null): string
    {
        if (! $roomId) {
            return '';
        }

        if ($current
            && $current->room_id === $roomId
            && $current->date->toDateString() === $data['date']
            && substr($current->start_time, 0, 5) === $data['start_time']
            && substr($current->end_time, 0, 5) === $data['end_time']) {
            return '';
        }

        $conflicts = app(CollegeSchedule::class)
            ->conflicts(Room::findOrFail($roomId), $data['date'], $data['start_time'], $data['end_time']);

        if ($conflicts === null) {
            return '（管院課表暫時讀不到，請自行確認沒有衝堂。）';
        }

        if ($conflicts->isNotEmpty()) {
            throw ValidationException::withMessages([
                $errorKey => '這個時段和'.$conflicts->join('、').'衝突，請調整課程時間或教室。',
            ]);
        }

        return '';
    }
}
