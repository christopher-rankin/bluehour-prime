<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table): void {
            $table->id();
            $table->binary('uuid_v7', 16)->unique();
            $table->binary('user_uuid_v7', 16);
            $table->string('name', 80);
            $table->string('normalized_name', 80);
            $table->timestamps();

            $table->unique(['user_uuid_v7', 'normalized_name']);
            $table->foreign('user_uuid_v7')->references('uuid_v7')->on('users')->cascadeOnDelete();
        });

        Schema::create('image_tag_assignments', function (Blueprint $table): void {
            $table->id();
            $table->binary('uuid_v7', 16)->unique();
            $table->binary('image_uuid_v7', 16);
            $table->binary('tag_uuid_v7', 16);
            $table->timestamps();

            $table->unique(['image_uuid_v7', 'tag_uuid_v7']);
            $table->foreign('image_uuid_v7')->references('uuid_v7')->on('images')->cascadeOnDelete();
            $table->foreign('tag_uuid_v7')->references('uuid_v7')->on('tags')->cascadeOnDelete();
        });

        $now = now();

        $hasAssignment = DB::table('widget_page_assignments')
            ->where('page_key', 'my_images')
            ->where('widget_type', 'image_search')
            ->exists();

        if (! $hasAssignment) {
            DB::table('widget_page_assignments')->insert([
                'page_key' => 'my_images',
                'widget_type' => 'image_search',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('dashboard_layouts')
            ->where('page_key', 'my_images')
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $layout = json_decode((string) $row->layout_json, true);
                    if (! is_array($layout)) {
                        continue;
                    }

                    $hasWidget = collect($layout)->contains(fn ($widget) => is_array($widget) && ($widget['type'] ?? null) === 'image_search');
                    if ($hasWidget) {
                        continue;
                    }

                    $layout[] = [
                        'id' => 'image_search-1',
                        'type' => 'image_search',
                        'x' => 32,
                        'y' => 36,
                        'w' => 16,
                        'h' => 14,
                        'grid_version' => 3,
                    ];

                    DB::table('dashboard_layouts')
                        ->where('id', $row->id)
                        ->update([
                            'layout_json' => json_encode($layout, JSON_THROW_ON_ERROR),
                            'updated_at' => now(),
                        ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('widget_page_assignments')
            ->where('page_key', 'my_images')
            ->where('widget_type', 'image_search')
            ->delete();

        Schema::dropIfExists('image_tag_assignments');
        Schema::dropIfExists('tags');
    }
};
