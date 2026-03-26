<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('theme_definitions')) {
            return;
        }

        $theme = DB::table('theme_definitions')
            ->select(['id', 'key', 'label'])
            ->where('key', 'dark')
            ->where('label', 'Assimilated')
            ->first();

        if (! $theme) {
            return;
        }

        $assimilatedExists = DB::table('theme_definitions')
            ->where('key', 'assimilated')
            ->exists();

        if ($assimilatedExists) {
            return;
        }

        DB::table('theme_definitions')
            ->where('id', $theme->id)
            ->update([
                'key' => 'assimilated',
                'updated_at' => now(),
            ]);

        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where('theme_preference', 'dark')
                ->update([
                    'theme_preference' => 'assimilated',
                ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('theme_definitions')) {
            return;
        }

        $theme = DB::table('theme_definitions')
            ->select(['id', 'key', 'label'])
            ->where('key', 'assimilated')
            ->where('label', 'Assimilated')
            ->first();

        if (! $theme) {
            return;
        }

        $darkExists = DB::table('theme_definitions')
            ->where('key', 'dark')
            ->exists();

        if ($darkExists) {
            return;
        }

        DB::table('theme_definitions')
            ->where('id', $theme->id)
            ->update([
                'key' => 'dark',
                'updated_at' => now(),
            ]);

        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where('theme_preference', 'assimilated')
                ->update([
                    'theme_preference' => 'dark',
                ]);
        }
    }
};
