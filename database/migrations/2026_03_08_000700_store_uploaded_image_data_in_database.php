<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->binary('original_blob')->nullable()->after('checksum');
        });

        Schema::table('image_variants', function (Blueprint $table) {
            $table->string('mime_type', 120)->nullable()->after('variant_type');
            $table->binary('binary_blob')->nullable()->after('filesize_bytes');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE images MODIFY original_blob LONGBLOB NULL');
            DB::statement('ALTER TABLE image_variants MODIFY binary_blob LONGBLOB NULL');
        }

        $disk = Storage::disk('local');
        $finfo = class_exists(\finfo::class) ? new \finfo(FILEINFO_MIME_TYPE) : null;

        DB::table('images')
            ->select('id', 'stored_filename')
            ->orderBy('id')
            ->chunkById(100, function ($rows) use ($disk): void {
                foreach ($rows as $row) {
                    if (empty($row->stored_filename)) {
                        continue;
                    }

                    $path = 'original/'.$row->stored_filename;
                    if (! $disk->exists($path)) {
                        continue;
                    }

                    $binary = $disk->get($path);
                    if (! is_string($binary) || $binary === '') {
                        continue;
                    }

                    DB::table('images')
                        ->where('id', $row->id)
                        ->update(['original_blob' => $binary]);

                    $disk->delete($path);
                }
            });

        DB::table('image_variants')
            ->select('id', 'variant_type', 'stored_filename')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($disk, $finfo): void {
                foreach ($rows as $row) {
                    if (empty($row->stored_filename) || empty($row->variant_type)) {
                        continue;
                    }

                    $path = $row->variant_type.'/'.$row->stored_filename;
                    if (! $disk->exists($path)) {
                        continue;
                    }

                    $binary = $disk->get($path);
                    if (! is_string($binary) || $binary === '') {
                        continue;
                    }

                    $mime = $finfo ? $finfo->buffer($binary) : null;
                    if (! is_string($mime) || $mime === '') {
                        $mime = 'image/jpeg';
                    }

                    DB::table('image_variants')
                        ->where('id', $row->id)
                        ->update([
                            'mime_type' => $mime,
                            'binary_blob' => $binary,
                        ]);

                    $disk->delete($path);
                }
            });
    }

    public function down(): void
    {
        Schema::table('image_variants', function (Blueprint $table) {
            $table->dropColumn(['mime_type', 'binary_blob']);
        });

        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn(['original_blob']);
        });
    }
};
