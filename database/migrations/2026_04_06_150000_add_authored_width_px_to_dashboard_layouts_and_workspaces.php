<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashboard_layouts', function (Blueprint $table): void {
            $table->unsignedInteger('authored_width_px')->nullable()->after('layout_json');
        });

        Schema::table('dashboard_workspaces', function (Blueprint $table): void {
            $table->unsignedInteger('authored_width_px')->nullable()->after('layout_json');
        });
    }

    public function down(): void
    {
        Schema::table('dashboard_workspaces', function (Blueprint $table): void {
            $table->dropColumn('authored_width_px');
        });

        Schema::table('dashboard_layouts', function (Blueprint $table): void {
            $table->dropColumn('authored_width_px');
        });
    }
};
