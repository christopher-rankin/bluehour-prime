<?php

use App\Models\ThemeBackgroundAsset;
use App\Models\ThemeDefinition;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('theme_background_assets', function (Blueprint $table): void {
            $table->binary('theme_definition_uuid_v7', 16, true)
                ->nullable()
                ->after('image_uuid_v7');
            $table->index('theme_definition_uuid_v7');
        });

        ThemeDefinition::query()
            ->whereNotNull('theme_background_asset_uuid_v7')
            ->get()
            ->each(function (ThemeDefinition $theme): void {
                ThemeBackgroundAsset::query()
                    ->where('uuid_v7', $theme->theme_background_asset_uuid_v7)
                    ->update([
                        'theme_definition_uuid_v7' => $theme->uuid_v7,
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('theme_background_assets', function (Blueprint $table): void {
            $table->dropIndex(['theme_definition_uuid_v7']);
            $table->dropColumn('theme_definition_uuid_v7');
        });
    }
};
