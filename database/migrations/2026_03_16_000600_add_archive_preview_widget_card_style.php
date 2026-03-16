<?php

use Illuminate\Database\Migrations\Migration;
use App\Support\UuidV7;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $style = [
            'uuid_v7' => UuidV7::generateBinary(),
            'widget_type' => 'gallery_updates',
            'slug' => 'archive-preview',
            'label' => 'Archive Preview',
            'description' => 'Preview-image only archive cards with hover details.',
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $exists = DB::table('widget_card_styles')
            ->where('widget_type', $style['widget_type'])
            ->where('slug', $style['slug'])
            ->exists();

        if (! $exists) {
            DB::table('widget_card_styles')->insert($style);
        }
    }

    public function down(): void
    {
        DB::table('widget_card_styles')
            ->where('widget_type', 'gallery_updates')
            ->where('slug', 'archive-preview')
            ->delete();
    }
};
