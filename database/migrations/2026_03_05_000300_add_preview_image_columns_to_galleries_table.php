<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->foreignId('preview_image_source_image_id')
                ->nullable()
                ->after('owner_user_id')
                ->constrained('images')
                ->nullOnDelete();
            $table->string('preview_image_filename')->nullable()->after('preview_image_source_image_id');
            $table->string('preview_image_mime_type', 120)->nullable()->after('preview_image_filename');
            $table->unsignedInteger('preview_image_size_bytes')->nullable()->after('preview_image_mime_type');
            $table->binary('preview_image_blob')->nullable()->after('preview_image_size_bytes');
            $table->timestamp('preview_image_updated_at')->nullable()->after('preview_image_blob');
        });
    }

    public function down(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('preview_image_source_image_id');
            $table->dropColumn([
                'preview_image_filename',
                'preview_image_mime_type',
                'preview_image_size_bytes',
                'preview_image_blob',
                'preview_image_updated_at',
            ]);
        });
    }
};
