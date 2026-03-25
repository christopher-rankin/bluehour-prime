<?php

use App\Support\UuidV7;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('theme_definitions')) {
            return;
        }

        DB::table('theme_definitions')
            ->where('key', 'borg')
            ->update([
                'label' => 'Assimilated',
                'updated_at' => now(),
            ]);

        $romulusExists = DB::table('theme_definitions')
            ->where('key', 'romulus')
            ->exists();

        if ($romulusExists) {
            return;
        }

        DB::table('theme_definitions')->insert([
            'uuid_v7' => UuidV7::generateBinary(),
            'key' => 'romulus',
            'label' => 'Romulus',
            'background_texture' => 'matte-carbon',
            'theme_background_asset_id' => null,
            'theme_background_asset_uuid_v7' => null,
            'tokens' => json_encode([
                'bg' => '#070b08',
                'bg-glow' => '#183822',
                'widget-glow' => '#73ff6d',
                'page-bg' => '#0c140d',
                'card' => '#152417',
                'header-bg' => '#101b11',
                'border' => '#4f8f3f',
                'ink' => '#dce9d5',
                'muted' => '#9fcb92',
                'link' => '#8ef97a',
                'link-visited' => '#d6ef88',
                'button-ink' => '#081007',
                'overlay-ink' => '#eef8df',
                'accent' => '#67df4c',
                'header-line-top' => '#c6ec9a',
                'header-line-mid' => '#548b3d',
                'header-line-bottom' => '#081108',
                'box-radius' => '10px',
                'shadow-rgb' => '2 8 3',
                'overlay-rgb' => '6 14 7',
                'lightbox-rgb' => '4 10 5',
            ], JSON_THROW_ON_ERROR),
            'sort_order' => 80,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('theme_definitions')) {
            return;
        }

        DB::table('theme_definitions')
            ->where('key', 'romulus')
            ->delete();

        DB::table('theme_definitions')
            ->where('key', 'borg')
            ->update([
                'label' => 'Borg',
                'updated_at' => now(),
            ]);
    }
};
