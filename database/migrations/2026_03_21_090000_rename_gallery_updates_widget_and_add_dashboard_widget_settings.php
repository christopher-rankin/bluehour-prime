<?php

use App\Models\DashboardLayout;
use App\Models\HomeWidgetPreference;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_widget_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('widget_type', 40)->unique();
            $table->string('custom_title', 120)->nullable();
            $table->timestamps();
        });

        $this->renameWidgetType('gallery_updates', 'archive_updates');
    }

    public function down(): void
    {
        $this->renameWidgetType('archive_updates', 'gallery_updates');

        Schema::dropIfExists('dashboard_widget_settings');
    }

    private function renameWidgetType(string $from, string $to): void
    {
        $now = now();

        DB::table('widget_page_assignments')
            ->where('widget_type', $from)
            ->update([
                'widget_type' => $to,
                'updated_at' => $now,
            ]);

        DB::table('widget_card_styles')
            ->where('widget_type', $from)
            ->update([
                'widget_type' => $to,
                'updated_at' => $now,
            ]);

        DB::table('home_widget_preferences')
            ->where('widget_type', $from)
            ->update([
                'widget_type' => $to,
                'updated_at' => $now,
            ]);

        HomeWidgetPreference::query()
            ->where('widget_id', 'like', $from.'-%')
            ->orderBy('id')
            ->chunkById(100, function ($preferences) use ($from, $to): void {
                foreach ($preferences as $preference) {
                    $preference->widget_id = $this->renameWidgetId((string) $preference->widget_id, $from, $to);
                    $preference->save();
                }
            });

        DashboardLayout::query()
            ->whereNotNull('layout_json')
            ->orderBy('id')
            ->chunkById(100, function ($layouts) use ($from, $to): void {
                foreach ($layouts as $layout) {
                    $rewritten = $this->rewriteLayout($layout->layout_json, $from, $to);

                    if ($rewritten === $layout->layout_json) {
                        continue;
                    }

                    $layout->layout_json = $rewritten;
                    $layout->save();
                }
            });

        User::query()
            ->whereNotNull('homepage_widget_layout')
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($from, $to): void {
                foreach ($users as $user) {
                    $rewritten = $this->rewriteLayout($user->homepage_widget_layout, $from, $to);

                    if ($rewritten === $user->homepage_widget_layout) {
                        continue;
                    }

                    $user->homepage_widget_layout = $rewritten;
                    $user->save();
                }
            });
    }

    private function rewriteLayout(mixed $layout, string $from, string $to): mixed
    {
        if (! is_array($layout)) {
            return $layout;
        }

        return collect($layout)
            ->map(function ($widget) use ($from, $to) {
                if (! is_array($widget)) {
                    return $widget;
                }

                if (($widget['type'] ?? null) === $from) {
                    $widget['type'] = $to;
                }

                if (is_string($widget['id'] ?? null)) {
                    $widget['id'] = $this->renameWidgetId((string) $widget['id'], $from, $to);
                }

                return $widget;
            })
            ->values()
            ->all();
    }

    private function renameWidgetId(string $widgetId, string $from, string $to): string
    {
        return str_starts_with($widgetId, $from.'-')
            ? $to.'-'.substr($widgetId, strlen($from) + 1)
            : $widgetId;
    }
};
