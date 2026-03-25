<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('galleries', function (Blueprint $table): void {
            $table->binary('parent_gallery_uuid_v7', 16, true)
                ->nullable()
                ->after('owner_user_uuid_v7');
            $table->index('parent_gallery_uuid_v7');
        });
    }

    public function down(): void
    {
        Schema::table('galleries', function (Blueprint $table): void {
            $table->dropIndex(['parent_gallery_uuid_v7']);
            $table->dropColumn('parent_gallery_uuid_v7');
        });
    }
};
