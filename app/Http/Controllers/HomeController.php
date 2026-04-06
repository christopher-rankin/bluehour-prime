<?php

namespace App\Http\Controllers;

use App\Services\ArchiveStatsService;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HomeController extends Controller
{
    public function __construct(
        private readonly ArchiveStatsService $archiveStatsService,
        private readonly DashboardService $dashboardService,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return view('home', $user
            ? array_merge(
                $this->dashboardService->dashboardViewData($user, DashboardService::PAGE_HOME),
                [
                    'archiveStats' => $this->archiveStatsService->forUser($user),
                ]
            )
            : []);
    }

    public function updateLayout(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $validated = $request->validate([
            'layout' => ['required', 'array', 'min:1', 'max:24'],
            'authored_width_px' => ['nullable', 'integer', 'min:320', 'max:10000'],
            'layout.*.id' => ['required', 'string', 'max:120'],
            'layout.*.type' => ['required', 'string', Rule::in(array_merge(
                ['archive_stats'],
                $this->dashboardService->availableWidgetTypes(DashboardService::PAGE_HOME)
            ))],
            'layout.*.x' => ['required', 'integer', 'min:0', 'max:47'],
            'layout.*.y' => ['required', 'integer', 'min:0', 'max:800'],
            'layout.*.w' => ['required', 'integer', 'min:1', 'max:48'],
            'layout.*.h' => ['required', 'integer', 'min:1', 'max:240'],
            'layout.*.grid_version' => ['nullable', 'integer'],
        ]);

        $layout = array_values($validated['layout']);

        if ($message = $this->dashboardService->singleInstanceRuleMessage(DashboardService::PAGE_HOME, $layout)) {
            return response()->json([
                'message' => $message,
            ], 422);
        }

        $this->dashboardService->saveLayout(
            $user,
            DashboardService::PAGE_HOME,
            $layout,
            isset($validated['authored_width_px']) ? (int) $validated['authored_width_px'] : null
        );

        return response()->json([
            'saved' => true,
            'authored_width_px' => isset($validated['authored_width_px']) ? (int) $validated['authored_width_px'] : null,
            'updated_at' => $user->fresh()->updated_at?->toIso8601String(),
        ]);
    }

    public function stats(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $stats = $this->archiveStatsService->forUser($user);

        return response()->json([
            'last_login_text' => $stats['last_login_text'],
            'accessible_gallery_count_text' => number_format($stats['accessible_gallery_count']),
            'accessible_image_count_text' => number_format($stats['accessible_image_count']),
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function widget(Request $request, string $type)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $payload = $this->dashboardService->widgetMarkup($user, DashboardService::PAGE_HOME, $type);
        if (! $payload) {
            abort(404);
        }

        return response()->json($payload);
    }

    public function widgetInstance(Request $request, string $widgetId)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $payload = $this->dashboardService->widgetInstance(
            $user,
            DashboardService::PAGE_HOME,
            $widgetId,
            $request->input('exclude_image_id'),
            $request->input('exclude_image_uuid_v7')
        );

        if (! $payload) {
            abort(404);
        }

        return response()->json($payload);
    }

    public function updateWidgetSettings(Request $request, string $widgetId)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $layout = $this->dashboardService->effectiveDashboardLayout($user, DashboardService::PAGE_HOME);
        $widget = collect($layout)->firstWhere('id', $widgetId);
        if (! is_array($widget)) {
            return response()->json([
                'message' => 'That widget could not be found on your home page.',
            ], 404);
        }

        $widgetType = (string) ($widget['type'] ?? '');
        $data = $request->validate([
            'style_slug' => [
                'nullable',
                'string',
                Rule::exists('widget_card_styles', 'slug')->where(function ($query) use ($widgetType) {
                    $query->where('widget_type', $widgetType);
                }),
            ],
            'settings' => ['nullable', 'array'],
            'settings.gallery_id' => ['nullable', 'integer'],
            'settings.gallery_uuid_v7' => ['nullable', 'uuid'],
            'settings.title_mode' => ['nullable', 'string', Rule::in($this->dashboardService->archiveViewerTitleModes())],
            'settings.custom_title' => ['nullable', 'string', 'max:120'],
            'settings.recent_days' => ['nullable', 'integer', Rule::in($this->dashboardService->recentUploadDayOptions())],
            'settings.image_scope' => ['nullable', 'string', Rule::in($this->dashboardService->imageOfDaySources())],
            'settings.archive_source' => ['nullable', 'string', Rule::in($this->dashboardService->myArchivesSources())],
            'settings.card_size' => ['nullable', 'string', Rule::in(['s', 'm', 'l'])],
            'settings.transparent_background' => ['nullable', 'boolean'],
            'settings.show_shadow' => ['nullable', 'boolean'],
        ]);

        $payload = $this->dashboardService->updateWidgetSettings(
            $user,
            DashboardService::PAGE_HOME,
            $widgetId,
            $data['style_slug'] ?? null,
            (array) ($data['settings'] ?? [])
        );

        if (! $payload) {
            return response()->json([
                'message' => 'That widget could not be found on your home page.',
            ], 404);
        }

        return response()->json($payload);
    }
}
