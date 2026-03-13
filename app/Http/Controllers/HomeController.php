<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\HomeWidgetPreference;
use App\Models\Image;
use App\Models\QuickUploadDraft;
use App\Models\User;
use App\Models\WidgetCardStyle;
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

    private const DEFAULT_DASHBOARD_LAYOUT = [
        ['id' => 'gallery_updates-1', 'type' => 'gallery_updates', 'x' => 0, 'y' => 0, 'w' => 24, 'h' => 16, 'grid_version' => 3],
        ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 24, 'y' => 0, 'w' => 24, 'h' => 16, 'grid_version' => 3],
        ['id' => 'recent_uploads-1', 'type' => 'recent_uploads', 'x' => 0, 'y' => 16, 'w' => 48, 'h' => 28, 'grid_version' => 3],
    ];

    private const SINGLE_INSTANCE_WIDGET_TYPES = [
        'gallery_updates' => 'Only one Archive Updates widget can be added to the home page.',
        'recent_uploads' => 'Only one Recent Image Uploads widget can be added to the home page.',
    ];

    public function index(Request $request)
    {
        $user = $request->user();

        $galleryUpdates = $this->viewableGalleriesQuery($user)
            ->select([
                'id',
                'title',
                'slug',
                'visibility',
                'owner_user_id',
                'preview_image_mime_type',
                'preview_image_size_bytes',
                'updated_at',
            ])
            ->with(['owner:id,display_name'])
            ->orderByDesc('updated_at')
            ->limit(12)
            ->get();

        $recentUploads = $this->recentUploadLinks($user);
        $quickUploadDrafts = $this->quickUploadDrafts($user);
        $galleryCount = $this->accessibleGalleryCount($user);
        $imageCount = $this->accessibleImageCount($user);
        $lastLoginText = $this->lastLoginText($user);
        $widgetCardStyles = $this->widgetCardStyles();
        $widgetPreferences = $this->widgetPreferences($user, $widgetCardStyles);
        $viewableGalleries = $this->viewableGalleryOptions($user);

        return view('home', [
            'galleryUpdates' => $galleryUpdates,
            'recentUploads' => $recentUploads,
            'quickUploadDrafts' => $quickUploadDrafts,
            'isPersonalUploads' => (bool) $user,
            'dashboardLayout' => $user?->homepage_widget_layout,
            'widgetCardStyles' => $widgetCardStyles,
            'widgetPreferences' => $widgetPreferences,
            'viewableGalleries' => $viewableGalleries,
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
            'layout.*.type' => ['required', 'string', 'in:archive_stats,gallery_updates,quick_upload,recent_uploads,archive_viewer'],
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
            return response()->json([
                'type' => $type,
                'html' => view('home.widgets.archive-updates', [
                    'galleryUpdates' => $this->viewableGalleriesQuery($user)
                        ->select([
                            'id',
                            'title',
                            'slug',
                            'visibility',
                            'owner_user_id',
                            'preview_image_mime_type',
                            'preview_image_size_bytes',
                            'updated_at',
                        ])
                        ->with(['owner:id,display_name'])
                        ->orderByDesc('updated_at')
                        ->limit(12)
                        ->get(),
                ])->render(),
            ]);
        }

        if ($type === 'recent_uploads') {
            return response()->json([
                'type' => $type,
                'html' => view('home.widgets.recent-uploads', [
                    'recentUploads' => $this->recentUploadLinks($user),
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

        return response()->json([
            'widget_id' => $widgetId,
            'type' => $widget['type'] ?? '',
            'title' => $this->widgetTitle($user, (string) ($widget['type'] ?? ''), $preference),
            'preference' => $preference,
            'html' => $this->renderWidgetBody($user, (string) ($widget['type'] ?? ''), $preference),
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
            'settings.title_mode' => ['nullable', 'string', Rule::in(self::ARCHIVE_VIEWER_TITLE_MODES)],
            'settings.custom_title' => ['nullable', 'string', 'max:120'],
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
                ->orWhere('owner_user_id', $user->id)
                ->orWhereExists(function ($permissionQuery) use ($user): void {
                    $permissionQuery->selectRaw('1')
                        ->from('gallery_permissions')
                        ->whereColumn('gallery_permissions.gallery_id', 'galleries.id')
                        ->where('gallery_permissions.user_id', $user->id);
                });
        });
    }

    private function recentUploadLinks(?User $user): Collection
    {
        $query = GalleryImage::query()
            ->with([
                'gallery:id,title,slug,visibility,owner_user_id,preview_image_mime_type,preview_image_size_bytes',
                'image:id,owner_user_id,original_filename,created_at',
                'image.variants:id,image_id,variant_type,stored_filename',
            ])
            ->orderByDesc('created_at')
            ->limit(80);

        if ($user) {
            $query->whereHas('image', function (Builder $imageQuery) use ($user): void {
                $imageQuery->where('owner_user_id', $user->id);
            });
        } else {
            $query->whereHas('gallery', function (Builder $galleryQuery): void {
                $galleryQuery->where('visibility', 'public');
            });
        }

        return $query->get()
            ->filter(function (GalleryImage $galleryImage) use ($user): bool {
                $gallery = $galleryImage->gallery;
                if (! $gallery || ! $galleryImage->image) {
                    return false;
                }

                return $gallery->isViewableBy($user);
            })
            ->unique('image_id')
            ->take(12)
            ->map(function (GalleryImage $galleryImage) use ($user): array {
                $gallery = $galleryImage->gallery;
                $image = $galleryImage->image;

                return [
                    'gallery' => $gallery,
                    'image' => $image,
                    'thumb_url' => $this->resolveRecentUploadThumbUrl($gallery, $image),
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

        return asset('images/bluehour_atlas_icon/bluehour_atlas_icon_transparent_128.png');
    }

    private function quickUploadDrafts(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        return QuickUploadDraft::query()
            ->with([
                'variants:id,quick_upload_draft_id,variant_type',
            ])
            ->where('owner_user_id', $user->id)
            ->latest('created_at')
            ->limit(12)
            ->get()
            ->map(function (QuickUploadDraft $draft): array {
                return [
                    'id' => $draft->id,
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
                        ->where('widget_id', $widgetId)
                        ->value('widget_card_style_id') ?: $defaultStyle?->id,
                ]
            );
        }

        HomeWidgetPreference::query()
            ->where('user_id', $user->id)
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
        if ($widgetType === 'archive_viewer') {
            return [
                'gallery_id' => $this->normalizedAccessibleGalleryId(
                    $user,
                    isset($settings['gallery_id']) ? (int) $settings['gallery_id'] : null
                ),
                'title_mode' => $this->normalizedArchiveViewerTitleMode($settings['title_mode'] ?? null),
                'custom_title' => $this->normalizedArchiveViewerCustomTitle($settings['custom_title'] ?? null),
            ];
        }

        return $settings;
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

    private function viewableGalleryOptions(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return $this->viewableGalleriesQuery($user)
            ->select(['id', 'title'])
            ->orderBy('title')
            ->get()
            ->map(fn (Gallery $gallery): array => [
                'id' => $gallery->id,
                'title' => $gallery->title,
            ])
            ->values()
            ->all();
    }

    private function normalizedAccessibleGalleryId(?User $user, ?int $galleryId): ?int
    {
        if (! $user || ! $galleryId) {
            return null;
        }

        $gallery = $this->viewableGalleriesQuery($user)
            ->select(['id'])
            ->where('id', $galleryId)
            ->first();

        return $gallery ? (int) $gallery->id : null;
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
                'galleryUpdates' => $this->viewableGalleriesQuery($user)
                    ->select([
                        'id',
                        'title',
                        'slug',
                        'visibility',
                        'owner_user_id',
                        'preview_image_mime_type',
                        'preview_image_size_bytes',
                        'updated_at',
                    ])
                    ->with(['owner:id,display_name'])
                    ->orderByDesc('updated_at')
                    ->limit(12)
                    ->get(),
            ])->render();
        }

        if ($widgetType === 'recent_uploads') {
            return view('home.widgets.recent-uploads', [
                'recentUploads' => $this->recentUploadLinks($user),
                'isPersonalUploads' => true,
            ])->render();
        }

        return '';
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

        if ($galleryId) {
            $gallery = $this->viewableGalleriesQuery($user)
                ->select([
                    'id',
                    'title',
                    'slug',
                    'visibility',
                    'owner_user_id',
                    'preview_image_mime_type',
                    'preview_image_size_bytes',
                    'updated_at',
                ])
                ->where('id', $galleryId)
                ->first();
        }

        if ($gallery) {
            $images = GalleryImage::query()
                ->with([
                    'image:id,owner_user_id,original_filename,created_at',
                    'image.variants:id,image_id,variant_type,stored_filename',
                ])
                ->where('gallery_id', $gallery->id)
                ->orderByDesc('created_at')
                ->limit(12)
                ->get()
                ->filter(fn (GalleryImage $galleryImage): bool => (bool) $galleryImage->image)
                ->map(function (GalleryImage $galleryImage) use ($gallery, $user): array {
                    $image = $galleryImage->image;

                    return [
                        'gallery' => $gallery,
                        'image' => $image,
                        'thumb_url' => $this->resolveRecentUploadThumbUrl($gallery, $image),
                        'delete_url' => $image->isManageableBy($user)
                            ? route('library.images.destroy', $image)
                            : null,
                    ];
                })
                ->values();
        }

        return [
            'gallery' => $gallery,
            'images' => $images,
        ];
    }

    private function defaultWidgetTitle(string $widgetType): string
    {
        return match ($widgetType) {
            'gallery_updates' => 'Archive Updates',
            'quick_upload' => 'Quick Upload',
            'recent_uploads' => 'Recent Image Uploads',
            'archive_viewer' => 'Archive Viewer',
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
        $accessibleGalleryIds = $this->viewableGalleriesQuery($user)->select('galleries.id');

        return (int) GalleryImage::query()
            ->whereIn('gallery_id', $accessibleGalleryIds)
            ->whereHas('image')
            ->distinct('image_id')
            ->count('image_id');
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
}
