<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_favorites', function (Blueprint $table): void {
            $table->binary('uuid_v7', 16)->primary();
            $table->binary('user_uuid_v7', 16);
            $table->binary('image_uuid_v7', 16);
            $table->timestamps();

            $table->unique(['user_uuid_v7', 'image_uuid_v7']);
            $table->foreign('user_uuid_v7')->references('uuid_v7')->on('users')->cascadeOnDelete();
            $table->foreign('image_uuid_v7')->references('uuid_v7')->on('images')->cascadeOnDelete();
        });

        Schema::create('gallery_favorites', function (Blueprint $table): void {
            $table->binary('uuid_v7', 16)->primary();
            $table->binary('user_uuid_v7', 16);
            $table->binary('gallery_uuid_v7', 16);
            $table->timestamps();

            $table->unique(['user_uuid_v7', 'gallery_uuid_v7']);
            $table->foreign('user_uuid_v7')->references('uuid_v7')->on('users')->cascadeOnDelete();
            $table->foreign('gallery_uuid_v7')->references('uuid_v7')->on('galleries')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_favorites');
        Schema::dropIfExists('image_favorites');
    }
};
