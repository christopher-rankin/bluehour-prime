<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $styles = [
            [
                'widget_type' => 'archive_viewer',
                'slug' => 'archive-window',
                'label' => 'Archive Window',
                'description' => 'Image cards with a larger archive preview window feel.',
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'widget_type' => 'archive_viewer',
                'slug' => 'archive-contact-sheet',
                'label' => 'Archive Contact Sheet',
                'description' => 'Denser archive thumbnails for browsing more images at once.',
                'is_default' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($styles as $style) {
            $exists = DB::table('widget_card_styles')
                ->where('widget_type', $style['widget_type'])
                ->where('slug', $style['slug'])
                ->exists();

            if (! $exists) {
                DB::table('widget_card_styles')->insert($style);
            }
        }
    }

    public function down(): void
    {
        DB::table('widget_card_styles')
            ->where('widget_type', 'archive_viewer')
            ->whereIn('slug', ['archive-window', 'archive-contact-sheet'])
            ->delete();
    }
};
