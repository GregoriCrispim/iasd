<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_albums', function (Blueprint $table) {
            $table->boolean('is_private')->default(false)->after('is_published');
            $table->string('private_token', 64)->nullable()->unique()->after('is_private');
            $table->string('private_password')->nullable()->after('private_token');
        });
    }

    public function down(): void
    {
        Schema::table('gallery_albums', function (Blueprint $table) {
            $table->dropUnique(['private_token']);
            $table->dropColumn(['is_private', 'private_token', 'private_password']);
        });
    }
};
