<?php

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
        if (! $this->supportsGeneratedColumns()) {
            return;
        }

        foreach (self::CORE_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('uuid_v7_text', 36)
                    ->storedAs($this->generatedUuidV7TextExpression())
                    ->after('uuid_v7');
            });
        }
    }

    public function down(): void
    {
        if (! $this->supportsGeneratedColumns()) {
            return;
        }

        foreach (array_reverse(self::CORE_TABLES) as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('uuid_v7_text');
            });
        }
    }

    private function supportsGeneratedColumns(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function generatedUuidV7TextExpression(): string
    {
        return <<<'SQL'
            (
                case
                    when uuid_v7 is null then null
                    else lower(concat(
                        substr(hex(uuid_v7), 1, 8), '-',
                        substr(hex(uuid_v7), 9, 4), '-',
                        substr(hex(uuid_v7), 13, 4), '-',
                        substr(hex(uuid_v7), 17, 4), '-',
                        substr(hex(uuid_v7), 21, 12)
                    ))
                end
            )
        SQL;
    }
};
