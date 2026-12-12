<?php

namespace Database\Seeders;

use App\Http\Controllers\Spaces\SpaceController;
use App\Models\Room;
use Illuminate\Database\Seeder;

/**
 * 匯入管院可借用教室、資管系教室與實驗室。
 *
 * 資料來源（2026-12-12）：
 * - 管院教室排課檢視 https://cmncnu1112.github.io/ncnu-cm-systems/classroom/desktop.html
 * - 資管系教室預約系統 https://newroom.im.ncnu.edu.tw/
 * - 資管系實驗室簡介 https://www.im.ncnu.edu.tw/學術研究-實驗室簡介/
 *
 * 只新增資料庫裡沒有的教室（115 和 M115 視為同一間），已有的教室資料與全景照片不動，
 * 例外是 268 的容納人數依管院資料改為 270。可以重複執行。
 */
class CollegeRoomSeeder extends Seeder
{
    /** 可借用：[房號, 名稱, 樓層, 類型, 容納人數] */
    private const BORROWABLE = [
        // 管院
        ['MB11', '袁頌西講堂', 'B1', '講堂', 100],
        ['MB15', '未來教室', 'B1', '一般教室', 40],
        ['M112', '一般教室 112', '1F', '一般教室', 50],
        ['M115', '一般教室 115', '1F', '一般教室', 50],
        ['M213', '一般教室 213', '2F', '一般教室', 50],
        ['M215', '一般教室 215', '2F', '一般教室', 100],
        ['M226', '一般教室 226', '2F', '一般教室', 80],
        ['M228', '一般教室 228', '2F', '一般教室', 80],
        ['M241', '一般教室 241', '2F', '一般教室', 100],
        ['M255', '會議室 255', '2F', '會議室', 30],
        ['M260', '會議室 260', '2F', '會議室', 120],
        ['M268', '會議廳 268', '2F', '會議廳', 270],
        ['M312', '一般教室 312', '3F', '一般教室', 40],
        ['M352', '默契咖啡', '3F', '其他', 40],
        ['M371', '會議廳 371', '3F', '會議廳', 250],
        ['M427', '一般教室 427', '4F', '一般教室', 40],
        ['M443', '一般教室 443', '4F', '一般教室', 50],
        ['M457', '一般教室 457', '4F', '一般教室', 60],
        // 資管系
        ['M203', '一般教室 203（資管系）', '2F', '一般教室', 40],
        ['M204', '一般教室 204（資管系）', '2F', '一般教室', 40],
        ['M441', '研討室 441（資管系）', '4F', '研討室', 10],
        ['M451', '研討室 451（資管系）', '4F', '研討室', 12],
    ];

    /** 資管系實驗室，不開放借用：[房號, 名稱, 樓層] */
    private const LABS = [
        // 系網寫 B24，管院平面圖寫 B13，依平面圖
        ['MB13', '前瞻網路與系統管理實驗室、物聯網安全與食安研究室', 'B1'],
        ['M103', '系統思考與創新實驗室', '1F'],
        ['M104', '資料分析實驗室', '1F'],
        ['M106', '人工智慧與物聯網實驗室、人工智慧與智慧型系統實驗室', '1F'],
        ['M107', '智慧型資訊系統與管理實驗室', '1F'],
        ['M135', '計算機系統實驗室、電子化企業實驗室', '1F'],
        ['M136', '資訊科技與組織經濟實驗室', '1F'],
        ['M304', '知識管理研究中心', '3F'],
    ];

    public function run(): void
    {
        $existing = Room::all()->keyBy(fn (Room $room) => SpaceController::planCode($room->code));

        $rows = collect(self::BORROWABLE)
            ->map(fn (array $r) => [
                'code' => $r[0], 'name' => $r[1], 'floor' => $r[2], 'type' => $r[3],
                'capacity' => $r[4], 'is_reservable' => true,
            ])
            ->concat(collect(self::LABS)->map(fn (array $r) => [
                'code' => $r[0], 'name' => $r[1], 'floor' => $r[2], 'type' => '實驗室',
                'capacity' => null, 'is_reservable' => false,
            ]));

        foreach ($rows as $row) {
            if (! $existing->has(SpaceController::planCode($row['code']))) {
                Room::create($row);
            }
        }

        $existing->get('268')?->update(['capacity' => 270]);
    }
}
