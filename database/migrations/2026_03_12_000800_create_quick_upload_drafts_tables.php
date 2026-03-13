<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quick_upload_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('original_filename');
            $table->string('stored_filename')->unique();
            $table->string('mime_type', 120);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('filesize_bytes');
            $table->char('checksum', 64)->index();
            $table->binary('original_blob')->nullable();
            $table->json('metadata_json')->nullable();
            $table->timestamps();
        });

        Schema::create('quick_upload_draft_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quick_upload_draft_id')
                ->constrained('quick_upload_drafts')
                ->cascadeOnDelete();
            $table->string('variant_type', 20);
            $table->string('mime_type', 120)->nullable();
            $table->string('stored_filename');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedBigInteger('filesize_bytes');
            $table->binary('binary_blob')->nullable();
            $table->timestamps();

            $table->unique(['quick_upload_draft_id', 'variant_type'], 'quick_upload_draft_variant_unique');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE quick_upload_drafts MODIFY original_blob LONGBLOB NULL');
            DB::statement('ALTER TABLE quick_upload_draft_variants MODIFY binary_blob LONGBLOB NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quick_upload_draft_variants');
        Schema::dropIfExists('quick_upload_drafts');
    }
};
