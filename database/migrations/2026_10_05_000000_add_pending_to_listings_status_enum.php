<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE `listings` MODIFY COLUMN `status` ENUM('draft', 'active', 'paused', 'sold', 'out', 'pending', 'rejected') NOT NULL DEFAULT 'draft'");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE `listings` MODIFY COLUMN `status` ENUM('draft', 'active', 'paused', 'sold', 'out') NOT NULL DEFAULT 'draft'");
    }
};
