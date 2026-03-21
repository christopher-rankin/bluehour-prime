<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('widget_card_styles')
            ->where('widget_type', 'archive_updates')
            ->where('slug', 'archive-strip')
            ->update([
                'label' => '4:3 Preview - Horizontal',
                'description' => 'Compact horizontal archive summary cards with a 4:3 cropped preview.',
                'updated_at' => $now,
            ]);

        DB::table('widget_card_styles')
            ->where('widget_type', 'archive_updates')
            ->where('slug', 'archive-panel')
            ->update([
                'label' => '4:3 Preview - Vertical',
                'description' => 'Stacked archive cards with a larger 4:3 cropped preview.',
                'updated_at' => $now,
            ]);
    }

    public function down(): void
    {
        $now = now();

        DB::table('widget_card_styles')
            ->where('widget_type', 'archive_updates')
            ->where('slug', 'archive-strip')
            ->update([
                'label' => 'Archive Strip',
                'description' => 'Compact horizontal archive summary cards.',
                'updated_at' => $now,
            ]);

        DB::table('widget_card_styles')
            ->where('widget_type', 'archive_updates')
            ->where('slug', 'archive-panel')
            ->update([
                'label' => 'Archive Panel',
                'description' => 'Stacked archive cards with a larger preview.',
                'updated_at' => $now,
            ]);
    }
};
