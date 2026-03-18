<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('theme_background_assets', function (Blueprint $table): void {
            $table->decimal('width_percent', 6, 2)->nullable()->after('scale_percent');
            $table->decimal('height_percent', 6, 2)->nullable()->after('width_percent');
        });

        DB::table('theme_background_assets')
            ->whereNull('width_percent')
            ->update(['width_percent' => 100]);

        DB::table('theme_background_assets')
            ->whereNull('height_percent')
            ->update(['height_percent' => 100]);
    }

    public function down(): void
    {
        Schema::table('theme_background_assets', function (Blueprint $table): void {
            $table->dropColumn(['width_percent', 'height_percent']);
        });
    }
};
