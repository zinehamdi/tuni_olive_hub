<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('service_analytics', 'service_name')) {
            Schema::table('service_analytics', function (Blueprint $table) {
                $table->string('service_name')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('service_analytics', 'service_name')) {
            Schema::table('service_analytics', function (Blueprint $table) {
                $table->dropColumn('service_name');
            });
        }
    }
};
