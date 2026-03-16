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
                'widget_type' => 'image_of_day',
                'slug' => 'image-poster',
                'label' => 'Image Poster',
                'description' => 'Poster-like image presentation with metadata beneath.',
                'is_default' => true,
            ],
            [
                'widget_type' => 'image_of_day',
                'slug' => 'image-frame',
                'label' => 'Image Frame',
                'description' => 'Framed image presentation with a softer surround.',
                'is_default' => false,
            ],
            [
                'widget_type' => 'image_of_day',
                'slug' => 'image-only',
                'label' => 'Image only',
                'description' => 'Image-only presentation focused on the picture itself.',
                'is_default' => false,
            ],
            [
                'widget_type' => 'archive_viewer',
                'slug' => 'image-only',
                'label' => 'Image only',
                'description' => 'Image-only archive thumbnails with tooltip details.',
                'is_default' => false,
            ],
        ];

        foreach ($styles as $style) {
            $exists = DB::table('widget_card_styles')
                ->where('widget_type', $style['widget_type'])
                ->where('slug', $style['slug'])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('widget_card_styles')->insert([
                'uuid_v7' => UuidV7::generateBinary(),
                'widget_type' => $style['widget_type'],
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
            ->where(function ($query): void {
                $query->where('widget_type', 'image_of_day')
                    ->whereIn('slug', ['image-poster', 'image-frame', 'image-only']);
            })
            ->orWhere(function ($query): void {
                $query->where('widget_type', 'archive_viewer')
                    ->where('slug', 'image-only');
            })
            ->delete();
    }
};
