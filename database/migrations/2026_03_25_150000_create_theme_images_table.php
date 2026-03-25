<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_images', function (Blueprint $table): void {
            $table->id();
            $table->binary('uuid_v7', 16)->unique();
            $table->binary('theme_definition_uuid_v7', 16);
            $table->string('variant_key', 32);
            $table->string('filename');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('filesize_bytes')->default(0);
            $table->binary('binary_blob');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['theme_definition_uuid_v7', 'variant_key'], 'theme_images_theme_variant_unique');
            $table->index('theme_definition_uuid_v7', 'theme_images_theme_uuid_index');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE theme_images MODIFY binary_blob LONGBLOB NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_images');
    }
};
