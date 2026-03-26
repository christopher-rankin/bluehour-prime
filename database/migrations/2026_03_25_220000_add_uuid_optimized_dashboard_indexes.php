<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_widget_preferences', function (Blueprint $table): void {
            $table->index(
                ['user_uuid_v7', 'page_key', 'widget_id'],
                'home_widget_preferences_user_uuid_v7_page_key_widget_id_index'
            );
            $table->index(
                ['user_uuid_v7', 'page_key', 'widget_type'],
                'home_widget_preferences_user_uuid_v7_page_key_widget_type_index'
            );
        });

        Schema::table('gallery_permissions', function (Blueprint $table): void {
            $table->index(
                ['gallery_uuid_v7', 'user_uuid_v7'],
                'gallery_permissions_gallery_uuid_v7_user_uuid_v7_index'
            );
        });

        Schema::table('gallery_images', function (Blueprint $table): void {
            $table->index(
                ['gallery_uuid_v7', 'image_uuid_v7'],
                'gallery_images_gallery_uuid_v7_image_uuid_v7_index'
            );
            $table->index(
                ['image_uuid_v7', 'gallery_uuid_v7'],
                'gallery_images_image_uuid_v7_gallery_uuid_v7_index'
            );
            $table->index(
                ['gallery_uuid_v7', 'sort_order'],
                'gallery_images_gallery_uuid_v7_sort_order_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('gallery_images', function (Blueprint $table): void {
            $table->dropIndex('gallery_images_gallery_uuid_v7_image_uuid_v7_index');
            $table->dropIndex('gallery_images_image_uuid_v7_gallery_uuid_v7_index');
            $table->dropIndex('gallery_images_gallery_uuid_v7_sort_order_index');
        });

        Schema::table('gallery_permissions', function (Blueprint $table): void {
            $table->dropIndex('gallery_permissions_gallery_uuid_v7_user_uuid_v7_index');
        });

        Schema::table('home_widget_preferences', function (Blueprint $table): void {
            $table->dropIndex('home_widget_preferences_user_uuid_v7_page_key_widget_id_index');
            $table->dropIndex('home_widget_preferences_user_uuid_v7_page_key_widget_type_index');
        });
    }
};
