<?php

use App\Support\UuidV7;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $styles = [
            [
                'slug' => 'landscape-4x3',
                'label' => '4:3 Landscape',
                'description' => 'Landscape archive cards with a 4:3 preview and details beneath.',
            ],
            [
                'slug' => 'landscape-9x16',
                'label' => '16:9 Landscape',
                'description' => 'Wide archive cards with a 16:9 preview and details beneath.',
            ],
            [
                'slug' => 'portrait-3x4',
                'label' => '3:4 Portrait',
                'description' => 'Portrait archive cards with a 3:4 preview and details beneath.',
            ],
        ];

        foreach ($styles as $style) {
            $exists = DB::table('widget_card_styles')
                ->where('widget_type', 'archive_selector')
                ->where('slug', $style['slug'])
                ->exists();

            if ($exists) {
                DB::table('widget_card_styles')
                    ->where('widget_type', 'archive_selector')
                    ->where('slug', $style['slug'])
                    ->update([
                        'label' => $style['label'],
                        'description' => $style['description'],
                        'updated_at' => $now,
                    ]);

                continue;
            }

            DB::table('widget_card_styles')->insert([
                'uuid_v7' => UuidV7::generateBinary(),
                'widget_type' => 'archive_selector',
                'slug' => $style['slug'],
                'label' => $style['label'],
                'description' => $style['description'],
                'is_default' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('widget_card_styles')
            ->where('widget_type', 'archive_selector')
            ->whereIn('slug', ['landscape-4x3', 'landscape-9x16', 'portrait-3x4'])
            ->delete();
    }
};
