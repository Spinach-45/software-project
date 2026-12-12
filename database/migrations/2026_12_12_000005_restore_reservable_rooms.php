<?php

use App\Models\Room;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // 教室編輯表單以前沒有「開放借用」欄位，存檔就變成不開放；把受影響的管院教室改回來
    public function up(): void
    {
        Room::whereIn('code', ['M115', 'M241', 'M268', 'M371'])->update(['is_reservable' => true]);
    }

    // 無法得知原本的值，不還原
    public function down(): void {}
};
