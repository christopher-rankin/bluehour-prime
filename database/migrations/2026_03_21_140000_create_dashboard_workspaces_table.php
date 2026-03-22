<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_workspaces', function (Blueprint $table): void {
            $table->id();
            $table->binary('user_uuid_v7', 16);
            $table->string('page_key', 40);
            $table->string('name', 120);
            $table->boolean('is_active')->default(false);
            $table->json('layout_json')->nullable();
            $table->json('widget_preferences_json')->nullable();
            $table->json('context_json')->nullable();
            $table->timestamps();

            $table->unique(['user_uuid_v7', 'page_key', 'name']);
            $table->index(['user_uuid_v7', 'page_key', 'is_active']);
            $table->foreign('user_uuid_v7')->references('uuid_v7')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_workspaces');
    }
};
