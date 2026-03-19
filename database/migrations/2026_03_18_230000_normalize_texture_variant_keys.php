<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('theme_definitions')) {
            DB::table('theme_definitions')
                ->where('background_texture', 'warp-weave-2')
                ->update(['background_texture' => 'warp-weave']);

            DB::table('theme_definitions')
                ->where('background_texture', 'corridor-panel-2')
                ->update(['background_texture' => 'corridor-panel']);
        }

        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where('background_texture_slug', 'warp-weave-2')
                ->update(['background_texture_slug' => 'warp-weave']);

            DB::table('users')
                ->where('background_texture_slug', 'corridor-panel-2')
                ->update(['background_texture_slug' => 'corridor-panel']);
        }
    }

    public function down(): void
    {
        // This normalization is intentionally one-way because prior values are ambiguous.
    }
};
