<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach (['debug_shared_context', 'debug_recent_events', 'debug_registered_widgets'] as $widgetType) {
            $exists = DB::table('widget_page_assignments')
                ->where('page_key', 'my_images')
                ->where('widget_type', $widgetType)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('widget_page_assignments')->insert([
                'page_key' => 'my_images',
                'widget_type' => $widgetType,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('widget_page_assignments')
            ->where('page_key', 'my_images')
            ->whereIn('widget_type', ['debug_shared_context', 'debug_recent_events', 'debug_registered_widgets'])
            ->delete();
    }
};
