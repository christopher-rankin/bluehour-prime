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
                'slug' => 'image-grid',
                'label' => 'Image Grid',
                'description' => 'Balanced image cards with filename details beneath each preview.',
                'is_default' => true,
            ],
            [
                'slug' => 'landscape-4x3',
                'label' => '4:3 Landscape',
                'description' => 'Landscape image cards with a 4:3 crop and details beneath.',
                'is_default' => false,
            ],
            [
                'slug' => 'landscape-9x16',
                'label' => '16:9 Landscape',
                'description' => 'Wide image cards with a 16:9 crop and details beneath.',
                'is_default' => false,
            ],
            [
                'slug' => 'portrait-3x4',
                'label' => '3:4 Portrait',
                'description' => 'Portrait image cards with a 3:4 crop and details beneath.',
                'is_default' => false,
            ],
        ];

        foreach ($styles as $style) {
            $exists = DB::table('widget_card_styles')
                ->where('widget_type', 'my_images_grid')
                ->where('slug', $style['slug'])
                ->exists();

            if ($exists) {
                DB::table('widget_card_styles')
                    ->where('widget_type', 'my_images_grid')
                    ->where('slug', $style['slug'])
                    ->update([
                        'label' => $style['label'],
                        'description' => $style['description'],
                        'is_default' => $style['is_default'],
                        'updated_at' => $now,
                    ]);

                continue;
            }

            DB::table('widget_card_styles')->insert([
                'uuid_v7' => UuidV7::generateBinary(),
                'widget_type' => 'my_images_grid',
                'slug' => $style['slug'],
                'label' => $style['label'],
                'description' => $style['description'],
                'is_default' => $style['is_default'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('widget_card_styles')
            ->where('widget_type', 'my_images_grid')
            ->whereIn('slug', ['image-grid', 'landscape-4x3', 'landscape-9x16', 'portrait-3x4'])
            ->delete();
    }
};
