<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_carousel_settings', function (Blueprint $table) {
            $table->unsignedInteger('slide_duration_ms')->default(5000)->after('reshuffle_on_view');
        });
    }

    public function down(): void
    {
        Schema::table('gallery_carousel_settings', function (Blueprint $table) {
            $table->dropColumn('slide_duration_ms');
        });
    }
};
