<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_carousel_slides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_photo_id')
                ->constrained('gallery_photos')
                ->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->decimal('position_x', 5, 2)->default(50);
            $table->decimal('position_y', 5, 2)->default(50);
            $table->timestamps();

            $table->unique('gallery_photo_id');
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_carousel_slides');
    }
};
