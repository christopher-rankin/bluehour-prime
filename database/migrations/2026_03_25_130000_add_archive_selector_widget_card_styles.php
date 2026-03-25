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
                'widget_type' => 'archive_selector',
                'slug' => 'archive-strip',
                'label' => 'Archive Strip',
                'description' => 'Horizontal archive rows with a compact preview and details.',
                'is_default' => true,
            ],
            [
                'widget_type' => 'archive_selector',
                'slug' => 'archive-panel',
                'label' => 'Archive Panel',
                'description' => 'Larger stacked archive cards with a stronger visual preview.',
                'is_default' => false,
            ],
            [
                'widget_type' => 'archive_selector',
                'slug' => 'archive-contact-sheet',
                'label' => 'Archive Contact Sheet',
                'description' => 'Dense preview-driven archive tiles for scanning many archives quickly.',
                'is_default' => false,
            ],
        ];

        foreach ($styles as $style) {
            $exists = DB::table('widget_card_styles')
                ->where('widget_type', $style['widget_type'])
                ->where('slug', $style['slug'])
                ->exists();

            if ($exists) {
                DB::table('widget_card_styles')
                    ->where('widget_type', $style['widget_type'])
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
            ->where('widget_type', 'archive_selector')
            ->whereIn('slug', ['archive-strip', 'archive-panel', 'archive-contact-sheet'])
            ->delete();
    }
};
