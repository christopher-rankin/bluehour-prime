<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_layouts', function (Blueprint $table): void {
            $table->id();
            $table->binary('user_uuid_v7', 16);
            $table->string('page_key', 40);
            $table->json('layout_json')->nullable();
            $table->timestamps();

            $table->unique(['user_uuid_v7', 'page_key']);
            $table->foreign('user_uuid_v7')->references('uuid_v7')->on('users')->cascadeOnDelete();
        });

        Schema::create('widget_page_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('page_key', 40);
            $table->string('widget_type', 40);
            $table->timestamps();

            $table->unique(['page_key', 'widget_type']);
        });

        Schema::table('home_widget_preferences', function (Blueprint $table): void {
            $table->string('page_key', 40)->default('home')->after('user_uuid_v7');
            $table->dropUnique('home_widget_preferences_user_id_widget_id_unique');
            $table->dropIndex('home_widget_preferences_user_id_widget_type_index');
            $table->unique(['user_id', 'page_key', 'widget_id']);
            $table->index(['user_id', 'page_key', 'widget_type']);
        });

        DB::table('home_widget_preferences')
            ->whereNull('page_key')
            ->update(['page_key' => 'home']);

        User::query()
            ->whereNotNull('homepage_widget_layout')
            ->orderBy('id')
            ->chunk(100, function ($users): void {
                $rows = [];
                $now = now();

                foreach ($users as $user) {
                    if (! is_array($user->homepage_widget_layout) || count($user->homepage_widget_layout) === 0) {
                        continue;
                    }

                    $rows[] = [
                        'user_uuid_v7' => $user->uuid_v7,
                        'page_key' => 'home',
                        'layout_json' => json_encode($user->homepage_widget_layout, JSON_THROW_ON_ERROR),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (count($rows) > 0) {
                    DB::table('dashboard_layouts')->insert($rows);
                }
            });

        $now = now();
        DB::table('widget_page_assignments')->insert([
            ['page_key' => 'home', 'widget_type' => 'gallery_updates', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'home', 'widget_type' => 'quick_upload', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'home', 'widget_type' => 'recent_uploads', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'home', 'widget_type' => 'archive_viewer', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'home', 'widget_type' => 'image_of_day', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'home', 'widget_type' => 'my_archives', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'my_images', 'widget_type' => 'my_images_grid', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'my_images', 'widget_type' => 'quick_upload', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'my_images', 'widget_type' => 'recent_uploads', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'my_images', 'widget_type' => 'gallery_updates', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'my_images', 'widget_type' => 'archive_viewer', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'my_images', 'widget_type' => 'image_of_day', 'created_at' => $now, 'updated_at' => $now],
            ['page_key' => 'my_images', 'widget_type' => 'my_archives', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::table('home_widget_preferences', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'page_key', 'widget_id']);
            $table->dropIndex(['user_id', 'page_key', 'widget_type']);
            $table->unique(['user_id', 'widget_id']);
            $table->index(['user_id', 'widget_type']);
            $table->dropColumn('page_key');
        });

        Schema::dropIfExists('widget_page_assignments');
        Schema::dropIfExists('dashboard_layouts');
    }
};
