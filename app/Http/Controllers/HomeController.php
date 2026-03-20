<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\HomeWidgetPreference;
use App\Models\Image;
use App\Models\QuickUploadDraft;
use App\Models\StarRating;
use App\Models\User;
use App\Models\WidgetCardStyle;
use App\Services\ImageEngagementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HomeController extends Controller
{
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

    private const DEFAULT_DASHBOARD_LAYOUT = [
        ['id' => 'gallery_updates-1', 'type' => 'gallery_updates', 'x' => 0, 'y' => 0, 'w' => 24, 'h' => 16, 'grid_version' => 3],
        ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 24, 'y' => 0, 'w' => 24, 'h' => 16, 'grid_version' => 3],
        ['id' => 'recent_uploads-1', 'type' => 'recent_uploads', 'x' => 0, 'y' => 16, 'w' => 48, 'h' => 28, 'grid_version' => 3],
    ];

    private const SINGLE_INSTANCE_WIDGET_TYPES = [
        'gallery_updates' => 'Only one My Recent Archive Updates widget can be added to the home page.',
        'recent_uploads' => 'Only one My Recent Image Uploads widget can be added to the home page.',
        'image_of_day' => 'Only one Random Image widget can be added to the home page.',
    ];

    public function __construct(
        private readonly ImageEngagementService $imageEngagementService,
    )
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $widgetCardStyles = $this->widgetCardStyles();
        $widgetPreferences = $this->widgetPreferences($user, $widgetCardStyles);
        $galleryUpdates = $this->galleryUpdatesPayload($user, $this->singleInstanceWidgetSettings($widgetPreferences, 'gallery_updates'));
        $recentUploads = $this->recentUploadLinks($user, $this->singleInstanceWidgetSettings($widgetPreferences, 'recent_uploads'));
        $quickUploadDrafts = $this->quickUploadDrafts($user);
        $myArchives = $user ? $this->myArchivesPayload($user, ['archive_source' => 'private']) : collect();
        $galleryCount = $this->accessibleGalleryCount($user);
        $imageCount = $this->accessibleImageCount($user);
        $lastLoginText = $this->lastLoginText($user);
        $viewableGalleries = $this->viewableGalleryOptions($user);
        $manageableGalleries = $this->manageableGalleryOptions($user);

        return view('home', [
            'galleryUpdates' => $galleryUpdates,
            'recentUploads' => $recentUploads,
            'quickUploadDrafts' => $quickUploadDrafts,
            'myArchives' => $myArchives,
            'isPersonalUploads' => (bool) $user,
            'dashboardLayout' => $user?->homepage_widget_layout,
            'widgetCardStyles' => $widgetCardStyles,
            'widgetPreferences' => $widgetPreferences,
            'viewableGalleries' => $viewableGalleries,
            'manageableGalleries' => $manageableGalleries,
            'archiveStats' => [
                'last_login_text' => $lastLoginText,
                'accessible_gallery_count' => $galleryCount,
                'accessible_image_count' => $imageCount,
            ],
        ]);
    }

    public function updateLayout(Request $request)
    {
        $validated = $request->validate([
            'layout' => ['required', 'array', 'min:1', 'max:24'],
            'layout.*.id' => ['required', 'string', 'max:120'],
            'layout.*.type' => ['required', 'string', 'in:archive_stats,gallery_updates,quick_upload,recent_uploads,archive_viewer,image_of_day,my_archives'],
            'layout.*.x' => ['required', 'integer', 'min:0', 'max:47'],
            'layout.*.y' => ['required', 'integer', 'min:0', 'max:800'],
            'layout.*.w' => ['required', 'integer', 'min:1', 'max:48'],
            'layout.*.h' => ['required', 'integer', 'min:1', 'max:240'],
            'layout.*.grid_version' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $layout = array_values($validated['layout']);
        if ($message = $this->singleInstanceRuleMessage($layout)) {
            return response()->json([
                'message' => $message,
            ], 422);
        }

        $user->homepage_widget_layout = $layout;
        $user->save();
        $this->syncWidgetPreferences($user, $layout);

        return response()->json([
            'saved' => true,
            'updated_at' => $user->updated_at?->toIso8601String(),
        ]);
    }

    public function stats(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        return response()->json([
            'last_login_text' => $this->lastLoginText($user),
            'accessible_gallery_count_text' => number_format($this->accessibleGalleryCount($user)),
            'accessible_image_count_text' => number_format($this->accessibleImageCount($user)),
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function widget(Request $request, string $type)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        if ($type === 'gallery_updates') {
            $preference = $this->singleInstanceWidgetPreferenceByType($user, 'gallery_updates');

            return response()->json([
                'type' => $type,
                'html' => view('home.widgets.archive-updates', [
                    'galleryUpdates' => $this->galleryUpdatesPayload($user, (array) ($preference['settings'] ?? [])),
                ])->render(),
            ]);
        }

        if ($type === 'recent_uploads') {
            $preference = $this->singleInstanceWidgetPreferenceByType($user, 'recent_uploads');

            return response()->json([
                'type' => $type,
                'html' => view('home.widgets.recent-uploads', [
                    'recentUploads' => $this->recentUploadLinks($user, (array) ($preference['settings'] ?? [])),
                    'isPersonalUploads' => true,
                ])->render(),
            ]);
        }

        if ($type === 'archive_viewer') {
            return response()->json([
                'type' => $type,
                'html' => view('home.widgets.archive-viewer', [
                    'archiveViewer' => $this->archiveViewerPayload($user, ['settings' => []]),
                ])->render(),
            ]);
        }

        if ($type === 'image_of_day') {
            return response()->json([
                'type' => $type,
                'html' => view('home.widgets.image-of-day', [
                    'imageOfDay' => $this->imageOfDayPayload($user, ['settings' => []]),
                ])->render(),
            ]);
        }

        if ($type === 'my_archives') {
            return response()->json([
                'type' => $type,
                'html' => view('home.widgets.my-archives', [
                    'myArchives' => $this->myArchivesPayload($user, ['archive_source' => 'private']),
                    'archiveSource' => 'private',
                ])->render(),
            ]);
        }

        abort(404);
    }

    public function widgetInstance(Request $request, string $widgetId)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $layout = $this->effectiveDashboardLayout($user);
        $widget = collect($layout)->firstWhere('id', $widgetId);
        if (! is_array($widget)) {
            abort(404);
        }

        $preferences = $this->widgetPreferences($user, $this->widgetCardStyles());
        $preference = $preferences[$widgetId] ?? [
            'widget_id' => $widgetId,
            'widget_type' => $widget['type'] ?? '',
            'style_slug' => null,
            'settings' => $this->normalizedWidgetSettings($user, (string) ($widget['type'] ?? ''), []),
        ];

        $widgetType = (string) ($widget['type'] ?? '');
        $html = $widgetType === 'image_of_day'
            ? view('home.widgets.image-of-day', [
                'imageOfDay' => $this->imageOfDayPayload(
                    $user,
                    $preference,
                    $this->resolveModelPrimaryKey(
                        Image::class,
                        $request->input('exclude_image_id'),
                        $request->input('exclude_image_uuid_v7')
                    )
                ),
            ])->render()
            : $this->renderWidgetBody($user, $widgetType, $preference);

        return response()->json([
            'widget_id' => $widgetId,
            'type' => $widgetType,
            'title' => $this->widgetTitle($user, $widgetType, $preference),
            'preference' => $preference,
            'html' => $html,
        ]);
    }

    public function updateWidgetSettings(Request $request, string $widgetId)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $layout = $this->effectiveDashboardLayout($user);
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
            'settings.title_mode' => ['nullable', 'string', Rule::in(self::ARCHIVE_VIEWER_TITLE_MODES)],
            'settings.custom_title' => ['nullable', 'string', 'max:120'],
            'settings.recent_days' => ['nullable', 'integer', Rule::in(self::RECENT_UPLOAD_DAY_OPTIONS)],
            'settings.image_scope' => ['nullable', 'string', Rule::in(self::IMAGE_OF_DAY_SOURCES)],
            'settings.archive_source' => ['nullable', 'string', Rule::in(self::MY_ARCHIVES_SOURCES)],
            'settings.show_shadow' => ['nullable', 'boolean'],
        ]);

        $settings = $this->normalizedWidgetSettings($user, $widgetType, (array) ($data['settings'] ?? []));

        $style = $data['style_slug'] ?? null
            ? WidgetCardStyle::where('widget_type', $widgetType)->where('slug', $data['style_slug'])->first()
            : $this->defaultWidgetCardStyle($widgetType);

        $preference = HomeWidgetPreference::updateOrCreate(
            [
                'user_id' => $user->id,
                'widget_id' => $widgetId,
            ],
            [
                'widget_type' => $widgetType,
                'widget_card_style_id' => $style?->id,
                'settings_json' => $settings,
            ]
        );

        return response()->json([
            'saved' => true,
            'title' => $this->widgetTitle($user, $widgetType, [
                'widget_id' => $preference->widget_id,
                'widget_type' => $preference->widget_type,
                'style_slug' => $style?->slug,
                'settings' => $settings,
            ]),
            'preference' => [
                'widget_id' => $preference->widget_id,
                'widget_type' => $preference->widget_type,
                'style_slug' => $style?->slug,
                'settings' => $settings,
            ],
            'html' => $this->renderWidgetBody($user, $widgetType, [
                'widget_id' => $preference->widget_id,
                'widget_type' => $preference->widget_type,
                'style_slug' => $style?->slug,
                'settings' => $settings,
            ]),
        ]);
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
                'image:id,owner_user_id,owner_user_uuid_v7,original_filename,created_at,uuid_v7',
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

        return asset('images/bluehour_atlas_icon/bluehour_atlas_128.png');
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
        return WidgetCardStyle::query()
            ->orderBy('widget_type')
            ->orderByDesc('is_default')
            ->orderBy('label')
            ->get()
            ->groupBy('widget_type')
            ->map(fn (Collection $group): array => $group->map(function (WidgetCardStyle $style): array {
                return [
                    'slug' => $style->slug,
                    'label' => $style->label,
                    'description' => $style->description,
                    'is_default' => $style->is_default,
                ];
            })->values()->all())
            ->all();
    }

    private function widgetPreferences(?User $user, array $widgetCardStyles): array
    {
        if (! $user) {
            return [];
        }

        $preferences = $user->homeWidgetPreferences()
            ->with('cardStyle')
            ->get()
            ->keyBy('widget_id')
            ->map(function (HomeWidgetPreference $preference) use ($user): array {
                $settings = $this->normalizedWidgetSettings($user, $preference->widget_type, (array) ($preference->settings_json ?? []));

                return [
                    'widget_id' => $preference->widget_id,
                    'widget_type' => $preference->widget_type,
                    'style_slug' => $preference->cardStyle?->slug,
                    'settings' => $settings,
                ];
            })
            ->all();

        foreach ($this->effectiveDashboardLayout($user) as $widget) {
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

    private function syncWidgetPreferences(User $user, array $layout): void
    {
        $widgetIds = collect($layout)->pluck('id')->filter()->values();

        $stylesByType = WidgetCardStyle::query()
            ->whereIn('widget_type', collect($layout)->pluck('type')->filter()->unique()->values())
            ->get()
            ->groupBy('widget_type');

        foreach ($layout as $widget) {
            $widgetId = (string) ($widget['id'] ?? '');
            $widgetType = (string) ($widget['type'] ?? '');
            if ($widgetId === '' || $widgetType === '') {
                continue;
            }

            $defaultStyle = $stylesByType->get($widgetType, collect())->firstWhere('is_default', true);

            HomeWidgetPreference::updateOrCreate(
            [
                'user_id' => $user->id,
                'widget_id' => $widgetId,
            ],
                [
                    'widget_type' => $widgetType,
                    'widget_card_style_id' => HomeWidgetPreference::query()
                        ->where('user_id', $user->id)
                        ->where('user_uuid_v7', $user->uuid_v7)
                        ->where('widget_id', $widgetId)
                        ->value('widget_card_style_id') ?: $defaultStyle?->id,
                ]
            );
        }

        HomeWidgetPreference::query()
            ->where('user_id', $user->id)
            ->where('user_uuid_v7', $user->uuid_v7)
            ->whereNotIn('widget_id', $widgetIds)
            ->delete();
    }

    private function effectiveDashboardLayout(User $user): array
    {
        $layout = $user->homepage_widget_layout;
        if (! is_array($layout) || count($layout) === 0) {
            return self::DEFAULT_DASHBOARD_LAYOUT;
        }

        return $layout;
    }

    private function defaultWidgetCardStyle(string $widgetType): ?WidgetCardStyle
    {
        return WidgetCardStyle::query()
            ->where('widget_type', $widgetType)
            ->orderByDesc('is_default')
            ->orderBy('label')
            ->first();
    }

    private function defaultWidgetCardStyleSlug(string $widgetType, array $widgetCardStyles): ?string
    {
        foreach (($widgetCardStyles[$widgetType] ?? []) as $style) {
            if (($style['is_default'] ?? false) === true) {
                return $style['slug'] ?? null;
            }
        }

        return null;
    }

    private function normalizedWidgetSettings(?User $user, string $widgetType, array $settings): array
    {
        $showShadow = $this->normalizedWidgetShowShadow($settings['show_shadow'] ?? null);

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
                'show_shadow' => $showShadow,
            ];
        }

        if ($widgetType === 'recent_uploads') {
            return [
                'recent_days' => $this->normalizedRecentUploadDays($settings['recent_days'] ?? null),
                'show_shadow' => $showShadow,
            ];
        }

        if ($widgetType === 'gallery_updates') {
            return [
                'recent_days' => $this->normalizedRecentUploadDays($settings['recent_days'] ?? null),
                'show_shadow' => $showShadow,
            ];
        }

        if ($widgetType === 'image_of_day') {
            return [
                'image_scope' => $this->normalizedImageOfDayScope($settings['image_scope'] ?? null),
                'show_shadow' => $showShadow,
            ];
        }

        if ($widgetType === 'my_archives') {
            return [
                'archive_source' => $this->normalizedMyArchivesSource($settings['archive_source'] ?? null),
                'show_shadow' => $showShadow,
            ];
        }

        return [
            'show_shadow' => $showShadow,
        ];
    }

    private function normalizedWidgetShowShadow(mixed $showShadow): bool
    {
        return filter_var($showShadow, FILTER_VALIDATE_BOOL) ?? false;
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

        return $this->viewableGalleriesQuery($user)
            ->select(['id', 'title', 'uuid_v7'])
            ->orderBy('title')
            ->get()
            ->map(fn (Gallery $gallery): array => [
                'id' => $gallery->id,
                'uuid_v7' => $gallery->uuid_v7_text,
                'title' => $gallery->title,
            ])
            ->values()
            ->all();
    }

    private function manageableGalleryOptions(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $query = Gallery::query()
            ->select(['id', 'title', 'owner_user_id', 'owner_user_uuid_v7', 'uuid_v7']);

        if (! $user->isAdmin()) {
            $query->where('owner_user_uuid_v7', $user->uuid_v7);
        }

        return $query
            ->orderBy('title')
            ->get()
            ->reject(function (Gallery $gallery) use ($user): bool {
                return $gallery->owner_user_uuid_v7 === $user->uuid_v7
                    && $gallery->title === 'Quick Upload';
            })
            ->map(fn (Gallery $gallery): array => [
                'id' => $gallery->id,
                'uuid_v7' => $gallery->uuid_v7_text,
                'title' => $gallery->title,
            ])
            ->values()
            ->all();
    }

    private function normalizedAccessibleGalleryId(?User $user, ?int $galleryId): ?int
    {
        return $this->normalizedAccessibleGalleryReference($user, $galleryId, null)['id'];
    }

    private function normalizedAccessibleGalleryReference(?User $user, mixed $galleryId, mixed $galleryUuid): array
    {
        if (! $user) {
            return ['id' => null, 'uuid_v7' => null];
        }

        $query = $this->viewableGalleriesQuery($user)->select(['id', 'uuid_v7']);
        $gallery = null;

        if ($normalizedUuid = $this->normalizeUuidV7($galleryUuid)) {
            $gallery = (clone $query)->where('uuid_v7', \App\Support\UuidV7::stringToBinary($normalizedUuid))->first();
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

    private function singleInstanceWidgetPreferenceByType(User $user, string $widgetType): array
    {
        $widgetCardStyles = $this->widgetCardStyles();
        $preferences = $this->widgetPreferences($user, $widgetCardStyles);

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

    private function renderWidgetBody(User $user, string $widgetType, array $preference): string
    {
        if ($widgetType === 'archive_viewer') {
            return view('home.widgets.archive-viewer', [
                'archiveViewer' => $this->archiveViewerPayload($user, $preference),
            ])->render();
        }

        if ($widgetType === 'gallery_updates') {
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

        return '';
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

    private function widgetTitle(User $user, string $widgetType, array $preference): string
    {
        if ($widgetType !== 'archive_viewer') {
            return $this->defaultWidgetTitle($widgetType);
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
                    'image:id,owner_user_id,owner_user_uuid_v7,original_filename,created_at,uuid_v7',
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

    private function myArchivesPayload(User $user, array $settings = []): Collection
    {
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

    private function randomImageryQuery(User $user, string $imageScope, ?int $excludeImageId = null): Builder
    {
        $query = GalleryImage::query()
            ->with([
                'gallery:id,title,slug,visibility,owner_user_id,owner_user_uuid_v7,preview_image_mime_type,preview_image_size_bytes,uuid_v7',
                'gallery.owner:id,uuid_v7,display_name',
                'image:id,owner_user_id,owner_user_uuid_v7,original_filename,created_at,uuid_v7',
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

    private function defaultWidgetTitle(string $widgetType): string
    {
        return match ($widgetType) {
            'gallery_updates' => 'My Recent Archive Updates',
            'quick_upload' => 'Quick Upload',
            'recent_uploads' => 'My Recent Image Uploads',
            'archive_viewer' => 'Archive Viewer',
            'image_of_day' => 'Random Image',
            'my_archives' => 'My Archives',
            default => 'Widget',
        };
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

    private function singleInstanceRuleMessage(array $layout): ?string
    {
        foreach (self::SINGLE_INSTANCE_WIDGET_TYPES as $widgetType => $message) {
            $count = collect($layout)->where('type', $widgetType)->count();
            if ($count > 1) {
                return $message;
            }
        }

        return null;
    }

    private function accessibleGalleryCount(?User $user): int
    {
        return (int) $this->viewableGalleriesQuery($user)->count();
    }

    private function accessibleImageCount(?User $user): int
    {
        $accessibleGalleryUuids = $this->viewableGalleriesQuery($user)->select('galleries.uuid_v7');

        return (int) GalleryImage::query()
            ->whereIn('gallery_uuid_v7', $accessibleGalleryUuids)
            ->whereHas('image', function (Builder $imageQuery): void {
                $imageQuery->whereNull('images.deleted_at');
            })
            ->distinct('image_uuid_v7')
            ->count('image_uuid_v7');
    }

    private function lastLoginText(?User $user): string
    {
        if (! $user) {
            return 'Not signed in';
        }

        if (! $user->last_login_at) {
            return 'No login recorded yet';
        }

        return $user->last_login_at->diffForHumans();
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
                        'stars' => $this->imageEngagementService->starGlyphs($average),
                    ],
                ];
            })
            ->all();
    }

    /**
     * @param  array<string, array{average:?float,count:int,stars:string}>  $ratingMap
     * @return array{average:?float,count:int,stars:string}
     */
    private function ratingSummaryForImage(Image $image, array $ratingMap): array
    {
        $key = base64_encode((string) $image->uuid_v7);

        return $ratingMap[$key] ?? [
            'average' => null,
            'count' => 0,
            'stars' => 'No public rating yet',
        ];
    }

    /**
     * @param  array{average:?float,count:int,stars:string}  $ratingSummary
     */
    private function imageTooltip(Image $image, Gallery $gallery, array $ratingSummary): string
    {
        $ownerName = $image->owner?->display_name
            ?? $gallery->owner?->display_name
            ?? 'Unknown owner';

        $ratingLine = $ratingSummary['average'] !== null
            ? 'Average rating: '.$ratingSummary['stars'].' ('.number_format((float) $ratingSummary['average'], 2).', '.$ratingSummary['count'].' vote'.($ratingSummary['count'] === 1 ? '' : 's').')'
            : 'Average rating: '.$ratingSummary['stars'];

        return implode("\n", [
            'Image: '.$image->original_filename,
            $ratingLine,
            'Archive: '.$gallery->title,
            'Owner: '.$ownerName,
            'Uploaded: '.($image->created_at?->diffForHumans() ?? 'recently'),
        ]);
    }
}
