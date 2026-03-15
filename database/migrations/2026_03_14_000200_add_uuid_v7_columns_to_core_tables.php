<?php

use App\Support\UuidV7;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CORE_TABLES = [
        'users',
        'galleries',
        'gallery_permissions',
        'images',
        'image_variants',
        'gallery_images',
        'comments',
        'star_ratings',
        'anon_votes',
        'gallery_metadata_configs',
        'quick_upload_drafts',
        'quick_upload_draft_variants',
        'widget_card_styles',
        'home_widget_preferences',
        'theme_background_assets',
        'theme_definitions',
    ];

    public function up(): void
    {
        foreach (self::CORE_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->binary('uuid_v7', 16, true)->nullable()->after('id');
            });
        }

        foreach (self::CORE_TABLES as $tableName) {
            DB::table($tableName)
                ->select(['id'])
                ->whereNull('uuid_v7')
                ->orderBy('id')
                ->chunkById(250, function ($rows) use ($tableName): void {
                    foreach ($rows as $row) {
                        DB::table($tableName)
                            ->where('id', $row->id)
                            ->update([
                                'uuid_v7' => UuidV7::generateBinary(),
                            ]);
                    }
                });
        }

        foreach (self::CORE_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->unique('uuid_v7', $tableName.'_uuid_v7_unique');
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::CORE_TABLES) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropUnique($tableName.'_uuid_v7_unique');
                $table->dropColumn('uuid_v7');
            });
        }
    }
};
