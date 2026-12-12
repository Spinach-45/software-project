<?php

use Database\Seeders\CollegeRoomSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // 部署時（php artisan migrate）把管院與資管系的教室寫進資料庫，只會執行一次
    public function up(): void
    {
        // 自動化測試需要空的資料庫，不匯入；匯入內容由 CollegeRoomSeederTest 另外測
        if (app()->runningUnitTests()) {
            return;
        }

        (new CollegeRoomSeeder)->run();
    }

    public function down(): void
    {
        // 教室可能已經有預約或課程紀錄，不自動刪除
    }
};
