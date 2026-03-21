<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('widget_card_styles', function (Blueprint $table): void {
            $table->id();
            $table->string('widget_type', 40);
            $table->string('slug', 60);
            $table->string('label', 80);
            $table->string('description', 255)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique(['widget_type', 'slug']);
        });

        Schema::create('home_widget_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('widget_id', 120);
            $table->string('widget_type', 40);
            $table->foreignId('widget_card_style_id')->nullable()->constrained('widget_card_styles')->nullOnDelete();
            $table->json('settings_json')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'widget_id']);
            $table->index(['user_id', 'widget_type']);
        });

        $now = now();
        DB::table('widget_card_styles')->insert([
            [
                'widget_type' => 'archive_updates',
                'slug' => 'archive-strip',
                'label' => '4:3 Preview - Horizontal',
                'description' => 'Compact horizontal archive summary cards with a 4:3 cropped preview.',
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'widget_type' => 'archive_updates',
                'slug' => 'archive-panel',
                'label' => '4:3 Preview - Vertical',
                'description' => 'Stacked archive cards with a larger 4:3 cropped preview.',
                'is_default' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'widget_type' => 'recent_uploads',
                'slug' => 'image-poster',
                'label' => 'Image Poster',
                'description' => 'Vertical image cards with a poster-like preview.',
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'widget_type' => 'recent_uploads',
                'slug' => 'image-frame',
                'label' => 'Image Frame',
                'description' => 'Framed image cards with softer borders and spacing.',
                'is_default' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'widget_type' => 'quick_upload',
                'slug' => 'thumb-tray',
                'label' => 'Thumb Tray',
                'description' => 'Compact staged thumbnails in a tray layout.',
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'widget_type' => 'quick_upload',
                'slug' => 'thumb-frame',
                'label' => 'Thumb Frame',
                'description' => 'Framed staged thumbnails with a stronger border.',
                'is_default' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('home_widget_preferences');
        Schema::dropIfExists('widget_card_styles');
    }
};
