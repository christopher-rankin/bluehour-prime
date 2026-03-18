<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('theme_definitions')
            ->where('key', 'the-federation-blue')
            ->update(['key' => 'the-final-frontier']);

        DB::table('users')
            ->where('theme_preference', 'the-federation-blue')
            ->update(['theme_preference' => 'the-final-frontier']);
    }

    public function down(): void
    {
        DB::table('theme_definitions')
            ->where('key', 'the-final-frontier')
            ->update(['key' => 'the-federation-blue']);

        DB::table('users')
            ->where('theme_preference', 'the-final-frontier')
            ->update(['theme_preference' => 'the-federation-blue']);
    }
};
