<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_carousel_slides', function (Blueprint $table) {
            $table->decimal('zoom', 5, 2)->default(1)->after('position_y');
        });
    }

    public function down(): void
    {
        Schema::table('gallery_carousel_slides', function (Blueprint $table) {
            $table->dropColumn('zoom');
        });
    }
};
