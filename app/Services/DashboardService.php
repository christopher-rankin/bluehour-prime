<?php

namespace App\Services;

use App\Models\DashboardLayout;
use App\Models\DashboardWorkspace;
use App\Models\DashboardWidgetSetting;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\HomeWidgetPreference;
use App\Models\Image;
use App\Models\QuickUploadDraft;
use App\Models\StarRating;
use App\Models\User;
use App\Models\WidgetCardStyle;
use App\Models\WidgetPageAssignment;
use App\Support\GalleryHierarchy;
use App\Support\UuidV7;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class DashboardService
{
    public const PAGE_HOME = 'home';

    public const PAGE_MY_ARCHIVES = 'my_archives';

    public const PAGE_MY_IMAGES = 'my_images';

    private const GRID_VERSION = 3;

    private const ARCHIVE_VIEWER_TITLE_MODES = [
        'default',
        'gallery',
        'archive_gallery',
        'combined',
        'custom',
    ];

    private const RECENT_UPLOAD_DAY_OPTIONS = [1, 3, 7, 14];

    private const IMAGE_OF_DAY_SOURCES = [
        'owned',
        'shared',
        'all',
    ];

    private const MY_ARCHIVES_SOURCES = [
        'private',
        'public',
    ];

    private const MY_IMAGES_GRID_INITIAL_PAGE_SIZE = 60;

    private const MY_IMAGES_GRID_MAX_PAGE_SIZE = 120;

    private const PAGE_DEFINITIONS = [
        self::PAGE_HOME => [
            'label' => 'Home',
            'message_label' => 'home page',
            'storage_suffix' => 'home',
        ],
        self::PAGE_MY_ARCHIVES => [
            'label' => 'My Archives',
            'message_label' => 'My Archives page',
            'storage_suffix' => 'my-archives-page',
        ],
        self::PAGE_MY_IMAGES => [
            'label' => 'My Images',
            'message_label' => 'My Images page',
            'storage_suffix' => 'my-images',
        ],
    ];

    private const PAGE_WIDGET_TITLE_OVERRIDES = [
        self::PAGE_MY_IMAGES => [
            'recent_uploads' => 'Recent Uploads',
        ],
    ];

    private const WIDGET_DEFINITIONS = [
        'archive_updates' => [
            'title' => 'My Recent Archive Updates',
            'defaultW' => 24,
            'defaultH' => 16,
            'minW' => 7,
            'minH' => 7,
            'order' => 10,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => true,
        ],
        'quick_upload' => [
            'title' => 'Quick Upload',
            'defaultW' => 24,
            'defaultH' => 16,
            'minW' => 7,
            'minH' => 10,
            'order' => 20,
            'has_settings' => false,
            'has_refresh' => false,
            'single_instance' => false,
        ],
        'recent_uploads' => [
            'title' => 'My Recent Image Uploads',
            'defaultW' => 48,
            'defaultH' => 28,
            'minW' => 12,
            'minH' => 16,
            'order' => 30,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => true,
        ],
        'archive_selector' => [
            'title' => 'Archive Selector',
            'defaultW' => 16,
            'defaultH' => 20,
            'minW' => 10,
            'minH' => 14,
            'order' => 35,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => true,
        ],
        'archive_viewer' => [
            'title' => 'Archive Viewer',
            'defaultW' => 24,
            'defaultH' => 28,
            'minW' => 7,
            'minH' => 16,
            'order' => 40,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => false,
        ],
        'image_of_day' => [
            'title' => 'Random Image',
            'defaultW' => 24,
            'defaultH' => 24,
            'minW' => 6,
            'minH' => 16,
            'order' => 50,
            'has_settings' => true,
            'has_refresh' => true,
            'single_instance' => true,
        ],
        'my_archives' => [
            'title' => 'My Archives',
            'defaultW' => 24,
            'defaultH' => 20,
            'minW' => 10,
            'minH' => 12,
            'order' => 60,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => false,
        ],
        'archive_browser' => [
            'title' => 'Archive Browser',
            'defaultW' => 48,
            'defaultH' => 54,
            'minW' => 18,
            'minH' => 18,
            'order' => 65,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => true,
        ],
        'my_images_grid' => [
            'title' => 'Image Selector',
            'defaultW' => 32,
            'defaultH' => 36,
            'minW' => 16,
            'minH' => 18,
            'order' => 70,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => true,
        ],
        'image_inspector' => [
            'title' => 'Image Inspector',
            'defaultW' => 16,
            'defaultH' => 28,
            'minW' => 10,
            'minH' => 16,
            'order' => 75,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => true,
        ],
        'image_search' => [
            'title' => 'Image Search',
            'defaultW' => 16,
            'defaultH' => 14,
            'minW' => 12,
            'minH' => 12,
            'order' => 80,
            'has_settings' => false,
            'has_refresh' => false,
            'single_instance' => true,
        ],
        'debug_shared_context' => [
            'title' => 'Shared Context',
            'defaultW' => 16,
            'defaultH' => 18,
            'minW' => 10,
            'minH' => 12,
            'order' => 82,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => true,
        ],
        'debug_recent_events' => [
            'title' => 'Recent Events',
            'defaultW' => 16,
            'defaultH' => 18,
            'minW' => 10,
            'minH' => 12,
            'order' => 84,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => true,
        ],
        'debug_registered_widgets' => [
            'title' => 'Registered Widgets',
            'defaultW' => 16,
            'defaultH' => 18,
            'minW' => 10,
            'minH' => 12,
            'order' => 86,
            'has_settings' => true,
            'has_refresh' => false,
            'single_instance' => true,
        ],
    ];

    private const PAGE_DEFAULT_WIDGET_TYPES = [
        self::PAGE_HOME => [
            'archive_updates',
            'quick_upload',
            'recent_uploads',
            'archive_viewer',
            'image_of_day',
            'my_archives',
        ],
        self::PAGE_MY_ARCHIVES => [
            'archive_browser',
            'archive_updates',
            'quick_upload',
            'recent_uploads',
            'archive_viewer',
            'image_of_day',
            'my_archives',
        ],
        self::PAGE_MY_IMAGES => [
            'archive_selector',
            'my_images_grid',
            'image_inspector',
            'image_search',
            'debug_shared_context',
            'debug_recent_events',
            'debug_registered_widgets',
            'quick_upload',
            'recent_uploads',
            'archive_updates',
            'archive_viewer',
            'image_of_day',
            'my_archives',
        ],
    ];

    private const PAGE_DEFAULT_LAYOUTS = [
        self::PAGE_HOME => [
            ['id' => 'archive_updates-1', 'type' => 'archive_updates', 'x' => 0, 'y' => 0, 'w' => 24, 'h' => 16, 'grid_version' => self::GRID_VERSION],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 24, 'y' => 0, 'w' => 24, 'h' => 16, 'grid_version' => self::GRID_VERSION],
            ['id' => 'recent_uploads-1', 'type' => 'recent_uploads', 'x' => 0, 'y' => 16, 'w' => 48, 'h' => 28, 'grid_version' => self::GRID_VERSION],
        ],
        self::PAGE_MY_ARCHIVES => [
            ['id' => 'archive_browser-1', 'type' => 'archive_browser', 'x' => 0, 'y' => 0, 'w' => 48, 'h' => 54, 'grid_version' => self::GRID_VERSION],
        ],
        self::PAGE_MY_IMAGES => [
            ['id' => 'archive_selector-1', 'type' => 'archive_selector', 'x' => 0, 'y' => 0, 'w' => 16, 'h' => 20, 'grid_version' => self::GRID_VERSION],
            ['id' => 'image_search-1', 'type' => 'image_search', 'x' => 0, 'y' => 20, 'w' => 16, 'h' => 14, 'grid_version' => self::GRID_VERSION],
            ['id' => 'image_inspector-1', 'type' => 'image_inspector', 'x' => 0, 'y' => 34, 'w' => 16, 'h' => 24, 'grid_version' => self::GRID_VERSION],
            ['id' => 'my_images_grid-1', 'type' => 'my_images_grid', 'x' => 16, 'y' => 0, 'w' => 32, 'h' => 58, 'grid_version' => self::GRID_VERSION],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 0, 'y' => 58, 'w' => 16, 'h' => 14, 'grid_version' => self::GRID_VERSION],
            ['id' => 'recent_uploads-1', 'type' => 'recent_uploads', 'x' => 16, 'y' => 58, 'w' => 32, 'h' => 20, 'grid_version' => self::GRID_VERSION],
            ['id' => 'debug_shared_context-1', 'type' => 'debug_shared_context', 'x' => 0, 'y' => 78, 'w' => 16, 'h' => 18, 'grid_version' => self::GRID_VERSION],
            ['id' => 'debug_recent_events-1', 'type' => 'debug_recent_events', 'x' => 16, 'y' => 78, 'w' => 16, 'h' => 18, 'grid_version' => self::GRID_VERSION],
            ['id' => 'debug_registered_widgets-1', 'type' => 'debug_registered_widgets', 'x' => 32, 'y' => 78, 'w' => 16, 'h' => 18, 'grid_version' => self::GRID_VERSION],
        ],
    ];

    private const PAGE_WORKSPACE_SUPPORT = [
        self::PAGE_MY_IMAGES,
    ];

    private const PAGE_EVENT_CATALOGS = [
        self::PAGE_MY_IMAGES => [
            'archive.selected',
            'archive.cleared',
            'archive.created',
            'archive.updated',
            'image.selected',
            'image.cleared',
            'image.multiselect.changed',
            'search.submitted',
            'search.cleared',
            'filters.changed',
            'upload.started',
            'upload.progress',
            'upload.completed',
            'upload.failed',
            'batch.assignArchive.started',
            'batch.assignArchive.completed',
            'batch.delete.completed',
            'batch.tag.completed',
            'images.refresh.requested',
            'images.refreshed',
        ],
    ];

    private const WIDGET_TYPE_ALIASES = [
        'gallery_updates' => 'archive_updates',
    ];

    private const DASHBOARD_CACHE_TTL_HOURS = 24;

    private const DASHBOARD_GLOBAL_REVISION_CACHE_KEY = 'dashboard-service:global-revision';

    private ?array $widgetCustomTitleMap = null;

    public function __construct(
        private readonly ImageEngagementService $imageEngagementService,
        private readonly ThemeService $themeService,
    ) {
    }

    public function pageDefinitions(): array
    {
        return self::PAGE_DEFINITIONS;
    }

    public function pageKeys(): array
    {
        return array_keys(self::PAGE_DEFINITIONS);
    }

    public function widgetDefinitions(): array
    {
        return self::WIDGET_DEFINITIONS;
    }

    public function adminWidgetCatalog(): array
    {
        $customTitles = $this->widgetCustomTitleMap();

        return collect(self::WIDGET_DEFINITIONS)
            ->map(function (array $definition, string $widgetType) use ($customTitles): array {
                return [
                    'type' => $widgetType,
                    'title' => $this->defaultWidgetTitle($widgetType),
                    'default_title' => (string) ($definition['title'] ?? 'Widget'),
                    'custom_title' => $customTitles[$widgetType] ?? null,
                ];
            })
            ->sortBy(fn (array $widget): int => (int) (self::WIDGET_DEFINITIONS[$widget['type']]['order'] ?? 999))
            ->values()
            ->all();
    }

    public function widgetMeta(?string $pageKey = null): array
    {
        return $this->rememberGlobalDashboardCache(
            'widget-meta:'.($pageKey ?? 'all'),
            fn (): array => collect(self::WIDGET_DEFINITIONS)
                ->map(fn (array $definition, string $widgetType): array => [
                    'title' => $this->defaultWidgetTitle($widgetType, $pageKey),
                    'defaultW' => $definition['defaultW'],
                    'defaultH' => $definition['defaultH'],
                    'minW' => $definition['minW'],
                    'minH' => $definition['minH'],
                ])
                ->all()
        );
    }

    public function settingsEnabledWidgetTypes(): array
    {
        return collect(self::WIDGET_DEFINITIONS)
            ->filter(fn (array $definition): bool => (bool) ($definition['has_settings'] ?? false))
            ->keys()
            ->values()
            ->all();
    }

    public function refreshEnabledWidgetTypes(): array
    {
        return collect(self::WIDGET_DEFINITIONS)
            ->filter(fn (array $definition): bool => (bool) ($definition['has_refresh'] ?? false))
            ->keys()
            ->values()
            ->all();
    }

    public function pageDefinition(string $pageKey): array
    {
        if (! isset(self::PAGE_DEFINITIONS[$pageKey])) {
            throw new \InvalidArgumentException("Unknown dashboard page [{$pageKey}].");
        }

        return self::PAGE_DEFINITIONS[$pageKey];
    }

    public function pageLabel(string $pageKey): string
    {
        return $this->pageDefinition($pageKey)['label'];
    }

    public function pageSupportsWorkspaces(string $pageKey): bool
    {
        return in_array($pageKey, self::PAGE_WORKSPACE_SUPPORT, true);
    }

    public function availableWidgetTypes(string $pageKey): array
    {
        $this->pageDefinition($pageKey);

        return $this->rememberGlobalDashboardCache(
            'available-widget-types:'.$pageKey,
            function () use ($pageKey): array {
                $configuredTypes = WidgetPageAssignment::query()
                    ->where('page_key', $pageKey)
                    ->pluck('widget_type')
                    ->map(fn ($type): string => $this->canonicalWidgetType((string) $type))
                    ->filter(fn ($type): bool => is_string($type) && isset(self::WIDGET_DEFINITIONS[$type]))
                    ->values()
                    ->all();

                $types = count($configuredTypes) > 0
                    ? $configuredTypes
                    : (self::PAGE_DEFAULT_WIDGET_TYPES[$pageKey] ?? []);

                return collect($types)
                    ->unique()
                    ->sortBy(fn (string $type): int => (int) (self::WIDGET_DEFINITIONS[$type]['order'] ?? 999))
                    ->values()
                    ->all();
            }
        );
    }

    public function workspacesForPage(User $user, string $pageKey): array
    {
        if (! $this->pageSupportsWorkspaces($pageKey)) {
            return [];
        }

        return $this->rememberUserPageDashboardCache(
            $user,
            $pageKey,
            'workspaces',
            fn (): array => $user->dashboardWorkspaces()
                ->where('page_key', $pageKey)
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get()
                ->map(fn (DashboardWorkspace $workspace): array => [
                    'id' => (int) $workspace->id,
                    'name' => $workspace->name,
                    'is_active' => (bool) $workspace->is_active,
                    'authored_width_px' => $this->normalizedDashboardAuthoredWidth($workspace->authored_width_px),
                    'updated_at' => $workspace->updated_at?->toIso8601String(),
                ])
                ->values()
                ->all()
        );
    }

    public function widgetOptionsForPage(string $pageKey): array
    {
        return $this->rememberGlobalDashboardCache(
            'widget-options:'.$pageKey,
            fn (): array => collect($this->availableWidgetTypes($pageKey))
                ->map(fn (string $type): array => [
                    'type' => $type,
                    'label' => $this->defaultWidgetTitle($type, $pageKey),
                ])
                ->values()
                ->all()
        );
    }

    public function widgetAssignmentsByPage(): array
    {
        return $this->rememberGlobalDashboardCache('widget-assignments-by-page', function (): array {
            $pages = [];

            foreach ($this->pageKeys() as $pageKey) {
                $pages[$pageKey] = $this->availableWidgetTypes($pageKey);
            }

            return $pages;
        });
    }

    public function updateWidgetAssignments(array $assignments): void
    {
        foreach ($this->pageKeys() as $pageKey) {
            $widgetTypes = collect($assignments[$pageKey] ?? [])
                ->map(fn ($type): string => $this->canonicalWidgetType((string) $type))
                ->filter(fn ($type): bool => is_string($type) && isset(self::WIDGET_DEFINITIONS[$type]))
                ->unique()
                ->values()
                ->all();

            WidgetPageAssignment::query()->where('page_key', $pageKey)->delete();

            foreach ($widgetTypes as $widgetType) {
                WidgetPageAssignment::query()->create([
                    'page_key' => $pageKey,
                    'widget_type' => $widgetType,
                ]);
            }
        }

        $this->bumpGlobalDashboardRevision();
    }

    public function updateWidgetCustomTitles(array $customTitles): void
    {
        $normalized = collect($customTitles)
            ->mapWithKeys(function ($title, $widgetType): array {
                return [
                    $this->canonicalWidgetType((string) $widgetType) => trim((string) $title),
                ];
            })
            ->filter(fn (string $title, string $widgetType): bool => isset(self::WIDGET_DEFINITIONS[$widgetType]))
            ->all();

        foreach (array_keys(self::WIDGET_DEFINITIONS) as $widgetType) {
            $title = $normalized[$widgetType] ?? '';

            if ($title === '') {
                DashboardWidgetSetting::query()->where('widget_type', $widgetType)->delete();
                continue;
            }

            DashboardWidgetSetting::query()->updateOrCreate(
                ['widget_type' => $widgetType],
                ['custom_title' => Str::limit($title, 120, '')]
            );
        }

        $this->widgetCustomTitleMap = null;
        $this->bumpGlobalDashboardRevision();
    }

    public function singleInstanceMessagesForPage(string $pageKey): array
    {
        $pageDefinition = $this->pageDefinition($pageKey);

        return $this->rememberGlobalDashboardCache(
            'single-instance-messages:'.$pageKey,
            fn (): array => collect(self::WIDGET_DEFINITIONS)
                ->filter(fn (array $definition): bool => (bool) ($definition['single_instance'] ?? false))
                ->mapWithKeys(function (array $definition, string $widgetType) use ($pageDefinition, $pageKey): array {
                    return [
                        $widgetType => 'Only one '.$this->defaultWidgetTitle($widgetType, $pageKey).' widget can be added to the '.$pageDefinition['message_label'].'.',
                    ];
                })
                ->all()
        );
    }

    public function defaultLayoutForPage(string $pageKey): array
    {
        return $this->rememberGlobalDashboardCache(
            'default-layout:'.$pageKey,
            function () use ($pageKey): array {
                $allowedTypes = $this->availableWidgetTypes($pageKey);
                $defaultLayout = collect(self::PAGE_DEFAULT_LAYOUTS[$pageKey] ?? [])
                    ->filter(fn (array $widget): bool => in_array($widget['type'] ?? '', $allowedTypes, true))
                    ->values()
                    ->all();

                if (count($defaultLayout) > 0) {
                    return $this->augmentLayoutForPage($pageKey, $defaultLayout, $allowedTypes);
                }

                return $this->augmentLayoutForPage($pageKey, $this->fallbackDefaultLayout($allowedTypes), $allowedTypes);
            }
        );
    }

    public function effectiveDashboardLayout(User $user, string $pageKey): array
    {
        return $this->rememberUserPageDashboardCache(
            $user,
            $pageKey,
            'effective-layout',
            function () use ($user, $pageKey): array {
                $layout = DashboardLayout::query()
                    ->where('user_uuid_v7', $user->uuid_v7)
                    ->where('page_key', $pageKey)
                    ->value('layout_json');

                if (! is_array($layout) && $pageKey === self::PAGE_HOME) {
                    $layout = $user->homepage_widget_layout;
                }

                $layout = $this->sanitizeStoredLayout($pageKey, $layout);

                if (count($layout) === 0) {
                    return $this->defaultLayoutForPage($pageKey);
                }

                return $this->augmentLayoutForPage($pageKey, $layout, $this->availableWidgetTypes($pageKey));
            }
        );
    }

    public function dashboardViewData(User $user, string $pageKey, array $context = []): array
    {
        $widgetCardStyles = $this->widgetCardStyles();
        $activeWorkspace = $this->activeWorkspace($user, $pageKey);
        $dashboardLayout = $this->effectiveDashboardLayout($user, $pageKey);
        $dashboardAuthoredWidthPx = $this->effectiveDashboardAuthoredWidth($user, $pageKey, $activeWorkspace);
        $dashboardDefaultLayout = $this->defaultLayoutForPage($pageKey);
        $widgetPreferences = $this->widgetPreferences($user, $pageKey, $widgetCardStyles, $dashboardLayout);
        $pageContext = $this->initialPageContext($user, $pageKey, $context, $activeWorkspace);
        $dashboardWidgetTitles = collect($dashboardLayout)
            ->mapWithKeys(function (array $widget) use ($user, $pageKey, $widgetPreferences, $pageContext): array {
                $widgetId = (string) ($widget['id'] ?? '');
                $widgetType = $this->canonicalWidgetType((string) ($widget['type'] ?? ''));
                $preference = $widgetPreferences[$widgetId] ?? [
                    'widget_id' => $widgetId,
                    'widget_type' => $widgetType,
                    'style_slug' => null,
                    'settings' => $this->normalizedWidgetSettings($user, $widgetType, []),
                ];

                return [
                    $widgetId => $this->widgetTitle($user, $pageKey, $widgetType, $preference, $pageContext),
                ];
            })
            ->all();

        return [
            'dashboardPageKey' => $pageKey,
            'dashboardPageLabel' => $this->pageLabel($pageKey),
            'dashboardPageId' => $this->pageIdentifier($pageKey),
            'dashboardLayoutId' => $this->pageLayoutIdentifier($user, $pageKey),
            'dashboardPageContext' => $pageContext,
            'dashboardEventCatalog' => self::PAGE_EVENT_CATALOGS[$pageKey] ?? [],
            'dashboardStorageKeySuffix' => $this->pageDefinition($pageKey)['storage_suffix'],
            'dashboardLayout' => $dashboardLayout,
            'dashboardAuthoredWidthPx' => $dashboardAuthoredWidthPx,
            'dashboardDefaultLayout' => $dashboardDefaultLayout,
            'dashboardWidgetMeta' => $this->widgetMeta($pageKey),
            'dashboardWidgetTitles' => $dashboardWidgetTitles,
            'dashboardWidgetOptions' => $this->widgetOptionsForPage($pageKey),
            'dashboardAvailableWidgetTypes' => $this->availableWidgetTypes($pageKey),
            'dashboardSettingsWidgetTypes' => $this->settingsEnabledWidgetTypes(),
            'dashboardRefreshWidgetTypes' => $this->refreshEnabledWidgetTypes(),
            'singleInstanceWidgetMessages' => $this->singleInstanceMessagesForPage($pageKey),
            'dashboardWorkspaceEnabled' => $this->pageSupportsWorkspaces($pageKey),
            'dashboardWorkspaces' => $this->workspacesForPage($user, $pageKey),
            'dashboardActiveWorkspaceId' => $activeWorkspace?->id,
            'widgetCardStyles' => $widgetCardStyles,
            'widgetPreferences' => $widgetPreferences,
            'viewableGalleries' => $this->viewableGalleryOptions($user),
        ];
    }

    public function saveWorkspace(
        User $user,
        string $pageKey,
        string $name,
        array $layout,
        array $widgetPreferences,
        array $context,
        ?int $workspaceId = null,
        ?int $authoredWidthPx = null,
    ): ?array {
        if (! $this->pageSupportsWorkspaces($pageKey)) {
            throw new \InvalidArgumentException("Workspaces are not supported on page [{$pageKey}].");
        }

        $layout = $this->sanitizeStoredLayout($pageKey, $layout);
        if (count($layout) === 0) {
            $layout = $this->defaultLayoutForPage($pageKey);
        }

        $normalizedPreferences = $this->normalizedWorkspaceWidgetPreferences($user, $pageKey, $layout, $widgetPreferences);
        $normalizedAuthoredWidthPx = $this->normalizedDashboardAuthoredWidth($authoredWidthPx);
        $workspace = null;

        if ($workspaceId) {
            $workspace = DashboardWorkspace::query()
                ->where('id', $workspaceId)
                ->where('user_uuid_v7', $user->uuid_v7)
                ->where('page_key', $pageKey)
                ->first();

            if (! $workspace) {
                return null;
            }

            $workspace->forceFill([
                'is_active' => true,
                'layout_json' => $layout,
                'authored_width_px' => $normalizedAuthoredWidthPx,
                'widget_preferences_json' => $normalizedPreferences,
                'context_json' => $this->normalizedPageContext($user, $pageKey, $context, $workspace),
            ])->save();
        } else {
            $normalizedContext = $this->normalizedPageContext($user, $pageKey, $context);
            $workspaceName = Str::limit(trim($name), 120, '');

            $workspace = DashboardWorkspace::query()->updateOrCreate(
                [
                    'user_uuid_v7' => $user->uuid_v7,
                    'page_key' => $pageKey,
                    'name' => $workspaceName,
                ],
                [
                    'is_active' => true,
                    'layout_json' => $layout,
                    'authored_width_px' => $normalizedAuthoredWidthPx,
                    'widget_preferences_json' => $normalizedPreferences,
                    'context_json' => $normalizedContext,
                ]
            );
        }

        $this->applyWorkspaceSnapshot($user, $pageKey, $workspace);
        $this->bumpUserPageDashboardRevision($user, $pageKey);

        return $this->workspacePayload($user, $pageKey, $workspace);
    }

    public function activateWorkspace(User $user, string $pageKey, int $workspaceId): ?array
    {
        if (! $this->pageSupportsWorkspaces($pageKey)) {
            return null;
        }

        $workspace = DashboardWorkspace::query()
            ->where('id', $workspaceId)
            ->where('user_uuid_v7', $user->uuid_v7)
            ->where('page_key', $pageKey)
            ->first();

        if (! $workspace) {
            return null;
        }

        $this->applyWorkspaceSnapshot($user, $pageKey, $workspace);
        $this->bumpUserPageDashboardRevision($user, $pageKey);

        return $this->workspacePayload($user, $pageKey, $workspace);
    }

    public function updateActiveWorkspaceContext(User $user, string $pageKey, array $context): bool
    {
        $workspace = $this->activeWorkspace($user, $pageKey);
        if (! $workspace) {
            return false;
        }

        $workspace->forceFill([
            'context_json' => $this->normalizedPageContext($user, $pageKey, $context, $workspace),
        ])->save();

        $this->bumpUserPageDashboardRevision($user, $pageKey);

        return true;
    }

    public function saveLayout(User $user, string $pageKey, array $layout, ?int $authoredWidthPx = null): void
    {
        $normalizedLayout = array_values(collect($layout)
            ->map(function ($widget): array {
                if (! is_array($widget)) {
                    return [];
                }

                $widgetType = $this->canonicalWidgetType((string) ($widget['type'] ?? ''));
                $widgetId = (string) ($widget['id'] ?? '');

                if ($widgetId !== '' && str_starts_with($widgetId, 'gallery_updates-')) {
                    $widgetId = 'archive_updates-'.substr($widgetId, strlen('gallery_updates-'));
                }

                return [
                    ...$widget,
                    'id' => $widgetId,
                    'type' => $widgetType,
                ];
            })
            ->filter(fn (array $widget): bool => ($widget['type'] ?? '') !== '')
            ->all());

        DashboardLayout::query()->updateOrCreate(
            [
                'user_uuid_v7' => $user->uuid_v7,
                'page_key' => $pageKey,
            ],
            [
                'layout_json' => $normalizedLayout,
                'authored_width_px' => $this->normalizedDashboardAuthoredWidth($authoredWidthPx),
            ]
        );

        if ($pageKey === self::PAGE_HOME) {
            $user->homepage_widget_layout = $normalizedLayout;
            $user->save();
        }

        $this->syncWidgetPreferences($user, $pageKey, $normalizedLayout);
        $this->bumpUserPageDashboardRevision($user, $pageKey);
    }

    private function effectiveDashboardAuthoredWidth(User $user, string $pageKey, ?DashboardWorkspace $workspace = null): ?int
    {
        return $this->rememberUserPageDashboardCache(
            $user,
            $pageKey,
            'effective-authored-width',
            function () use ($user, $pageKey, $workspace): ?int {
                if ($workspace) {
                    return $this->normalizedDashboardAuthoredWidth($workspace->authored_width_px);
                }

                $authoredWidth = DashboardLayout::query()
                    ->where('user_uuid_v7', $user->uuid_v7)
                    ->where('page_key', $pageKey)
                    ->value('authored_width_px');

                return $this->normalizedDashboardAuthoredWidth($authoredWidth);
            }
        );
    }

    private function normalizedDashboardAuthoredWidth(null|int|string $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        return max(320, min(10000, (int) $value));
    }

    public function singleInstanceRuleMessage(string $pageKey, array $layout): ?string
    {
        $messages = $this->singleInstanceMessagesForPage($pageKey);

        foreach ($messages as $widgetType => $message) {
            $count = collect($layout)
                ->filter(fn ($widget): bool => $this->canonicalWidgetType((string) ($widget['type'] ?? '')) === $widgetType)
                ->count();
            if ($count > 1) {
                return $message;
            }
        }

        return null;
    }

    private function pageIdentifier(string $pageKey): string
    {
        return str_replace('_', '-', $pageKey);
    }

    private function pageLayoutIdentifier(User $user, string $pageKey): string
    {
        return $this->rememberUserPageDashboardCache(
            $user,
            $pageKey,
            'layout-identifier',
            function () use ($user, $pageKey): string {
                $layoutId = DashboardLayout::query()
                    ->where('user_uuid_v7', $user->uuid_v7)
                    ->where('page_key', $pageKey)
                    ->value('id');

                return $layoutId
                    ? 'user-layout-'.$layoutId
                    : 'default-layout-'.$this->pageIdentifier($pageKey).'-'.$user->id;
            }
        );
    }

    private function pageContextLayoutIdentifier(User $user, string $pageKey, ?DashboardWorkspace $workspace = null): string
    {
        if ($workspace) {
            return 'workspace-'.$workspace->id;
        }

        return $this->pageLayoutIdentifier($user, $pageKey);
    }

    private function activeWorkspace(User $user, string $pageKey): ?DashboardWorkspace
    {
        if (! $this->pageSupportsWorkspaces($pageKey)) {
            return null;
        }

        $workspaceId = $this->rememberUserPageDashboardCache(
            $user,
            $pageKey,
            'active-workspace',
            fn (): ?int => DashboardWorkspace::query()
                ->where('user_uuid_v7', $user->uuid_v7)
                ->where('page_key', $pageKey)
                ->where('is_active', true)
                ->value('id')
        );

        if (! is_numeric($workspaceId) || (int) $workspaceId < 1) {
            return null;
        }

        return DashboardWorkspace::query()
            ->where('id', (int) $workspaceId)
            ->where('user_uuid_v7', $user->uuid_v7)
            ->where('page_key', $pageKey)
            ->first();
    }

    private function initialPageContext(
        User $user,
        string $pageKey,
        array $context = [],
        ?DashboardWorkspace $workspace = null,
    ): array
    {
        if ($pageKey !== self::PAGE_MY_IMAGES) {
            return [];
        }

        if (is_array($context['pageContext'] ?? null) && count($context['pageContext']) > 0) {
            return $this->normalizedPageContext($user, $pageKey, $context['pageContext'], $workspace);
        }

        if ($workspace && is_array($workspace->context_json)) {
            return $this->normalizedPageContext($user, $pageKey, $workspace->context_json, $workspace);
        }

        $imageSearch = $context['imageSearch'] ?? $this->buildImageSearchPayload($user);
        $archiveId = isset($imageSearch['gallery_id']) ? (int) $imageSearch['gallery_id'] : null;
        $searchText = trim((string) ($imageSearch['title'] ?? ''));

        return [
            'page' => [
                'id' => $this->pageIdentifier($pageKey),
                'layoutId' => $this->pageContextLayoutIdentifier($user, $pageKey, $workspace),
            ],
            'selection' => [
                'archiveId' => $archiveId ?: null,
                'imageId' => null,
                'imageIds' => [],
            ],
            'search' => [
                'text' => $searchText,
                'archiveId' => $archiveId ?: null,
                'filters' => [
                    'extensions' => [],
                    'filenameContains' => $searchText,
                    'dateTakenFrom' => null,
                    'dateTakenTo' => null,
                    'cameraModel' => [],
                    'lensModel' => [],
                    'tags' => [],
                ],
            ],
            'archiveSearch' => [
                'titleFilters' => [],
                'scope' => 'all',
            ],
            'view' => [
                'sortBy' => 'date_uploaded',
                'sortDirection' => 'desc',
                'page' => 1,
                'pageSize' => 50,
                'layoutMode' => 'grid',
                'imageGridLoadedPages' => 1,
                'imageGridPageSize' => self::MY_IMAGES_GRID_INITIAL_PAGE_SIZE,
            ],
            'upload' => [
                'targetArchiveId' => null,
            ],
        ];
    }

    private function normalizedPageContext(
        User $user,
        string $pageKey,
        array $context = [],
        ?DashboardWorkspace $workspace = null,
    ): array {
        $defaults = $this->initialPageContextWithoutWorkspace($user, $pageKey);
        if (count($defaults) === 0) {
            return [];
        }

        $merged = $this->mergeContextState($defaults, $context);
        $merged['page']['id'] = $this->pageIdentifier($pageKey);
        $merged['page']['layoutId'] = $this->pageContextLayoutIdentifier($user, $pageKey, $workspace);

        return $merged;
    }

    private function initialPageContextWithoutWorkspace(User $user, string $pageKey): array
    {
        if ($pageKey !== self::PAGE_MY_IMAGES) {
            return [];
        }

        return [
            'page' => [
                'id' => $this->pageIdentifier($pageKey),
                'layoutId' => $this->pageLayoutIdentifier($user, $pageKey),
            ],
            'selection' => [
                'archiveId' => null,
                'imageId' => null,
                'imageIds' => [],
            ],
            'search' => [
                'text' => '',
                'archiveId' => null,
                'filters' => [
                    'extensions' => [],
                    'filenameContains' => '',
                    'dateTakenFrom' => null,
                    'dateTakenTo' => null,
                    'cameraModel' => [],
                    'lensModel' => [],
                    'tags' => [],
                ],
            ],
            'archiveSearch' => [
                'titleFilters' => [],
                'scope' => 'all',
            ],
            'view' => [
                'sortBy' => 'date_uploaded',
                'sortDirection' => 'desc',
                'page' => 1,
                'pageSize' => 50,
                'layoutMode' => 'grid',
                'imageGridLoadedPages' => 1,
                'imageGridPageSize' => self::MY_IMAGES_GRID_INITIAL_PAGE_SIZE,
            ],
            'upload' => [
                'targetArchiveId' => null,
            ],
        ];
    }

    private function mergeContextState(array $base, array $patch): array
    {
        foreach ($patch as $key => $value) {
            if (
                isset($base[$key])
                && is_array($base[$key])
                && is_array($value)
                && ! array_is_list($base[$key])
                && ! array_is_list($value)
            ) {
                $base[$key] = $this->mergeContextState($base[$key], $value);
                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }

    private function normalizedWorkspaceWidgetPreferences(
        User $user,
        string $pageKey,
        array $layout,
        array $widgetPreferences,
    ): array {
        $styles = WidgetCardStyle::query()
            ->whereIn(
                'widget_type',
                collect($layout)->pluck('type')->filter()->map(fn ($type): string => $this->canonicalWidgetType((string) $type))->unique()->values()
            )
            ->get()
            ->groupBy(fn (WidgetCardStyle $style): string => $this->canonicalWidgetType((string) $style->widget_type));

        return collect($layout)
            ->mapWithKeys(function (array $widget) use ($user, $widgetPreferences, $styles): array {
                $widgetId = (string) ($widget['id'] ?? '');
                $widgetType = $this->canonicalWidgetType((string) ($widget['type'] ?? ''));
                if ($widgetId === '' || $widgetType === '') {
                    return [];
                }

                $rawPreference = $widgetPreferences[$widgetId] ?? [];
                $styleSlug = (string) ($rawPreference['style_slug'] ?? '');
                $style = $styles->get($widgetType, collect())->firstWhere('slug', $styleSlug)
                    ?: $styles->get($widgetType, collect())->firstWhere('is_default', true);

                return [
                    $widgetId => [
                        'widget_id' => $widgetId,
                        'widget_type' => $widgetType,
                        'style_slug' => $style?->slug,
                        'settings' => $this->normalizedWidgetSettings($user, $widgetType, (array) ($rawPreference['settings'] ?? [])),
                    ],
                ];
            })
            ->all();
    }

    private function applyWorkspaceSnapshot(User $user, string $pageKey, DashboardWorkspace $workspace): void
    {
        DashboardWorkspace::query()
            ->where('user_uuid_v7', $user->uuid_v7)
            ->where('page_key', $pageKey)
            ->where('id', '!=', $workspace->id)
            ->update(['is_active' => false]);

        $layout = $this->sanitizeStoredLayout($pageKey, (array) ($workspace->layout_json ?? []));
        if (count($layout) === 0) {
            $layout = $this->defaultLayoutForPage($pageKey);
        }

        $normalizedPreferences = $this->normalizedWorkspaceWidgetPreferences(
            $user,
            $pageKey,
            $layout,
            is_array($workspace->widget_preferences_json) ? $workspace->widget_preferences_json : []
        );
        $normalizedContext = $this->normalizedPageContext(
            $user,
            $pageKey,
            is_array($workspace->context_json) ? $workspace->context_json : [],
            $workspace
        );

        $workspace->forceFill([
            'is_active' => true,
            'layout_json' => $layout,
            'authored_width_px' => $this->normalizedDashboardAuthoredWidth($workspace->authored_width_px),
            'widget_preferences_json' => $normalizedPreferences,
            'context_json' => $normalizedContext,
        ])->save();

        $this->saveLayout($user, $pageKey, $layout, $workspace->authored_width_px);
        $this->replaceWidgetPreferences($user, $pageKey, $layout, $normalizedPreferences);
    }

    private function replaceWidgetPreferences(User $user, string $pageKey, array $layout, array $widgetPreferences): void
    {
        $styleMap = WidgetCardStyle::query()
            ->whereIn(
                'widget_type',
                collect($layout)->pluck('type')->filter()->map(fn ($type): string => $this->canonicalWidgetType((string) $type))->unique()->values()
            )
            ->get()
            ->keyBy(fn (WidgetCardStyle $style): string => $this->canonicalWidgetType((string) $style->widget_type).'::'.$style->slug);

        $widgetIds = collect($layout)->pluck('id')->filter()->values()->all();

        foreach ($layout as $widget) {
            $widgetId = (string) ($widget['id'] ?? '');
            $widgetType = $this->canonicalWidgetType((string) ($widget['type'] ?? ''));
            if ($widgetId === '' || $widgetType === '') {
                continue;
            }

            $preference = $widgetPreferences[$widgetId] ?? [
                'style_slug' => null,
                'settings' => [],
            ];
            $styleSlug = $preference['style_slug'] ?? null;
            $style = $styleSlug ? $styleMap->get($widgetType.'::'.$styleSlug) : $this->defaultWidgetCardStyle($widgetType);

            HomeWidgetPreference::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'user_uuid_v7' => $user->uuid_v7,
                    'page_key' => $pageKey,
                    'widget_id' => $widgetId,
                ],
                [
                    'widget_type' => $widgetType,
                    'widget_card_style_id' => $style?->id,
                    'settings_json' => $this->normalizedWidgetSettings($user, $widgetType, (array) ($preference['settings'] ?? [])),
                ]
            );
        }

        HomeWidgetPreference::query()
            ->where('user_id', $user->id)
            ->where('user_uuid_v7', $user->uuid_v7)
            ->where('page_key', $pageKey)
            ->whereNotIn('widget_id', $widgetIds)
            ->delete();
    }

    private function workspacePayload(User $user, string $pageKey, DashboardWorkspace $workspace): array
    {
        return [
            'workspace' => [
                'id' => (int) $workspace->id,
                'name' => $workspace->name,
                'is_active' => (bool) $workspace->is_active,
                'authored_width_px' => $this->normalizedDashboardAuthoredWidth($workspace->authored_width_px),
                'updated_at' => $workspace->updated_at?->toIso8601String(),
            ],
            'workspaces' => $this->workspacesForPage($user, $pageKey),
            'layout' => $this->sanitizeStoredLayout($pageKey, (array) ($workspace->layout_json ?? [])),
            'authored_width_px' => $this->normalizedDashboardAuthoredWidth($workspace->authored_width_px),
            'widget_preferences' => $this->normalizedWorkspaceWidgetPreferences(
                $user,
                $pageKey,
                $this->sanitizeStoredLayout($pageKey, (array) ($workspace->layout_json ?? [])),
                is_array($workspace->widget_preferences_json) ? $workspace->widget_preferences_json : []
            ),
            'context' => $this->normalizedPageContext(
                $user,
                $pageKey,
                is_array($workspace->context_json) ? $workspace->context_json : [],
                $workspace
            ),
        ];
    }

    private function syncActiveWorkspaceSnapshot(User $user, string $pageKey, ?array $layout = null): void
    {
        $workspace = $this->activeWorkspace($user, $pageKey);
        if (! $workspace) {
            return;
        }

        $effectiveLayout = $layout ? $this->sanitizeStoredLayout($pageKey, $layout) : $this->effectiveDashboardLayout($user, $pageKey);
        $widgetPreferences = $this->widgetPreferences($user, $pageKey, $this->widgetCardStyles());

        $workspace->forceFill([
            'layout_json' => $effectiveLayout,
            'authored_width_px' => $this->normalizedDashboardAuthoredWidth($workspace->authored_width_px),
            'widget_preferences_json' => $this->normalizedWorkspaceWidgetPreferences($user, $pageKey, $effectiveLayout, $widgetPreferences),
        ])->save();
    }

    public function widgetMarkup(User $user, string $pageKey, string $type, array $context = []): ?array
    {
        $type = $this->canonicalWidgetType($type);

        if (! $this->isWidgetAllowedOnPage($pageKey, $type)) {
            return null;
        }

        $preference = $this->singleInstanceWidgetPreferenceByType($user, $pageKey, $type);

        return [
            'type' => $type,
            'html' => $this->renderWidgetBody($user, $pageKey, $type, $preference, $context),
        ];
    }

    public function widgetInstance(
        User $user,
        string $pageKey,
        string $widgetId,
        mixed $excludeImageId = null,
        mixed $excludeImageUuid = null,
        array $context = [],
        ?int $page = null,
        ?int $perPage = null,
    ): ?array {
        $layout = $this->effectiveDashboardLayout($user, $pageKey);
        $widget = collect($layout)->firstWhere('id', $widgetId);
        if (! is_array($widget)) {
            return null;
        }

        $preferences = $this->widgetPreferences($user, $pageKey, $this->widgetCardStyles());
        $preference = $preferences[$widgetId] ?? [
            'widget_id' => $widgetId,
            'widget_type' => $this->canonicalWidgetType((string) ($widget['type'] ?? '')),
            'style_slug' => null,
            'settings' => $this->normalizedWidgetSettings($user, (string) ($widget['type'] ?? ''), []),
        ];

        $widgetType = $this->canonicalWidgetType((string) ($widget['type'] ?? ''));
        $html = $widgetType === 'image_of_day'
            ? view('home.widgets.image-of-day', [
                'imageOfDay' => $this->imageOfDayPayload(
                    $user,
                    $preference,
                    $this->resolveModelPrimaryKey(Image::class, $excludeImageId, $excludeImageUuid)
                ),
            ])->render()
            : ($widgetType === 'my_images_grid'
                ? (function () use ($user, $context, $page, $perPage) {
                    $filters = $this->resolvedMyImagesGridFilters($context);

                    return view('library.widgets.my-images-grid', $this->myImagesGridViewData(
                        $user,
                        $filters['archive_id'],
                        $filters['search_text'],
                        $filters['selected_image_id'],
                        $page,
                        $perPage
                    ))->render();
                })()
                : $this->renderWidgetBody($user, $pageKey, $widgetType, $preference, $context));

        return [
            'widget_id' => $widgetId,
            'type' => $widgetType,
            'title' => $this->widgetTitle($user, $pageKey, $widgetType, $preference, $context),
            'preference' => $preference,
            'html' => $html,
        ];
    }

    public function updateWidgetSettings(
        User $user,
        string $pageKey,
        string $widgetId,
        ?string $styleSlug,
        array $settings,
    ): ?array {
        $layout = $this->effectiveDashboardLayout($user, $pageKey);
        $widget = collect($layout)->firstWhere('id', $widgetId);
        if (! is_array($widget)) {
            return null;
        }

        $widgetType = $this->canonicalWidgetType((string) ($widget['type'] ?? ''));
        $settings = $this->normalizedWidgetSettings($user, $widgetType, $settings);

        $style = $styleSlug
            ? WidgetCardStyle::query()->where('widget_type', $widgetType)->where('slug', $styleSlug)->first()
            : $this->defaultWidgetCardStyle($widgetType);

        $preference = HomeWidgetPreference::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'user_uuid_v7' => $user->uuid_v7,
                'page_key' => $pageKey,
                'widget_id' => $widgetId,
            ],
            [
                'widget_type' => $widgetType,
                'widget_card_style_id' => $style?->id,
                'settings_json' => $settings,
            ]
        );

        $payload = [
            'widget_id' => $preference->widget_id,
            'widget_type' => $preference->widget_type,
            'style_slug' => $style?->slug,
            'settings' => $settings,
        ];

        $this->bumpUserPageDashboardRevision($user, $pageKey);

        return [
            'saved' => true,
            'title' => $this->widgetTitle($user, $pageKey, $widgetType, $payload),
            'preference' => $payload,
            'html' => $this->renderWidgetBody($user, $pageKey, $widgetType, $payload),
        ];
    }

    public function archiveViewerTitleModes(): array
    {
        return self::ARCHIVE_VIEWER_TITLE_MODES;
    }

    public function recentUploadDayOptions(): array
    {
        return self::RECENT_UPLOAD_DAY_OPTIONS;
    }

    public function imageOfDaySources(): array
    {
        return self::IMAGE_OF_DAY_SOURCES;
    }

    public function myArchivesSources(): array
    {
        return self::MY_ARCHIVES_SOURCES;
    }

    public function archiveBrowserSections(?User $user): array
    {
        $galleries = $this->viewableGalleriesQuery($user)
            ->select([
                'id',
                'uuid_v7',
                'title',
                'slug',
                'description',
                'visibility',
                'owner_user_id',
                'owner_user_uuid_v7',
                'parent_gallery_uuid_v7',
                'updated_at',
                'preview_image_mime_type',
                'preview_image_size_bytes',
            ])
            ->with([
                'owner:id,uuid_v7,display_name',
                'parentGallery:uuid_v7,title,slug,owner_user_id,owner_user_uuid_v7',
            ])
            ->orderByDesc('updated_at')
            ->get()
            ->values();

        if (! $user) {
            return [[
                'key' => 'public',
                'title' => 'Public Archives',
                'empty_message' => 'No public archives are available yet.',
                'galleries' => $this->archiveBrowserForest($galleries->values()),
            ]];
        }

        return [
            [
                'key' => 'mine',
                'title' => 'My Archives',
                'empty_message' => 'You do not own any archives yet.',
                'galleries' => $this->archiveBrowserForest(
                    $galleries->filter(fn (Gallery $gallery) => $gallery->owner_user_uuid_v7 === $user->uuid_v7)->values()
                ),
            ],
            [
                'key' => 'shared',
                'title' => 'Shared Archives',
                'empty_message' => 'No private archives are currently shared with you.',
                'galleries' => $this->archiveBrowserForest(
                    $galleries
                        ->reject(fn (Gallery $gallery) => $gallery->owner_user_uuid_v7 === $user->uuid_v7)
                        ->where('visibility', 'restricted')
                        ->values()
                ),
            ],
            [
                'key' => 'public',
                'title' => 'Public Archives',
                'empty_message' => 'No public archives from other users are available right now.',
                'galleries' => $this->archiveBrowserForest(
                    $galleries
                        ->reject(fn (Gallery $gallery) => $gallery->owner_user_uuid_v7 === $user->uuid_v7)
                        ->where('visibility', 'public')
                        ->values()
                ),
            ],
        ];
    }

    public function widgetTitle(User $user, string $pageKey, string $widgetType, array $preference, array $context = []): string
    {
        $widgetType = $this->canonicalWidgetType($widgetType);

        if ($widgetType === 'my_images_grid') {
            return $this->myImagesGridWidgetTitle($user, $pageKey, $context);
        }

        if ($widgetType !== 'archive_viewer') {
            return $this->defaultWidgetTitle($widgetType, $pageKey);
        }

        $settings = $this->normalizedWidgetSettings($user, 'archive_viewer', (array) ($preference['settings'] ?? []));
        $galleryId = isset($settings['gallery_id']) ? (int) $settings['gallery_id'] : null;
        $galleryTitle = null;
        if ($galleryId) {
            $galleryTitle = $this->viewableGalleriesQuery($user)
                ->select(['id', 'title'])
                ->where('id', $galleryId)
                ->value('title');
        }

        return $this->archiveViewerWidgetTitle($settings, is_string($galleryTitle) ? $galleryTitle : null);
    }

    public function renderWidgetBody(User $user, string $pageKey, string $widgetType, array $preference, array $context = []): string
    {
        $widgetType = $this->canonicalWidgetType($widgetType);

        if ($widgetType === 'archive_viewer') {
            return view('home.widgets.archive-viewer', [
                'archiveViewer' => $this->archiveViewerPayload($user, $preference),
            ])->render();
        }

        if ($widgetType === 'archive_selector') {
            return view('library.widgets.archive-selector', [
                'archives' => $this->archiveSelectorPayload($user),
            ])->render();
        }

        if ($widgetType === 'archive_updates') {
            return view('home.widgets.archive-updates', [
                'galleryUpdates' => $this->galleryUpdatesPayload($user, (array) ($preference['settings'] ?? [])),
            ])->render();
        }

        if ($widgetType === 'recent_uploads') {
            $settings = $this->normalizedWidgetSettings($user, 'recent_uploads', (array) ($preference['settings'] ?? []));

            return view('home.widgets.recent-uploads', [
                'recentUploads' => $this->recentUploadLinks($user, $settings),
                'isPersonalUploads' => true,
            ])->render();
        }

        if ($widgetType === 'image_of_day') {
            return view('home.widgets.image-of-day', [
                'imageOfDay' => $this->imageOfDayPayload($user, $preference),
            ])->render();
        }

        if ($widgetType === 'my_archives') {
            $settings = $this->normalizedWidgetSettings($user, 'my_archives', (array) ($preference['settings'] ?? []));

            return view('home.widgets.my-archives', [
                'myArchives' => $this->myArchivesPayload($user, $settings),
                'archiveSource' => $settings['archive_source'] ?? 'private',
            ])->render();
        }

        if ($widgetType === 'archive_browser') {
            return view('galleries.widgets.archive-browser', [
                'archiveSections' => $this->archiveBrowserSections($user),
            ])->render();
        }

        if ($widgetType === 'quick_upload') {
            return view('home.widgets.quick-upload', [
                'quickUploadDrafts' => $this->quickUploadDrafts($user),
                'manageableGalleries' => $this->manageableGalleryOptions($user),
            ])->render();
        }

        if ($widgetType === 'my_images_grid') {
            $filters = $this->resolvedMyImagesGridFilters($context);

            return view('library.widgets.my-images-grid', $this->myImagesGridViewData(
                $user,
                $filters['archive_id'],
                $filters['search_text'],
                $filters['selected_image_id']
            ))->render();
        }

        if ($widgetType === 'image_inspector') {
            return view('library.widgets.image-inspector', [
                'imageInspector' => $this->imageInspectorPayload(),
            ])->render();
        }

        if ($widgetType === 'image_search') {
            return view('library.widgets.image-search', [
                'imageSearch' => $context['imageSearch'] ?? $this->buildImageSearchPayload($user),
            ])->render();
        }

        if ($widgetType === 'debug_shared_context') {
            return view('library.widgets.runtime-debug-shared-context')->render();
        }

        if ($widgetType === 'debug_recent_events') {
            return view('library.widgets.runtime-debug-recent-events')->render();
        }

        if ($widgetType === 'debug_registered_widgets') {
            return view('library.widgets.runtime-debug-registered-widgets')->render();
        }

        return '';
    }

    private function sanitizeStoredLayout(string $pageKey, mixed $layout): array
    {
        $allowedTypes = $this->availableWidgetTypes($pageKey);

        $clean = collect(is_array($layout) ? $layout : [])
            ->map(function ($item) {
                if (! is_array($item)) {
                    return $item;
                }

                $item['type'] = $this->canonicalWidgetType((string) ($item['type'] ?? ''));
                if (is_string($item['id'] ?? null) && str_starts_with((string) $item['id'], 'gallery_updates-')) {
                    $item['id'] = 'archive_updates-'.substr((string) $item['id'], strlen('gallery_updates-'));
                }

                return $item;
            })
            ->filter(fn ($item): bool => is_array($item) && in_array((string) ($item['type'] ?? ''), $allowedTypes, true))
            ->map(function (array $item): array {
                $widgetType = (string) ($item['type'] ?? '');
                $definition = self::WIDGET_DEFINITIONS[$widgetType] ?? null;

                return [
                    'id' => (string) ($item['id'] ?? ($widgetType.'-'.Str::random(6))),
                    'type' => $widgetType,
                    'x' => max(0, (int) ($item['x'] ?? 0)),
                    'y' => max(0, (int) ($item['y'] ?? 0)),
                    'w' => max((int) ($definition['minW'] ?? 1), (int) ($item['w'] ?? ($definition['defaultW'] ?? 1))),
                    'h' => max((int) ($definition['minH'] ?? 1), (int) ($item['h'] ?? ($definition['defaultH'] ?? 1))),
                    'grid_version' => (int) ($item['grid_version'] ?? self::GRID_VERSION),
                ];
            })
            ->values()
            ->all();

        if (count($clean) === 0) {
            return [];
        }

        return $this->enforceSingleInstanceLayout($pageKey, $clean);
    }

    private function fallbackDefaultLayout(array $allowedTypes): array
    {
        $layout = [];
        $currentY = 0;

        foreach ($allowedTypes as $widgetType) {
            $definition = self::WIDGET_DEFINITIONS[$widgetType] ?? null;
            if (! $definition) {
                continue;
            }

            $layout[] = [
                'id' => $widgetType.'-1',
                'type' => $widgetType,
                'x' => 0,
                'y' => $currentY,
                'w' => 48,
                'h' => (int) $definition['defaultH'],
                'grid_version' => self::GRID_VERSION,
            ];

            $currentY += (int) $definition['defaultH'];

            if (count($layout) >= 3) {
                break;
            }
        }

        return $layout;
    }

    private function augmentLayoutForPage(string $pageKey, array $layout, array $allowedTypes): array
    {
        if ($pageKey !== self::PAGE_MY_IMAGES) {
            return $layout;
        }

        $requiredWidgets = ['archive_selector', 'image_inspector'];
        $presentTypes = collect($layout)->pluck('type')->filter()->all();
        $nextY = collect($layout)
            ->map(fn (array $widget): int => (int) ($widget['y'] ?? 0) + (int) ($widget['h'] ?? 0))
            ->max() ?? 0;

        foreach ($requiredWidgets as $widgetType) {
            if (! in_array($widgetType, $allowedTypes, true) || in_array($widgetType, $presentTypes, true)) {
                continue;
            }

            $definition = self::WIDGET_DEFINITIONS[$widgetType] ?? null;
            if (! $definition) {
                continue;
            }

            $layout[] = [
                'id' => $widgetType.'-poc',
                'type' => $widgetType,
                'x' => $widgetType === 'archive_selector' ? 0 : 24,
                'y' => $nextY,
                'w' => $widgetType === 'archive_selector' ? 24 : 24,
                'h' => (int) ($definition['defaultH'] ?? 16),
                'grid_version' => self::GRID_VERSION,
            ];
        }

        return $layout;
    }

    private function enforceSingleInstanceLayout(string $pageKey, array $layout): array
    {
        $messages = $this->singleInstanceMessagesForPage($pageKey);
        $seen = [];

        return collect($layout)
            ->filter(function (array $widget) use (&$seen, $messages): bool {
                $type = (string) ($widget['type'] ?? '');

                if (! isset($messages[$type])) {
                    return true;
                }

                if (isset($seen[$type])) {
                    return false;
                }

                $seen[$type] = true;

                return true;
            })
            ->values()
            ->all();
    }

    private function isWidgetAllowedOnPage(string $pageKey, string $widgetType): bool
    {
        return in_array($this->canonicalWidgetType($widgetType), $this->availableWidgetTypes($pageKey), true);
    }

    private function viewableGalleriesQuery(?User $user): Builder
    {
        $query = Gallery::query();

        if (! $user) {
            return $query->where('visibility', 'public');
        }

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $scope) use ($user): void {
            $scope->where('visibility', 'public')
                ->orWhere('owner_user_uuid_v7', $user->uuid_v7)
                ->orWhereExists(function ($permissionQuery) use ($user): void {
                    $permissionQuery->selectRaw('1')
                        ->from('gallery_permissions')
                        ->whereColumn('gallery_permissions.gallery_uuid_v7', 'galleries.uuid_v7')
                        ->where('gallery_permissions.user_uuid_v7', $user->uuid_v7);
                });
        });
    }

    private function recentUploadLinks(?User $user, array $settings = []): Collection
    {
        $recentDays = $this->normalizedRecentUploadDays($settings['recent_days'] ?? null);
        $threshold = now()->subDays($recentDays);
        $query = GalleryImage::query()
            ->with([
                'gallery:id,title,slug,visibility,owner_user_id,owner_user_uuid_v7,preview_image_mime_type,preview_image_size_bytes,uuid_v7',
                'gallery.owner:id,uuid_v7,display_name',
                'image:id,owner_user_id,owner_user_uuid_v7,original_filename,width,height,created_at,uuid_v7',
                'image.owner:id,uuid_v7,display_name',
                'image.variants:id,image_uuid_v7,variant_type,stored_filename',
            ])
            ->whereHas('image', function (Builder $imageQuery) use ($threshold): void {
                $imageQuery->where('created_at', '>=', $threshold);
            })
            ->orderByDesc('created_at')
            ->limit(80);

        if ($user) {
            $query->whereHas('image', function (Builder $imageQuery) use ($user): void {
                $imageQuery->where('owner_user_uuid_v7', $user->uuid_v7);
            });
        } else {
            $query->whereHas('gallery', function (Builder $galleryQuery): void {
                $galleryQuery->where('visibility', 'public');
            });
        }

        $galleryImages = $query->get()
            ->filter(function (GalleryImage $galleryImage) use ($user): bool {
                $gallery = $galleryImage->gallery;
                if (! $gallery || ! $galleryImage->image) {
                    return false;
                }

                return $gallery->isViewableBy($user);
            })
            ->unique('image_uuid_v7')
            ->take(12);

        $ratingMap = $this->imageRatingSummaryMap($galleryImages->pluck('image')->filter());

        return $galleryImages
            ->map(function (GalleryImage $galleryImage) use ($user, $ratingMap): array {
                $gallery = $galleryImage->gallery;
                $image = $galleryImage->image;
                $ratingSummary = $this->ratingSummaryForImage($image, $ratingMap);

                return [
                    'gallery' => $gallery,
                    'image' => $image,
                    'thumb_url' => $this->resolveRecentUploadThumbUrl($gallery, $image),
                    'tooltip' => $this->imageTooltip($image, $gallery, $ratingSummary),
                    'delete_url' => $image->isManageableBy($user)
                        ? route('library.images.destroy', $image)
                        : null,
                ];
            })
            ->values();
    }

    private function resolveRecentUploadThumbUrl(Gallery $gallery, Image $image): string
    {
        $thumbVariant = $image->variants->firstWhere('variant_type', 'thumb');
        if ($thumbVariant) {
            return route('images.variant', [$gallery, $image, 'thumb']);
        }

        if ($gallery->hasPreviewImage()) {
            return route('galleries.preview', $gallery);
        }

        return $this->themeService->themeImageUrlFor($this->themeService->defaultThemeKey(), \App\Models\ThemeImage::VARIANT_ICON_128);
    }

    private function quickUploadDrafts(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        return QuickUploadDraft::query()
            ->with([
                'variants:id,quick_upload_draft_uuid_v7,variant_type',
            ])
            ->where('owner_user_uuid_v7', $user->uuid_v7)
            ->latest('created_at')
            ->limit(12)
            ->get()
            ->map(function (QuickUploadDraft $draft): array {
                return [
                    'id' => $draft->id,
                    'uuid_v7' => $draft->uuid_v7_text,
                    'filename' => $draft->original_filename,
                    'thumb_url' => route('upload.quick.draft.thumb', $draft),
                    'remove_url' => route('upload.quick.draft.discard', $draft),
                ];
            })
            ->values();
    }

    private function widgetCardStyles(): array
    {
        return $this->rememberGlobalDashboardCache(
            'widget-card-styles',
            fn (): array => WidgetCardStyle::query()
                ->orderBy('widget_type')
                ->orderByDesc('is_default')
                ->orderBy('label')
                ->get()
                ->groupBy(fn (WidgetCardStyle $style): string => $this->canonicalWidgetType((string) $style->widget_type))
                ->map(fn (Collection $group): array => $group->map(function (WidgetCardStyle $style): array {
                    return [
                        'slug' => $style->slug,
                        'label' => $style->label,
                        'description' => $style->description,
                        'is_default' => $style->is_default,
                    ];
                })->values()->all())
                ->all()
        );
    }

    private function widgetPreferences(User $user, string $pageKey, array $widgetCardStyles, ?array $layout = null): array
    {
        return $this->rememberUserPageDashboardCache(
            $user,
            $pageKey,
            'widget-preferences',
            function () use ($user, $pageKey, $widgetCardStyles, $layout): array {
                $preferences = $user->homeWidgetPreferences()
                    ->with('cardStyle')
                    ->where('page_key', $pageKey)
                    ->get()
                    ->keyBy('widget_id')
                    ->map(function (HomeWidgetPreference $preference) use ($user): array {
                        $widgetType = $this->canonicalWidgetType((string) $preference->widget_type);
                        $settings = $this->normalizedWidgetSettings($user, $widgetType, (array) ($preference->settings_json ?? []));

                        return [
                            'widget_id' => $preference->widget_id,
                            'widget_type' => $widgetType,
                            'style_slug' => $preference->cardStyle?->slug,
                            'settings' => $settings,
                        ];
                    })
                    ->all();

                foreach ($layout ?? $this->effectiveDashboardLayout($user, $pageKey) as $widget) {
                    $widgetId = (string) ($widget['id'] ?? '');
                    $widgetType = (string) ($widget['type'] ?? '');
                    if ($widgetId === '' || $widgetType === '' || isset($preferences[$widgetId])) {
                        continue;
                    }

                    $preferences[$widgetId] = [
                        'widget_id' => $widgetId,
                        'widget_type' => $widgetType,
                        'style_slug' => $this->defaultWidgetCardStyleSlug($widgetType, $widgetCardStyles),
                        'settings' => $this->normalizedWidgetSettings($user, $widgetType, []),
                    ];
                }

                return $preferences;
            }
        );
    }

    private function syncWidgetPreferences(User $user, string $pageKey, array $layout): void
    {
        $widgetIds = collect($layout)->pluck('id')->filter()->values();

        $stylesByType = WidgetCardStyle::query()
            ->whereIn('widget_type', collect($layout)->pluck('type')->filter()->map(fn ($type): string => $this->canonicalWidgetType((string) $type))->unique()->values())
            ->get()
            ->groupBy(fn (WidgetCardStyle $style): string => $this->canonicalWidgetType((string) $style->widget_type));

        foreach ($layout as $widget) {
            $widgetId = (string) ($widget['id'] ?? '');
            $widgetType = $this->canonicalWidgetType((string) ($widget['type'] ?? ''));
            if ($widgetId === '' || $widgetType === '') {
                continue;
            }

            $defaultStyle = $stylesByType->get($widgetType, collect())->firstWhere('is_default', true);

            HomeWidgetPreference::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'user_uuid_v7' => $user->uuid_v7,
                    'page_key' => $pageKey,
                    'widget_id' => $widgetId,
                ],
                [
                    'widget_type' => $widgetType,
                    'widget_card_style_id' => HomeWidgetPreference::query()
                        ->where('user_id', $user->id)
                        ->where('user_uuid_v7', $user->uuid_v7)
                        ->where('page_key', $pageKey)
                        ->where('widget_id', $widgetId)
                        ->value('widget_card_style_id') ?: $defaultStyle?->id,
                ]
            );
        }

        HomeWidgetPreference::query()
            ->where('user_id', $user->id)
            ->where('user_uuid_v7', $user->uuid_v7)
            ->where('page_key', $pageKey)
            ->whereNotIn('widget_id', $widgetIds)
            ->delete();
    }

    private function defaultWidgetCardStyle(string $widgetType): ?WidgetCardStyle
    {
        $widgetType = $this->canonicalWidgetType($widgetType);

        return WidgetCardStyle::query()
            ->where('widget_type', $widgetType)
            ->orderByDesc('is_default')
            ->orderBy('label')
            ->first();
    }

    private function defaultWidgetCardStyleSlug(string $widgetType, array $widgetCardStyles): ?string
    {
        $widgetType = $this->canonicalWidgetType($widgetType);

        foreach (($widgetCardStyles[$widgetType] ?? []) as $style) {
            if (($style['is_default'] ?? false) === true) {
                return $style['slug'] ?? null;
            }
        }

        return null;
    }

    private function normalizedWidgetSettings(?User $user, string $widgetType, array $settings): array
    {
        $widgetType = $this->canonicalWidgetType($widgetType);
        $showShadow = $this->normalizedWidgetShowShadow($settings['show_shadow'] ?? null);
        $transparentBackground = $this->normalizedWidgetTransparentBackground($settings['transparent_background'] ?? null);
        $cardSize = $this->normalizedWidgetCardSize($settings['card_size'] ?? null);

        if ($widgetType === 'archive_viewer') {
            $galleryReference = $this->normalizedAccessibleGalleryReference(
                $user,
                $settings['gallery_id'] ?? null,
                $settings['gallery_uuid_v7'] ?? null
            );

            return [
                'gallery_id' => $galleryReference['id'],
                'gallery_uuid_v7' => $galleryReference['uuid_v7'],
                'title_mode' => $this->normalizedArchiveViewerTitleMode($settings['title_mode'] ?? null),
                'custom_title' => $this->normalizedArchiveViewerCustomTitle($settings['custom_title'] ?? null),
                'card_size' => $cardSize,
                'transparent_background' => $transparentBackground,
                'show_shadow' => $showShadow,
            ];
        }

        if ($widgetType === 'recent_uploads') {
            return [
                'recent_days' => $this->normalizedRecentUploadDays($settings['recent_days'] ?? null),
                'card_size' => $cardSize,
                'transparent_background' => $transparentBackground,
                'show_shadow' => $showShadow,
            ];
        }

        if ($widgetType === 'archive_updates') {
            return [
                'recent_days' => $this->normalizedRecentUploadDays($settings['recent_days'] ?? null),
                'card_size' => $cardSize,
                'transparent_background' => $transparentBackground,
                'show_shadow' => $showShadow,
            ];
        }

        if ($widgetType === 'image_of_day') {
            return [
                'image_scope' => $this->normalizedImageOfDayScope($settings['image_scope'] ?? null),
                'card_size' => $cardSize,
                'transparent_background' => $transparentBackground,
                'show_shadow' => $showShadow,
            ];
        }

        if ($widgetType === 'my_archives') {
            return [
                'archive_source' => $this->normalizedMyArchivesSource($settings['archive_source'] ?? null),
                'card_size' => $cardSize,
                'transparent_background' => $transparentBackground,
                'show_shadow' => $showShadow,
            ];
        }

        return [
            'card_size' => $cardSize,
            'transparent_background' => $transparentBackground,
            'show_shadow' => $showShadow,
        ];
    }

    private function normalizedWidgetShowShadow(mixed $showShadow): bool
    {
        return filter_var($showShadow, FILTER_VALIDATE_BOOL) ?? false;
    }

    private function normalizedWidgetTransparentBackground(mixed $transparentBackground): bool
    {
        return filter_var($transparentBackground, FILTER_VALIDATE_BOOL) ?? false;
    }

    private function normalizedWidgetCardSize(mixed $cardSize): string
    {
        return in_array($cardSize, ['s', 'm', 'l'], true) ? $cardSize : 'm';
    }

    private function normalizedArchiveViewerTitleMode(mixed $mode): string
    {
        return in_array($mode, self::ARCHIVE_VIEWER_TITLE_MODES, true)
            ? $mode
            : 'default';
    }

    private function normalizedArchiveViewerCustomTitle(mixed $title): string
    {
        $value = trim((string) $title);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return Str::limit($value, 120, '');
    }

    private function normalizedRecentUploadDays(mixed $days): int
    {
        $value = (int) $days;

        return in_array($value, self::RECENT_UPLOAD_DAY_OPTIONS, true) ? $value : 7;
    }

    private function normalizedImageOfDayScope(mixed $scope): string
    {
        return in_array($scope, self::IMAGE_OF_DAY_SOURCES, true) ? $scope : 'owned';
    }

    private function normalizedMyArchivesSource(mixed $source): string
    {
        return in_array($source, self::MY_ARCHIVES_SOURCES, true) ? $source : 'private';
    }

    private function viewableGalleryOptions(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $galleries = $this->viewableGalleriesQuery($user)
            ->select(['id', 'title', 'uuid_v7', 'parent_gallery_uuid_v7'])
            ->orderBy('title')
            ->get();

        $pathMap = GalleryHierarchy::pathMap($galleries);

        return $galleries
            ->map(fn (Gallery $gallery): array => [
                'id' => $gallery->id,
                'uuid_v7' => $gallery->uuid_v7_text,
                'title' => $pathMap[bin2hex($gallery->uuid_v7)] ?? $gallery->title,
            ])
            ->values()
            ->all();
    }

    private function manageableGalleryOptions(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $galleries = $this->manageableGalleriesQuery($user)
            ->orderBy('title')
            ->get()
            ->reject(function (Gallery $gallery) use ($user): bool {
                return $gallery->owner_user_uuid_v7 === $user->uuid_v7
                    && $gallery->title === 'Quick Upload';
            });

        $pathMap = GalleryHierarchy::pathMap($galleries);

        return $galleries
            ->map(fn (Gallery $gallery): array => [
                'id' => $gallery->id,
                'uuid_v7' => $gallery->uuid_v7_text,
                'title' => $pathMap[bin2hex($gallery->uuid_v7)] ?? $gallery->title,
            ])
            ->values()
            ->all();
    }

    public function buildImageSearchPayload(User $user, array $filters = []): array
    {
        $galleryReference = $this->normalizedManageableGalleryReference(
            $user,
            $filters['gallery_id'] ?? null,
            $filters['gallery_uuid_v7'] ?? null
        );

        $title = trim((string) ($filters['title'] ?? ''));
        $hasFilters = $title !== '' || filled($galleryReference['uuid_v7']);
        $images = collect();

        if ($hasFilters) {
            $query = $this->manageableImageListingQuery($user)
                ->whereDoesntHave('themeBackgroundAssets')
                ->with([
                    'owner:id,uuid_v7,display_name',
                    'galleryImages.gallery:id,title,slug,uuid_v7',
                    'galleryImages.gallery.owner:id,uuid_v7,display_name',
                ])
                ->latest();

            if ($title !== '') {
                $query->where('original_filename', 'like', '%'.$title.'%');
            }

            if (filled($galleryReference['uuid_v7'])) {
                $query->whereHas('galleryImages', function (Builder $galleryImageQuery) use ($galleryReference): void {
                    $galleryImageQuery->where('gallery_uuid_v7', UuidV7::stringToBinary((string) $galleryReference['uuid_v7']));
                });
            }

            $images = $this->managedImageCardPayloads($query->limit(60)->get());
        }

        return [
            'title' => $title,
            'gallery_id' => $galleryReference['id'],
            'gallery_uuid_v7' => $galleryReference['uuid_v7'],
            'gallery_options' => $this->manageableGalleryOptions($user),
            'has_filters' => $hasFilters,
            'result_count' => $images->count(),
            'images' => $images,
        ];
    }

    private function normalizedAccessibleGalleryReference(?User $user, mixed $galleryId, mixed $galleryUuid): array
    {
        if (! $user) {
            return ['id' => null, 'uuid_v7' => null];
        }

        $query = $this->viewableGalleriesQuery($user)->select(['id', 'uuid_v7']);
        $gallery = null;

        if ($normalizedUuid = $this->normalizeUuidV7($galleryUuid)) {
            $gallery = (clone $query)->where('uuid_v7', UuidV7::stringToBinary($normalizedUuid))->first();
        } elseif ($normalizedId = $this->normalizePositiveInteger($galleryId)) {
            $gallery = (clone $query)->where('id', $normalizedId)->first();
        }

        return $gallery
            ? ['id' => (int) $gallery->id, 'uuid_v7' => (string) $gallery->uuid_v7_text]
            : ['id' => null, 'uuid_v7' => null];
    }

    private function normalizedManageableGalleryReference(User $user, mixed $galleryId, mixed $galleryUuid): array
    {
        $query = $this->manageableGalleriesQuery($user)->select(['id', 'uuid_v7']);
        $gallery = null;

        if ($normalizedUuid = $this->normalizeUuidV7($galleryUuid)) {
            $gallery = (clone $query)->where('uuid_v7', UuidV7::stringToBinary($normalizedUuid))->first();
        } elseif ($normalizedId = $this->normalizePositiveInteger($galleryId)) {
            $gallery = (clone $query)->where('id', $normalizedId)->first();
        }

        return $gallery
            ? ['id' => (int) $gallery->id, 'uuid_v7' => (string) $gallery->uuid_v7_text]
            : ['id' => null, 'uuid_v7' => null];
    }

    private function singleInstanceWidgetSettings(array $widgetPreferences, string $widgetType): array
    {
        foreach ($widgetPreferences as $preference) {
            if (($preference['widget_type'] ?? null) === $widgetType) {
                return (array) ($preference['settings'] ?? []);
            }
        }

        return [];
    }

    private function singleInstanceWidgetPreferenceByType(User $user, string $pageKey, string $widgetType): array
    {
        $widgetType = $this->canonicalWidgetType($widgetType);
        $widgetCardStyles = $this->widgetCardStyles();
        $preferences = $this->widgetPreferences($user, $pageKey, $widgetCardStyles);

        foreach ($preferences as $preference) {
            if (($preference['widget_type'] ?? null) === $widgetType) {
                return $preference;
            }
        }

        return [
            'widget_id' => $widgetType.'-1',
            'widget_type' => $widgetType,
            'style_slug' => $this->defaultWidgetCardStyleSlug($widgetType, $widgetCardStyles),
            'settings' => $this->normalizedWidgetSettings($user, $widgetType, []),
        ];
    }

    private function galleryUpdatesPayload(?User $user, array $settings = []): Collection
    {
        $recentDays = $this->normalizedRecentUploadDays($settings['recent_days'] ?? null);
        $threshold = now()->subDays($recentDays);

        return $this->viewableGalleriesQuery($user)
            ->select([
                'id',
                'uuid_v7',
                'title',
                'slug',
                'visibility',
                'owner_user_id',
                'owner_user_uuid_v7',
                'preview_image_mime_type',
                'preview_image_size_bytes',
                'updated_at',
            ])
            ->with(['owner:id,uuid_v7,display_name'])
            ->where('updated_at', '>=', $threshold)
            ->orderByDesc('updated_at')
            ->limit(12)
            ->get();
    }

    private function archiveViewerPayload(User $user, array $preference): array
    {
        $settings = $this->normalizedWidgetSettings($user, 'archive_viewer', (array) ($preference['settings'] ?? []));
        $galleryId = isset($settings['gallery_id']) ? (int) $settings['gallery_id'] : null;
        $gallery = null;
        $images = collect();
        $photoCount = 0;

        if ($galleryId) {
            $gallery = $this->viewableGalleriesQuery($user)
                ->select([
                    'id',
                    'uuid_v7',
                    'title',
                    'slug',
                    'visibility',
                    'owner_user_id',
                    'owner_user_uuid_v7',
                    'preview_image_mime_type',
                    'preview_image_size_bytes',
                    'updated_at',
                ])
                ->where('id', $galleryId)
                ->first();
        }

        if ($gallery) {
            $photoCount = GalleryImage::query()
                ->where('gallery_uuid_v7', $gallery->uuid_v7)
                ->whereHas('image')
                ->count();

            $images = GalleryImage::query()
                ->with([
                    'image:id,owner_user_id,owner_user_uuid_v7,original_filename,width,height,created_at,uuid_v7',
                    'image.owner:id,uuid_v7,display_name',
                    'image.variants:id,image_uuid_v7,variant_type,stored_filename',
                ])
                ->where('gallery_uuid_v7', $gallery->uuid_v7)
                ->orderByDesc('created_at')
                ->limit(12)
                ->get()
                ->filter(fn (GalleryImage $galleryImage): bool => (bool) $galleryImage->image);

            $ratingMap = $this->imageRatingSummaryMap($images->pluck('image')->filter());

            $images = $images
                ->map(function (GalleryImage $galleryImage) use ($gallery, $user, $ratingMap): array {
                    $image = $galleryImage->image;
                    $ratingSummary = $this->ratingSummaryForImage($image, $ratingMap);

                    return [
                        'gallery' => $gallery,
                        'image' => $image,
                        'thumb_url' => $this->resolveRecentUploadThumbUrl($gallery, $image),
                        'tooltip' => $this->imageTooltip($image, $gallery, $ratingSummary),
                        'delete_url' => $image->isManageableBy($user)
                            ? route('library.images.destroy', $image)
                            : null,
                    ];
                })
                ->values();
        }

        $titleMode = $this->normalizedArchiveViewerTitleMode($settings['title_mode'] ?? null);

        return [
            'gallery' => $gallery,
            'images' => $images,
            'hide_gallery_context' => in_array($titleMode, ['gallery', 'archive_gallery', 'combined'], true),
            'photo_count' => $photoCount,
            'photo_count_label' => $photoCount.' '.Str::plural('photo', $photoCount),
        ];
    }

    private function imageOfDayPayload(User $user, array $preference, ?int $excludeImageId = null): array
    {
        $settings = $this->normalizedWidgetSettings($user, 'image_of_day', (array) ($preference['settings'] ?? []));
        $imageScope = $settings['image_scope'] ?? 'owned';
        $galleryImage = $this->randomImageryQuery($user, $imageScope, $excludeImageId)->first();
        if (! $galleryImage && $excludeImageId) {
            $galleryImage = $this->randomImageryQuery($user, $imageScope)->first();
        }
        if (! $galleryImage || ! $galleryImage->gallery || ! $galleryImage->image) {
            return [
                'gallery' => null,
                'image' => null,
                'thumb_url' => null,
                'display_url' => null,
                'show_url' => null,
                'image_scope' => $imageScope,
            ];
        }

        $this->imageEngagementService->incrementViewCount($galleryImage->image);
        $ratingSummary = $this->imageEngagementService->ratingSummary($galleryImage->image);

        return [
            'gallery' => $galleryImage->gallery,
            'image' => $galleryImage->image,
            'thumb_url' => $this->resolveRecentUploadThumbUrl($galleryImage->gallery, $galleryImage->image),
            'display_url' => $galleryImage->image->variant('display')
                ? route('images.variant', [$galleryImage->gallery, $galleryImage->image, 'display'])
                : $this->resolveRecentUploadThumbUrl($galleryImage->gallery, $galleryImage->image),
            'show_url' => route('images.show', [$galleryImage->gallery, $galleryImage->image]),
            'image_scope' => $imageScope,
            'tooltip' => $this->imageTooltip($galleryImage->image, $galleryImage->gallery, $ratingSummary),
        ];
    }

    private function myArchivesPayload(?User $user, array $settings = []): Collection
    {
        if (! $user) {
            return collect();
        }

        $archiveSource = $this->normalizedMyArchivesSource($settings['archive_source'] ?? null);

        return Gallery::query()
            ->select([
                'id',
                'uuid_v7',
                'title',
                'slug',
                'description',
                'visibility',
                'owner_user_id',
                'owner_user_uuid_v7',
                'preview_image_mime_type',
                'preview_image_size_bytes',
                'updated_at',
            ])
            ->where('owner_user_uuid_v7', $user->uuid_v7)
            ->when(
                $archiveSource === 'public',
                fn (Builder $query): Builder => $query->where('visibility', 'public'),
                fn (Builder $query): Builder => $query->where('visibility', '!=', 'public')
            )
            ->orderBy('title')
            ->get();
    }

    private function archiveBrowserForest(Collection $galleries): Collection
    {
        $forest = GalleryHierarchy::buildForest($galleries);

        if ($forest->isEmpty()) {
            return collect();
        }

        GalleryHierarchy::flattenForest($forest)->each(function (Gallery $gallery): void {
            $gallery->setAttribute('visible_nested_archive_count', $gallery->relationLoaded('childGalleries')
                ? $gallery->childGalleries->count()
                : 0);
        });

        return $forest;
    }

    private function archiveSelectorPayload(User $user): Collection
    {
        return $this->manageableGalleriesQuery($user)
            ->select([
                'id',
                'uuid_v7',
                'title',
                'slug',
                'visibility',
                'parent_gallery_uuid_v7',
                'preview_image_mime_type',
                'preview_image_size_bytes',
                'updated_at',
            ])
            ->withCount([
                'galleryImages as image_count' => function (Builder $query): void {
                    $query->whereHas('image');
                },
            ])
            ->orderBy('title')
            ->get()
            ->pipe(function (Collection $galleries): Collection {
                $pathMap = GalleryHierarchy::pathMap($galleries);

                return $galleries->map(function (Gallery $gallery) use ($pathMap): array {
                    $visibilityLabel = $gallery->visibility === 'public' ? 'Public archive' : 'Private archive';
                    $titlePath = $pathMap[bin2hex($gallery->uuid_v7)] ?? $gallery->title;

                    return [
                        'id' => (int) $gallery->id,
                        'title' => $titlePath,
                        'slug' => $gallery->slug,
                        'visibility' => $gallery->visibility,
                        'visibility_label' => $visibilityLabel,
                        'image_count' => (int) ($gallery->image_count ?? 0),
                        'preview_url' => $gallery->hasPreviewImage() ? route('galleries.preview', $gallery) : null,
                        'tooltip' => implode("\n", [
                            'Archive: '.$titlePath,
                            'Visibility: '.$visibilityLabel,
                            'Images: '.(int) ($gallery->image_count ?? 0),
                            'Updated: '.($gallery->updated_at?->diffForHumans() ?? 'recently'),
                        ]),
                    ];
                });
            })
            ->values();
    }

    private function imageInspectorPayload(): array
    {
        return [
            'empty_message' => 'Select an image to inspect it here.',
        ];
    }

    private function resolvedMyImagesGridFilters(array $context = []): array
    {
        $archiveId = $context['myImagesGridArchiveId']
            ?? $context['imageSearch']['gallery_id']
            ?? null;
        $searchText = $context['myImagesGridSearchText']
            ?? $context['imageSearch']['title']
            ?? '';
        $selectedImageId = $context['myImagesGridSelectedImageId']
            ?? null;

        return [
            'archive_id' => is_numeric($archiveId) && (int) $archiveId > 0 ? (int) $archiveId : null,
            'search_text' => trim((string) $searchText),
            'selected_image_id' => is_numeric($selectedImageId) && (int) $selectedImageId > 0 ? (int) $selectedImageId : null,
        ];
    }

    private function myImagesGridViewData(
        User $user,
        ?int $selectedArchiveId = null,
        string $searchText = '',
        ?int $selectedImageId = null,
        ?int $page = null,
        ?int $perPage = null,
    ): array
    {
        $currentPage = max(1, (int) ($page ?? 1));
        $resolvedPerPage = max(1, min(
            self::MY_IMAGES_GRID_MAX_PAGE_SIZE,
            (int) ($perPage ?? self::MY_IMAGES_GRID_INITIAL_PAGE_SIZE)
        ));
        $offset = ($currentPage - 1) * $resolvedPerPage;
        $normalizedSearchText = trim($searchText);

        if (! $selectedArchiveId) {
            $images = $this->manageableImageListingQuery($user)
                ->whereDoesntHave('themeBackgroundAssets')
                ->whereDoesntHave('galleryImages')
                ->when($normalizedSearchText !== '', function (Builder $query) use ($normalizedSearchText): void {
                    $query->where('original_filename', 'like', '%'.$normalizedSearchText.'%');
                })
                ->with([
                    'owner:id,uuid_v7,display_name',
                    'variants:id,image_uuid_v7,variant_type',
                    'galleryImages.gallery:id,title,slug,uuid_v7',
                    'galleryImages.gallery.owner:id,uuid_v7,display_name',
                ])
                ->latest()
                ->skip($offset)
                ->take($resolvedPerPage + 1)
                ->get();

            $hasMore = $images->count() > $resolvedPerPage;
            $pageImages = $hasMore
                ? $images->take($resolvedPerPage)->values()
                : $images->values();

            return [
                'images' => $this->managedImageCardPayloads($pageImages),
                'pagination' => [
                    'page' => $currentPage,
                    'per_page' => $resolvedPerPage,
                    'has_more' => $hasMore,
                    'next_page' => $hasMore ? $currentPage + 1 : null,
                ],
                'emptyMessage' => 'Select an archive in the Archive Selector to view images.',
            ];
        }

        if (! $this->manageableGalleriesQuery($user)->where('id', $selectedArchiveId)->exists()) {
            return [
                'images' => collect(),
                'pagination' => [
                    'page' => 1,
                    'per_page' => $resolvedPerPage,
                    'has_more' => false,
                    'next_page' => null,
                ],
                'emptyMessage' => 'The selected archive is no longer available.',
            ];
        }

        $images = $this->manageableImageListingQuery($user)
            ->whereDoesntHave('themeBackgroundAssets')
            ->whereHas('galleryImages', function (Builder $query) use ($selectedArchiveId): void {
                $query->where('gallery_id', $selectedArchiveId);
            })
            ->when($normalizedSearchText !== '', function (Builder $query) use ($normalizedSearchText): void {
                $query->where('original_filename', 'like', '%'.$normalizedSearchText.'%');
            })
            ->with([
                'owner:id,uuid_v7,display_name',
                'variants:id,image_uuid_v7,variant_type',
                'galleryImages.gallery:id,title,slug,uuid_v7',
                'galleryImages.gallery.owner:id,uuid_v7,display_name',
            ])
            ->latest()
            ->skip($offset)
            ->take($resolvedPerPage + 1)
            ->get();

        $hasMore = $images->count() > $resolvedPerPage;
        $pageImages = $hasMore
            ? $images->take($resolvedPerPage)->values()
            : $images->values();

        if (
            $selectedImageId
            && ! $pageImages->contains(fn (Image $image): bool => (int) $image->id === $selectedImageId)
        ) {
            $selectedImage = $this->manageableImageListingQuery($user)
                ->whereDoesntHave('themeBackgroundAssets')
                ->where('id', $selectedImageId)
                ->whereHas('galleryImages', function (Builder $query) use ($selectedArchiveId): void {
                    $query->where('gallery_id', $selectedArchiveId);
                })
                ->when($normalizedSearchText !== '', function (Builder $query) use ($normalizedSearchText): void {
                    $query->where('original_filename', 'like', '%'.$normalizedSearchText.'%');
                })
                ->with([
                    'owner:id,uuid_v7,display_name',
                    'variants:id,image_uuid_v7,variant_type',
                    'galleryImages.gallery:id,title,slug,uuid_v7',
                    'galleryImages.gallery.owner:id,uuid_v7,display_name',
                ])
                ->first();

            if ($selectedImage) {
                $pageImages = $pageImages->prepend($selectedImage)
                    ->unique(fn (Image $image): int => (int) $image->id)
                    ->values();
            }
        }

        return [
            'images' => $this->managedImageCardPayloads($pageImages),
            'pagination' => [
                'page' => $currentPage,
                'per_page' => $resolvedPerPage,
                'has_more' => $hasMore,
                'next_page' => $hasMore ? $currentPage + 1 : null,
            ],
            'emptyMessage' => 'There are no images to display from the selected archive.',
        ];
    }

    private function myImagesGridWidgetTitle(User $user, string $pageKey, array $context = []): string
    {
        $defaultTitle = $this->defaultWidgetTitle('my_images_grid', $pageKey);
        $filters = $this->resolvedMyImagesGridFilters($context);
        $selectedArchiveId = $filters['archive_id'] ?? null;

        if (! $selectedArchiveId) {
            return $defaultTitle;
        }

        $archiveTitle = $this->manageableGalleriesQuery($user)
            ->where('id', $selectedArchiveId)
            ->value('title');

        if (! is_string($archiveTitle) || trim($archiveTitle) === '') {
            return $defaultTitle;
        }

        $imageCount = $this->manageableImageListingQuery($user)
            ->whereDoesntHave('themeBackgroundAssets')
            ->whereHas('galleryImages', function (Builder $query) use ($selectedArchiveId): void {
                $query->where('gallery_id', $selectedArchiveId);
            })
            ->count();

        $countLabel = $imageCount > 0
            ? $imageCount.' '.Str::plural('Image', $imageCount)
            : 'No Images';

        return sprintf('%s [%s] - %s', $defaultTitle, trim($archiveTitle), $countLabel);
    }

    private function myImagesPayload(
        User $user,
        ?int $selectedArchiveId = null,
        string $searchText = '',
        ?int $page = null,
        ?int $perPage = null,
    ): Collection
    {
        return $this->myImagesGridViewData($user, $selectedArchiveId, $searchText, null, $page, $perPage)['images'];
    }

    private function managedImageCardPayloads(Collection $images): Collection
    {
        $ratingMap = $this->imageRatingSummaryMap($images);

        return $images
            ->map(function (Image $image) use ($ratingMap): array {
                $galleries = $this->orderedImageGalleries($image);
                $ratingSummary = $this->ratingSummaryForImage($image, $ratingMap);

                return [
                    'image' => $image,
                    'tooltip' => $this->imageTooltip($image, $galleries->first(), $ratingSummary),
                    'dimensions' => $this->formattedImageDimensions($image),
                    'width' => (int) ($image->width ?? 0),
                    'height' => (int) ($image->height ?? 0),
                    'image_id' => (int) $image->id,
                    'image_uuid_v7' => $image->uuid_v7_text,
                    'thumb_url' => $image->variant('thumb')
                        ? route('library.images.thumb', $image)
                        : $this->themeService->themeImageUrlFor($this->themeService->defaultThemeKey(), \App\Models\ThemeImage::VARIANT_ICON_128),
                    'display_url' => $image->variant('display')
                        ? route('library.images.display', $image)
                        : (
                            $image->variant('thumb')
                                ? route('library.images.thumb', $image)
                                : $this->themeService->themeImageUrlFor($this->themeService->defaultThemeKey(), \App\Models\ThemeImage::VARIANT_ICON_128)
                        ),
                    'download_url' => route('library.images.download', $image),
                    'convert_url' => route('library.images.convert', $image),
                    'manage_url' => route('library.images.galleries.edit', $image),
                    'delete_url' => route('library.images.destroy', $image),
                    'gallery_titles' => $galleries->pluck('title')->filter()->values(),
                    'gallery_ids' => $galleries->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
                    'owner_name' => $image->owner?->display_name ?: 'Unknown owner',
                    'uploaded_at_iso' => $image->created_at?->toIso8601String(),
                    'uploaded_at_label' => $image->created_at?->diffForHumans() ?? 'recently',
                ];
            })
            ->values();
    }

    private function manageableImageListingQuery(User $user, bool $trashed = false): Builder
    {
        $query = ($trashed ? Image::onlyTrashed() : Image::query())
            ->select([
                'id',
                'uuid_v7',
                'owner_user_id',
                'owner_user_uuid_v7',
                'original_filename',
                'width',
                'height',
                'created_at',
                'deleted_at',
            ]);

        if (! $user->isAdmin()) {
            $query->where('owner_user_uuid_v7', $user->uuid_v7);
        }

        return $query;
    }

    private function manageableGalleriesQuery(User $user): Builder
    {
        $query = Gallery::query()
            ->select(['id', 'title', 'owner_user_id', 'owner_user_uuid_v7', 'uuid_v7', 'parent_gallery_uuid_v7']);

        if (! $user->isAdmin()) {
            $query->where('owner_user_uuid_v7', $user->uuid_v7);
        }

        return $query;
    }

    private function randomImageryQuery(User $user, string $imageScope, ?int $excludeImageId = null): Builder
    {
        $query = GalleryImage::query()
            ->with([
                'gallery:id,title,slug,visibility,owner_user_id,owner_user_uuid_v7,preview_image_mime_type,preview_image_size_bytes,uuid_v7',
                'gallery.owner:id,uuid_v7,display_name',
                'image:id,owner_user_id,owner_user_uuid_v7,original_filename,width,height,created_at,uuid_v7',
                'image.owner:id,uuid_v7,display_name',
                'image.variants:id,image_uuid_v7,variant_type,stored_filename',
            ])
            ->where(function (Builder $scopeQuery) use ($user, $imageScope): void {
                $scopeQuery->whereHas('gallery', function (Builder $galleryQuery) use ($user, $imageScope): void {
                    if ($imageScope === 'owned') {
                        $galleryQuery->where('owner_user_uuid_v7', $user->uuid_v7);

                        return;
                    }

                    if ($imageScope === 'shared') {
                        $galleryQuery->where('owner_user_uuid_v7', '!=', $user->uuid_v7)
                            ->whereIn('uuid_v7', $this->viewableGalleriesQuery($user)->select('galleries.uuid_v7'));

                        return;
                    }

                    $galleryQuery->whereIn('uuid_v7', $this->viewableGalleriesQuery($user)->select('galleries.uuid_v7'));
                });

                if ($imageScope === 'owned') {
                    $scopeQuery->orWhereHas('image', function (Builder $imageQuery) use ($user): void {
                        $imageQuery->where('owner_user_uuid_v7', $user->uuid_v7);
                    });
                }
            })
            ->whereHas('image');

        if ($excludeImageId) {
            $excludeImageUuid = Image::query()->where('id', $excludeImageId)->value('uuid_v7');
            if ($excludeImageUuid) {
                $query->where('image_uuid_v7', '!=', $excludeImageUuid);
            }
        }

        return $query->inRandomOrder();
    }

    private function defaultWidgetTitle(string $widgetType, ?string $pageKey = null): string
    {
        $widgetType = $this->canonicalWidgetType($widgetType);

        $customTitle = $this->widgetCustomTitleMap()[$widgetType] ?? null;
        if (is_string($customTitle) && $customTitle !== '') {
            return $customTitle;
        }

        $override = $pageKey
            ? (self::PAGE_WIDGET_TITLE_OVERRIDES[$pageKey][$widgetType] ?? null)
            : null;

        return (string) ($override ?? self::WIDGET_DEFINITIONS[$widgetType]['title'] ?? 'Widget');
    }

    private function canonicalWidgetType(string $widgetType): string
    {
        return self::WIDGET_TYPE_ALIASES[$widgetType] ?? $widgetType;
    }

    private function widgetCustomTitleMap(): array
    {
        if (is_array($this->widgetCustomTitleMap)) {
            return $this->widgetCustomTitleMap;
        }

        $this->widgetCustomTitleMap = $this->rememberGlobalDashboardCache(
            'widget-custom-title-map',
            fn (): array => DashboardWidgetSetting::query()
                ->whereNotNull('custom_title')
                ->pluck('custom_title', 'widget_type')
                ->mapWithKeys(fn ($title, $widgetType): array => [
                    $this->canonicalWidgetType((string) $widgetType) => trim((string) $title),
                ])
                ->all()
        );

        return $this->widgetCustomTitleMap;
    }

    private function rememberGlobalDashboardCache(string $suffix, callable $resolver): mixed
    {
        return Cache::remember(
            $this->globalDashboardCacheKey($suffix),
            now()->addHours(self::DASHBOARD_CACHE_TTL_HOURS),
            $resolver
        );
    }

    private function rememberUserPageDashboardCache(User $user, string $pageKey, string $suffix, callable $resolver): mixed
    {
        return Cache::remember(
            $this->userPageDashboardCacheKey($user, $pageKey, $suffix),
            now()->addHours(self::DASHBOARD_CACHE_TTL_HOURS),
            $resolver
        );
    }

    private function globalDashboardCacheKey(string $suffix): string
    {
        return 'dashboard-service:global:v'.$this->globalDashboardRevision().':'.$suffix;
    }

    private function userPageDashboardCacheKey(User $user, string $pageKey, string $suffix): string
    {
        return 'dashboard-service:user:'.$this->dashboardUserCacheIdentifier($user)
            .':page:'.$pageKey
            .':g'.$this->globalDashboardRevision()
            .':u'.$this->userPageDashboardRevision($user, $pageKey)
            .':'.$suffix;
    }

    private function dashboardUserCacheIdentifier(User $user): string
    {
        return $user->uuid_v7_text ?: (string) $user->id;
    }

    private function globalDashboardRevision(): int
    {
        $revision = Cache::get(self::DASHBOARD_GLOBAL_REVISION_CACHE_KEY);
        if (! is_numeric($revision) || (int) $revision < 1) {
            Cache::forever(self::DASHBOARD_GLOBAL_REVISION_CACHE_KEY, 1);

            return 1;
        }

        return (int) $revision;
    }

    private function userPageDashboardRevision(User $user, string $pageKey): int
    {
        $key = $this->userPageDashboardRevisionKey($user, $pageKey);
        $revision = Cache::get($key);
        if (! is_numeric($revision) || (int) $revision < 1) {
            Cache::forever($key, 1);

            return 1;
        }

        return (int) $revision;
    }

    private function bumpGlobalDashboardRevision(): void
    {
        Cache::forever(
            self::DASHBOARD_GLOBAL_REVISION_CACHE_KEY,
            $this->globalDashboardRevision() + 1
        );
    }

    private function bumpUserPageDashboardRevision(User $user, string $pageKey): void
    {
        Cache::forever(
            $this->userPageDashboardRevisionKey($user, $pageKey),
            $this->userPageDashboardRevision($user, $pageKey) + 1
        );
    }

    private function userPageDashboardRevisionKey(User $user, string $pageKey): string
    {
        return 'dashboard-service:user:'.$this->dashboardUserCacheIdentifier($user).':page:'.$pageKey.':revision';
    }

    private function archiveViewerWidgetTitle(array $settings, ?string $galleryTitle): string
    {
        $defaultTitle = $this->defaultWidgetTitle('archive_viewer');
        $titleMode = $this->normalizedArchiveViewerTitleMode($settings['title_mode'] ?? null);
        $customTitle = $this->normalizedArchiveViewerCustomTitle($settings['custom_title'] ?? null);
        $resolvedGalleryTitle = is_string($galleryTitle) ? trim($galleryTitle) : '';

        return match ($titleMode) {
            'gallery' => $resolvedGalleryTitle !== '' ? $resolvedGalleryTitle : $defaultTitle,
            'archive_gallery' => $resolvedGalleryTitle !== '' ? 'Archive ['.$resolvedGalleryTitle.']' : $defaultTitle,
            'combined' => $resolvedGalleryTitle !== '' ? $defaultTitle.' ['.$resolvedGalleryTitle.']' : $defaultTitle,
            'custom' => $customTitle !== '' ? $customTitle : $defaultTitle,
            default => $defaultTitle,
        };
    }

    /**
     * @param  Collection<int, Image>  $images
     * @return array<string, array{average:?float,count:int,stars:string}>
     */
    private function imageRatingSummaryMap(Collection $images): array
    {
        $uuids = $images
            ->pluck('uuid_v7')
            ->filter(fn ($uuid): bool => is_string($uuid) && strlen($uuid) === 16)
            ->values();

        if ($uuids->isEmpty()) {
            return [];
        }

        return StarRating::query()
            ->whereIn('image_uuid_v7', $uuids->all())
            ->selectRaw('image_uuid_v7, AVG(rating) as avg_rating, COUNT(*) as count_rating')
            ->groupBy('image_uuid_v7')
            ->get()
            ->mapWithKeys(function ($row): array {
                $average = (int) ($row->count_rating ?? 0) > 0 ? round((float) $row->avg_rating, 2) : null;

                return [
                    base64_encode((string) $row->image_uuid_v7) => [
                        'average' => $average,
                        'count' => (int) ($row->count_rating ?? 0),
                        'stars' => $average ? str_repeat('★', (int) round($average)) : 'No ratings yet',
                    ],
                ];
            })
            ->all();
    }

    private function ratingSummaryForImage(?Image $image, array $ratingMap): array
    {
        if (! $image || ! is_string($image->uuid_v7) || $image->uuid_v7 === '') {
            return [
                'average' => null,
                'count' => 0,
                'stars' => 'No ratings yet',
            ];
        }

        return $ratingMap[base64_encode($image->uuid_v7)] ?? [
            'average' => null,
            'count' => 0,
            'stars' => 'No ratings yet',
        ];
    }

    private function imageTooltip(?Image $image, ?Gallery $gallery, array $ratingSummary): string
    {
        $filename = $image?->original_filename ?: 'Image';
        $galleryTitle = $gallery?->title ?: 'Unknown archive';
        $owner = $image?->owner?->display_name ?: $gallery?->owner?->display_name ?: 'Unknown owner';
        $dimensions = $this->formattedImageDimensions($image);
        $ratingText = $ratingSummary['count'] > 0
            ? ('Average rating: '.$ratingSummary['stars'].' '.number_format((float) $ratingSummary['average'], 2).' ('.$ratingSummary['count'].')')
            : 'No ratings yet';

        return implode("\n", [
            'Image: '.$filename,
            'Archive: '.$galleryTitle,
            'Owner: '.$owner,
            'Dimensions: '.$dimensions,
            $ratingText,
        ]);
    }

    private function orderedImageGalleries(Image $image): Collection
    {
        return $image->galleryImages
            ->map(fn (GalleryImage $galleryImage): ?Gallery => $galleryImage->gallery)
            ->filter()
            ->unique(fn (Gallery $gallery): int => (int) $gallery->id)
            ->sortBy(fn (Gallery $gallery): string => Str::lower($gallery->title ?? ''))
            ->values();
    }

    private function formattedImageDimensions(?Image $image): string
    {
        $width = (int) ($image?->width ?? 0);
        $height = (int) ($image?->height ?? 0);

        if ($width <= 0 || $height <= 0) {
            return 'Unknown size';
        }

        return $width.'x'.$height;
    }

    private function normalizeUuidV7(mixed $uuid): ?string
    {
        $normalized = Str::lower(trim((string) $uuid));

        return Str::isUuid($normalized) ? $normalized : null;
    }

    private function normalizePositiveInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (! is_string($value) || trim($value) === '' || ! ctype_digit(trim($value))) {
            return null;
        }

        $normalized = (int) trim($value);

        return $normalized > 0 ? $normalized : null;
    }

    private function resolveModelPrimaryKey(string $modelClass, mixed $id = null, mixed $uuid = null): ?int
    {
        $normalizedUuid = $this->normalizeUuidV7($uuid);

        if ($normalizedUuid) {
            $resolvedId = $modelClass::query()
                ->where('uuid_v7', UuidV7::stringToBinary($normalizedUuid))
                ->value('id');

            return $resolvedId ? (int) $resolvedId : null;
        }

        $normalizedId = $this->normalizePositiveInteger($id);
        if (! $normalizedId) {
            return null;
        }

        $resolvedId = $modelClass::query()
            ->where('id', $normalizedId)
            ->value('id');

        return $resolvedId ? (int) $resolvedId : null;
    }
}
