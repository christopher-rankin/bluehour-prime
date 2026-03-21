<?php

use App\Support\UuidV7;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $widgetTypes = ['archive_viewer', 'image_of_day', 'recent_uploads', 'archive_updates'];
        $styles = [
            [
                'slug' => 'landscape-4x3',
                'label' => '4:3 Landscape',
                'description' => 'Fixed-height landscape cards with a 4:3 crop and hover title overlay.',
            ],
            [
                'slug' => 'landscape-9x16',
                'label' => '16:9 Landscape',
                'description' => 'Fixed-height widescreen landscape cards with a hover title overlay.',
            ],
            [
                'slug' => 'portrait-3x4',
                'label' => '3:4 Portrait',
                'description' => 'Portrait cards with a 3:4 crop and hover title overlay.',
            ],
        ];

        foreach ($widgetTypes as $widgetType) {
            foreach ($styles as $style) {
                $exists = DB::table('widget_card_styles')
                    ->where('widget_type', $widgetType)
                    ->where('slug', $style['slug'])
                    ->exists();

                if ($exists) {
                    DB::table('widget_card_styles')
                        ->where('widget_type', $widgetType)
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
                    'widget_type' => $widgetType,
                    'slug' => $style['slug'],
                    'label' => $style['label'],
                    'description' => $style['description'],
                    'is_default' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('widget_card_styles')
            ->whereIn('widget_type', ['archive_viewer', 'image_of_day', 'recent_uploads', 'archive_updates'])
            ->whereIn('slug', ['landscape-4x3', 'landscape-9x16', 'portrait-3x4'])
            ->delete();
    }
};
