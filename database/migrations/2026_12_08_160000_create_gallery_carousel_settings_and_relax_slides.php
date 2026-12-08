<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_carousel_settings', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 20)->default('auto'); // auto | manual
            $table->string('album_source', 20)->default('recent'); // recent | selected
            $table->unsignedInteger('album_limit')->default(3);
            $table->json('selected_album_ids')->nullable();
            $table->string('photo_strategy', 20)->default('random'); // cover | random
            $table->unsignedInteger('photos_per_album')->default(4);
            $table->unsignedInteger('target_count')->default(10); // 0 = sem teto
            $table->boolean('reshuffle_on_view')->default(true);
            $table->timestamps();
        });

        DB::table('gallery_carousel_settings')->insert([
            'mode' => 'auto',
            'album_source' => 'recent',
            'album_limit' => 3,
            'selected_album_ids' => json_encode([]),
            'photo_strategy' => 'random',
            'photos_per_album' => 4,
            'target_count' => 10,
            'reshuffle_on_view' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('gallery_carousel_slides')) {
            // Nada a dropar no limite — era só constante PHP. Mantém slides existentes.
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_carousel_settings');
    }
};
