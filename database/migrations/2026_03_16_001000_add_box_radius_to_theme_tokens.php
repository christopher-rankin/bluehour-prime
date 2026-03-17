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

        $themes = DB::table('theme_definitions')->select(['key', 'tokens'])->get();

        foreach ($themes as $theme) {
            $tokens = json_decode((string) ($theme->tokens ?? '[]'), true);
            $tokens = is_array($tokens) ? $tokens : [];

            if (trim((string) ($tokens['box-radius'] ?? '')) !== '') {
                continue;
            }

            $tokens['box-radius'] = '10px';

            DB::table('theme_definitions')
                ->where('key', $theme->key)
                ->update(['tokens' => json_encode($tokens, JSON_UNESCAPED_SLASHES)]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('theme_definitions')) {
            return;
        }

        $themes = DB::table('theme_definitions')->select(['key', 'tokens'])->get();

        foreach ($themes as $theme) {
            $tokens = json_decode((string) ($theme->tokens ?? '[]'), true);
            $tokens = is_array($tokens) ? $tokens : [];

            if (! array_key_exists('box-radius', $tokens)) {
                continue;
            }

            unset($tokens['box-radius']);

            DB::table('theme_definitions')
                ->where('key', $theme->key)
                ->update(['tokens' => json_encode($tokens, JSON_UNESCAPED_SLASHES)]);
        }
    }
};
