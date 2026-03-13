<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('background_image_path')->nullable()->after('homepage_widget_layout');
            $table->string('background_texture_slug', 40)->nullable()->after('background_image_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'background_image_path',
                'background_texture_slug',
            ]);
        });
    }
};
