<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * 測試資料。執行：php artisan migrate:fresh --seed
 * 所有測試帳號密碼都是 password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create(['name' => '管理員', 'email' => 'admin@example.com', 'password' => 'password', 'role' => 'admin', 'status' => 'approved']);
        $teacher = User::create(['name' => '王老師', 'email' => 'teacher@example.com', 'password' => 'password', 'role' => 'teacher', 'status' => 'approved']);
        $teacher2 = User::create(['name' => '李老師', 'email' => 'teacher2@example.com', 'password' => 'password', 'role' => 'teacher', 'status' => 'approved']);
        $student = User::create(['name' => '陳同學', 'email' => 'user@example.com', 'password' => 'password', 'role' => 'user', 'status' => 'approved']);
        User::create(['name' => '待審核同學', 'email' => 'pending@example.com', 'password' => 'password', 'role' => 'user', 'status' => 'pending']);

        // 管理學院真實教室資料，來源：國企系網站「教室空間」
        // https://www.ibs.ncnu.edu.tw/index.php/resources/space-classroom
        // 照片放在 public/images/rooms/，平面圖座標（map_x / map_y，百分比）對應 public/images/floorplans/
        $rooms = collect([
            ['code' => '管115', 'name' => '一般教室', 'floor' => '1F', 'type' => '一般教室', 'capacity' => 50, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：管理學院辦公室。需先向管院辦公室借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/115.jpg', 'map_x' => 65.7, 'map_y' => 66.7],
            ['code' => '管203', 'name' => '一般教室（資管系）', 'floor' => '2F', 'type' => '一般教室', 'capacity' => 40, 'equipment' => '白板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', 'description' => '管理單位：資管系辦公室。需先向資管系借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/203.jpg', 'map_x' => 55.9, 'map_y' => 50.7],
            ['code' => '管204', 'name' => '一般教室（資管系）', 'floor' => '2F', 'type' => '一般教室', 'capacity' => 40, 'equipment' => '白板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', 'description' => '管理單位：資管系辦公室。需先向資管系借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/204.jpg', 'map_x' => 51.0, 'map_y' => 50.7],
            ['code' => '管206', 'name' => '一般教室（國企系）', 'floor' => '2F', 'type' => '一般教室', 'capacity' => 40, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：國企系辦公室。需先向國企系辦借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/206.jpg', 'map_x' => 51.0, 'map_y' => 39.7],
            ['code' => '管207', 'name' => '一般教室（國企系）', 'floor' => '2F', 'type' => '一般教室', 'capacity' => 40, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：國企系辦公室。需先向國企系辦借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/207.jpg', 'map_x' => 55.9, 'map_y' => 39.7],
            ['code' => '管210', 'name' => '一般教室（經濟系）', 'floor' => '2F', 'type' => '一般教室', 'capacity' => 40, 'equipment' => '黑板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', 'description' => '管理單位：經濟系辦公室。需先向經濟系借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/210.jpg', 'map_x' => 65.7, 'map_y' => 39.7],
            ['code' => '管212', 'name' => '財金系教室', 'floor' => '2F', 'type' => '一般教室', 'capacity' => 40, 'equipment' => '投影機、投影螢幕、無線麥克風、數位講桌', 'description' => '管理單位：財金系辦公室。需先向財金系辦公室借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/212.jpg', 'map_x' => 65.7, 'map_y' => 50.7],
            ['code' => '管213', 'name' => '個案教室', 'floor' => '2F', 'type' => '個案教室', 'capacity' => 50, 'equipment' => '投影機、布幕、無線麥克風 1 支、擴大機', 'description' => '管理單位：管理學院辦公室。需先向管理學院辦公室借鑰匙。', 'photo_path' => 'images/rooms/213.jpg', 'map_x' => 65.7, 'map_y' => 58.7],
            ['code' => '管215', 'name' => '個案階梯教室', 'floor' => '2F', 'type' => '個案教室', 'capacity' => 100, 'equipment' => '投影機、布幕 2 個、資訊講桌、無線麥克風 2 支', 'description' => '管理單位：管理學院辦公室。需先向管理學院辦公室借鑰匙。', 'photo_path' => 'images/rooms/215.jpg', 'map_x' => 65.7, 'map_y' => 70.7],
            ['code' => '管217', 'name' => '財金系研討室', 'floor' => '2F', 'type' => '研討室', 'capacity' => 20, 'equipment' => '投影機、移動式白板', 'description' => '管理單位：財金系辦公室。需先向財金系辦公室借鑰匙，多為討論使用。', 'photo_path' => 'images/rooms/217.jpg', 'map_x' => 65.7, 'map_y' => 81.1],
            ['code' => '管226', 'name' => '個案階梯教室', 'floor' => '2F', 'type' => '個案教室', 'capacity' => 80, 'equipment' => '投影機、布幕、資訊講桌、無線麥克風 1 支、冷氣', 'description' => '管理單位：管理學院辦公室。需先向管理學院辦公室借鑰匙。', 'photo_path' => 'images/rooms/226.jpg', 'map_x' => 55.3, 'map_y' => 89.2],
            ['code' => '管228', 'name' => '個案階梯教室', 'floor' => '2F', 'type' => '個案教室', 'capacity' => 80, 'equipment' => '投影機、布幕、資訊講桌、無線麥克風 1 支、冷氣、擴大機', 'description' => '管理單位：管理學院辦公室。需先向管理學院辦公室借鑰匙。', 'photo_path' => 'images/rooms/228.jpg', 'map_x' => 48.9, 'map_y' => 89.2],
            ['code' => '管241', 'name' => '個案階梯教室', 'floor' => '2F', 'type' => '個案教室', 'capacity' => 100, 'equipment' => '投影機、布幕、資訊講桌、無線麥克風 1 支、冷氣', 'description' => '管理單位：管理學院辦公室。需先向管理學院辦公室借鑰匙。', 'photo_path' => 'images/rooms/241.jpg', 'map_x' => 15.2, 'map_y' => 89.2],
            ['code' => '管255', 'name' => '會議室', 'floor' => '2F', 'type' => '會議室', 'capacity' => 30, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：逕洽管院祕書。', 'photo_path' => 'images/rooms/255.jpg', 'map_x' => 6.3, 'map_y' => 58.7],
            ['code' => '管260', 'name' => '會議廳', 'floor' => '2F', 'type' => '會議廳', 'capacity' => 120, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：管理學院辦公室。需先向管院辦公室借鑰匙。', 'photo_path' => 'images/rooms/260.jpg', 'map_x' => 6.3, 'map_y' => 31.1],
            ['code' => '管268', 'name' => '會議廳', 'floor' => '2F', 'type' => '會議廳', 'capacity' => 270, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：管理學院辦公室。需先向管院辦公室借鑰匙。', 'photo_path' => 'images/rooms/268.jpg', 'map_x' => 20.6, 'map_y' => 34.2],
            ['code' => '管305', 'name' => '一般教室', 'floor' => '3F', 'type' => '一般教室', 'capacity' => 30, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：管理學院辦公室。需先向管院辦公室借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/305.jpg', 'map_x' => 50.3, 'map_y' => 50.7],
            ['code' => '管312', 'name' => '一般教室', 'floor' => '3F', 'type' => '一般教室', 'capacity' => 40, 'equipment' => '白板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', 'description' => '管理單位：管院辦公室。需先向管院借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/312.jpg', 'map_x' => 65.7, 'map_y' => 39.6],
            ['code' => '管328', 'name' => '觀餐系研討室', 'floor' => '3F', 'type' => '研討室', 'capacity' => 20, 'equipment' => '黑板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', 'description' => '管理單位：觀餐系辦公室。需先向觀餐系借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/328.jpg', 'map_x' => 58.8, 'map_y' => 89.2],
            ['code' => '管329', 'name' => '一般教室（經濟系）', 'floor' => '3F', 'type' => '一般教室', 'capacity' => 60, 'equipment' => '黑板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', 'description' => '管理單位：經濟系辦公室。需先向經濟系借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/329.jpg', 'map_x' => 54.3, 'map_y' => 89.2],
            ['code' => '管331', 'name' => '一般教室（觀餐系）', 'floor' => '3F', 'type' => '一般教室', 'capacity' => 100, 'equipment' => '黑板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', 'description' => '管理單位：觀餐系辦公室。需先向觀餐系借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/331.jpg', 'map_x' => 49.8, 'map_y' => 89.2],
            ['code' => '管350', 'name' => '國企系研討室', 'floor' => '3F', 'type' => '研討室', 'capacity' => 20, 'equipment' => '投影機、投影螢幕、無線網路、有線網路、玻璃白板、冷氣與電扇', 'description' => '用於企專討論。因地板材質關係，入內需脫鞋。', 'photo_path' => 'images/rooms/350.jpg', 'map_x' => 6.3, 'map_y' => 81.1],
            ['code' => '管371', 'name' => '會議廳', 'floor' => '3F', 'type' => '會議廳', 'capacity' => 250, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：管理學院辦公室。需先向管院辦公室借鑰匙。', 'photo_path' => 'images/rooms/371.jpg', 'map_x' => 20.6, 'map_y' => 34.2],
            ['code' => '管427', 'name' => '會議室', 'floor' => '4F', 'type' => '會議室', 'capacity' => 40, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：管理學院辦公室。需先向管院辦公室借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/427.jpg', 'map_x' => 58.8, 'map_y' => 89.2],
            ['code' => '管432', 'name' => '國企系會議室', 'floor' => '4F', 'type' => '會議室', 'capacity' => 20, 'equipment' => '投影機、投影螢幕、無線網路、有線網路、玻璃白板、冷氣與電扇', 'description' => '管理單位：國企系辦公室。電梯出來右轉第 1 間，請先至國企系預約空教室網頁登記。', 'photo_path' => 'images/rooms/432.jpg', 'map_x' => 44.2, 'map_y' => 88.9],
            ['code' => '管443', 'name' => '一般教室', 'floor' => '4F', 'type' => '一般教室', 'capacity' => 50, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：管理學院辦公室。需先向管院辦公室借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/443.jpg', 'map_x' => 13.0, 'map_y' => 89.2],
            ['code' => '管451', 'name' => '資管系研討室', 'floor' => '4F', 'type' => '研討室', 'capacity' => 20, 'equipment' => '移動式白板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', 'description' => '管理單位：資管系辦公室。需先向資管系借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/451.jpg', 'map_x' => 6.3, 'map_y' => 81.1],
            ['code' => '管457', 'name' => '一般教室', 'floor' => '4F', 'type' => '一般教室', 'capacity' => 60, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：管理學院辦公室。需先向管院辦公室借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/457.jpg', 'map_x' => 6.3, 'map_y' => 50.7],
            ['code' => '管B11', 'name' => '一般教室', 'floor' => 'B1', 'type' => '一般教室', 'capacity' => 100, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：管院辦公室。需先向管院辦公室借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/B11.jpg', 'map_x' => null, 'map_y' => null],
            ['code' => '管B15', 'name' => '未來教室', 'floor' => 'B1', 'type' => '一般教室', 'capacity' => 40, 'equipment' => '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', 'description' => '管理單位：管理學院辦公室。需先向管院辦公室借鑰匙，上課使用優先。', 'photo_path' => 'images/rooms/B15.jpg', 'map_x' => null, 'map_y' => null],
        ])->map(fn ($r) => Room::create($r))->keyBy('code');

        $items = collect(['教室鑰匙' => 10, '投影筆' => 5, '筆電' => 3, '延長線' => 5])
            ->map(fn ($qty, $name) => Item::create(['name' => $name, 'quantity' => $qty]))
            ->values();

        $monday = now()->startOfWeek();

        $reservation = Reservation::create([
            'user_id' => $student->id, 'room_id' => $rooms['管443']->id,
            'date' => $monday->copy()->addDays(2), 'start_time' => '13:00', 'end_time' => '15:00',
            'purpose' => '社團會議', 'status' => 'pending',
        ]);
        $reservation->items()->attach([$items[0]->id => ['quantity' => 1], $items[1]->id => ['quantity' => 1]]);

        Reservation::create([
            'user_id' => $student->id, 'room_id' => $rooms['管432']->id,
            'date' => $monday->copy()->addDays(1), 'start_time' => '10:00', 'end_time' => '12:00',
            'purpose' => '專題討論', 'status' => 'approved', 'review_note' => '請準時歸還鑰匙',
            'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);

        Course::create(['name' => '軟體工程', 'teacher_id' => $teacher->id, 'room_id' => $rooms['管204']->id, 'date' => $monday, 'start_time' => '09:00', 'end_time' => '12:00']);
        Course::create(['name' => '資料庫系統', 'teacher_id' => $teacher->id, 'room_id' => $rooms['管443']->id, 'date' => $monday->copy()->addDays(3), 'start_time' => '14:00', 'end_time' => '17:00']);
        // 故意和「軟體工程」衝突，用來測試衝突清單
        Course::create(['name' => '管理學', 'teacher_id' => $teacher2->id, 'room_id' => $rooms['管204']->id, 'date' => $monday, 'start_time' => '10:00', 'end_time' => '12:00']);
    }
}
