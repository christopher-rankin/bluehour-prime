<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->binary('theme_preference_uuid_v7', 16, true)
                ->nullable()
                ->after('theme_preference');
            $table->index('theme_preference_uuid_v7');
        });

        DB::table('users as users')
            ->leftJoin('theme_definitions as themes', 'users.theme_preference', '=', 'themes.key')
            ->whereNotNull('users.theme_preference')
            ->whereNull('users.theme_preference_uuid_v7')
            ->selectRaw('users.id as user_id, themes.uuid_v7 as theme_uuid_v7')
            ->orderBy('users.id')
            ->chunkById(250, function (Collection $rows): void {
                foreach ($rows as $row) {
                    if (! $row->theme_uuid_v7) {
                        continue;
                    }

                    DB::table('users')
                        ->where('id', $row->user_id)
                        ->update([
                            'theme_preference_uuid_v7' => $row->theme_uuid_v7,
                        ]);
                }
            }, 'users.id', 'user_id');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['theme_preference_uuid_v7']);
            $table->dropColumn('theme_preference_uuid_v7');
        });
    }
};
