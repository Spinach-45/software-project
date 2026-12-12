<?php

use App\Models\Room;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // 依門牌修正 260（會議廳）與 427（會議室）；名稱被管理員改過的就不動
    public function up(): void
    {
        Room::where('code', 'M260')->where('name', '會議室 260')
            ->update(['name' => '會議廳 260', 'type' => '會議廳']);

        Room::where('code', 'M427')->where('name', '一般教室 427')
            ->update(['name' => '會議室 427', 'type' => '會議室']);
    }

    public function down(): void
    {
        Room::where('code', 'M260')->where('name', '會議廳 260')
            ->update(['name' => '會議室 260', 'type' => '會議室']);

        Room::where('code', 'M427')->where('name', '會議室 427')
            ->update(['name' => '一般教室 427', 'type' => '一般教室']);
    }
};
