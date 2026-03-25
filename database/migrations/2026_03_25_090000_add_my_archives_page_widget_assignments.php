<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $widgetTypes = [
            'archive_browser',
            'archive_updates',
            'quick_upload',
            'recent_uploads',
            'archive_viewer',
            'image_of_day',
            'my_archives',
        ];

        foreach ($widgetTypes as $widgetType) {
            DB::table('widget_page_assignments')->updateOrInsert(
                [
                    'page_key' => 'my_archives',
                    'widget_type' => $widgetType,
                ],
                [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('widget_page_assignments')
            ->where('page_key', 'my_archives')
            ->delete();
    }
};
