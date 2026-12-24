<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mill_price_offers', function (Blueprint $table) {
            $table->id();
            $table->string('mill_name');
            $table->string('contact_name');
            $table->string('phone', 30);
            $table->string('governorate', 80);
            $table->string('souk_name', 100);
            $table->string('variety', 80);
            $table->string('quality', 80)->nullable();
            $table->decimal('price', 10, 3);
            $table->string('unit', 16)->default('kg');
            $table->boolean('display_mill_name')->default(false);
            $table->string('status')->default('pending')->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mill_price_offers');
    }
};
