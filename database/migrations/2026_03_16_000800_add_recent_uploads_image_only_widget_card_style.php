<?php

use App\Support\UuidV7;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('widget_card_styles')
            ->where('widget_type', 'recent_uploads')
            ->where('slug', 'image-only')
            ->exists();

        if ($exists) {
            return;
        }

        $now = now();

        DB::table('widget_card_styles')->insert([
            'uuid_v7' => UuidV7::generateBinary(),
            'widget_type' => 'recent_uploads',
            'slug' => 'image-only',
            'label' => 'Image only',
            'description' => 'Image-only cards with responsive previews and tooltip details.',
            'is_default' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('widget_card_styles')
            ->where('widget_type', 'recent_uploads')
            ->where('slug', 'image-only')
            ->delete();
    }
};
