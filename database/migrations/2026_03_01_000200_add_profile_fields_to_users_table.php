<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_source', 20)->default('none')->after('last_login_at');
            $table->string('avatar_path')->nullable()->after('avatar_source');
            $table->string('gravatar_email')->nullable()->after('avatar_path');
            $table->string('gravatar_url')->nullable()->after('gravatar_email');
            $table->string('theme_preference', 20)->default('light')->after('gravatar_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'avatar_source',
                'avatar_path',
                'gravatar_email',
                'gravatar_url',
                'theme_preference',
            ]);
        });
    }
};
