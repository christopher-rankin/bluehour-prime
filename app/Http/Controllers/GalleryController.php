<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryFavorite;
use App\Models\GalleryImage;
use App\Models\GalleryPermission;
use App\Models\Image;
use App\Models\User;
use App\Services\ArchiveStatsService;
use App\Services\DashboardService;
use App\Services\RecycleBinService;
use App\Support\GalleryHierarchy;
use App\Support\UuidV7;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GalleryController extends Controller
{
    private const PREVIEW_MAX_BYTES = 60000;

    public function __construct(
        private readonly ArchiveStatsService $archiveStatsService,
        private readonly DashboardService $dashboardService,
        private readonly RecycleBinService $recycleBinService,
    )
    {
    }

    public function index()
    {
        $user = Auth::user();

        if ($user) {
            return view('galleries.index', [
                'archivePageTitle' => 'My Archives',
                'archiveStats' => $this->archiveStatsService->forUser($user),
                ...$this->dashboardService->dashboardViewData($user, DashboardService::PAGE_MY_ARCHIVES),
            ]);
        }

        return view('galleries.index', [
            'archiveSections' => $this->dashboardService->archiveBrowserSections(null),
            'archiveStats' => $this->archiveStatsService->forUser(null),
            'archivePageTitle' => 'Public Archives',
        ]);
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
            'layout.*.type' => ['required', 'string', Rule::in($this->dashboardService->availableWidgetTypes(DashboardService::PAGE_MY_ARCHIVES))],
            'layout.*.x' => ['required', 'integer', 'min:0', 'max:47'],
            'layout.*.y' => ['required', 'integer', 'min:0', 'max:800'],
            'layout.*.w' => ['required', 'integer', 'min:1', 'max:48'],
            'layout.*.h' => ['required', 'integer', 'min:1', 'max:240'],
            'layout.*.grid_version' => ['nullable', 'integer'],
        ]);

        $layout = array_values($validated['layout']);

        if ($message = $this->dashboardService->singleInstanceRuleMessage(DashboardService::PAGE_MY_ARCHIVES, $layout)) {
            return response()->json([
                'message' => $message,
            ], 422);
        }

        $this->dashboardService->saveLayout(
            $user,
            DashboardService::PAGE_MY_ARCHIVES,
            $layout,
            isset($validated['authored_width_px']) ? (int) $validated['authored_width_px'] : null
        );

        return response()->json([
            'saved' => true,
            'authored_width_px' => isset($validated['authored_width_px']) ? (int) $validated['authored_width_px'] : null,
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function widget(Request $request, string $type)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $payload = $this->dashboardService->widgetMarkup($user, DashboardService::PAGE_MY_ARCHIVES, $type);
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
            DashboardService::PAGE_MY_ARCHIVES,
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

        $layout = $this->dashboardService->effectiveDashboardLayout($user, DashboardService::PAGE_MY_ARCHIVES);
        $widget = collect($layout)->firstWhere('id', $widgetId);
        if (! is_array($widget)) {
            return response()->json([
                'message' => 'That widget could not be found on your My Archives page.',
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
            DashboardService::PAGE_MY_ARCHIVES,
            $widgetId,
            $data['style_slug'] ?? null,
            (array) ($data['settings'] ?? [])
        );

        if (! $payload) {
            return response()->json([
                'message' => 'That widget could not be found on your My Archives page.',
            ], 404);
        }

        return response()->json($payload);
    }

    public function create()
    {
        $users = User::orderBy('display_name')->get();
        $authUser = Auth::user();

        return view('galleries.form', [
            'gallery' => null,
            'users' => $users,
            'selectedUserIds' => [],
            'previewImages' => $authUser ? $this->previewImagesForUser($authUser) : collect(),
            'parentGalleryOptions' => $authUser ? $this->parentGalleryOptionsForOwner($authUser) : [],
            'selectedParentGalleryUuidV7' => old('parent_gallery_uuid_v7', $this->normalizeUuidV7(request()->query('parent_gallery_uuid_v7'))),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'visibility' => ['required', 'in:public,restricted'],
            'parent_gallery_uuid_v7' => ['nullable', 'uuid'],
            'permitted_user_ids' => ['array'],
            'permitted_user_ids.*' => ['integer', 'exists:users,id'],
            'permitted_user_uuid_v7s' => ['array'],
            'permitted_user_uuid_v7s.*' => ['uuid'],
            'preview_mode' => ['nullable', 'in:none,upload,library'],
            'preview_upload' => ['nullable', 'file', 'image', 'max:8192'],
            'preview_image_id' => ['nullable', 'integer', 'exists:images,id'],
            'preview_image_uuid_v7' => ['nullable', 'uuid'],
        ]);

        $slug = $this->uniqueSlug($data['slug'] ?: $data['title']);
        $parentGallery = $this->resolvedParentGallery($data['parent_gallery_uuid_v7'] ?? null, $user);

        $gallery = Gallery::create([
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'visibility' => $data['visibility'],
            'owner_user_id' => $user->id,
            'parent_gallery_uuid_v7' => $parentGallery?->uuid_v7,
        ]);

        $this->syncPermissions($gallery, $this->resolvedPermittedUserIds($data));
        $this->applyPreviewFromRequest($gallery, $request, $data, $user, false);

        return redirect()->route('galleries.show', $gallery)->with('status', 'Gallery created.');
    }

    public function edit(Gallery $gallery)
    {
        $user = Auth::user();
        if (! $gallery->isManageableBy($user)) {
            abort(403);
        }

        $users = User::orderBy('display_name')->get();
        $selectedUserIds = $gallery->permissions()->pluck('user_id')->all();

        return view('galleries.form', [
            'gallery' => $gallery,
            'users' => $users,
            'selectedUserIds' => $selectedUserIds,
            'previewImages' => $this->previewImagesForGallery($gallery),
            'parentGalleryOptions' => $this->parentGalleryOptionsForOwner($gallery->owner, $gallery),
            'selectedParentGalleryUuidV7' => old('parent_gallery_uuid_v7', $gallery->parentGallery?->uuid_v7_text),
        ]);
    }

    public function update(Request $request, Gallery $gallery)
    {
        $user = $request->user();
        if (! $gallery->isManageableBy($user)) {
            abort(403);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'visibility' => ['required', 'in:public,restricted'],
            'parent_gallery_uuid_v7' => ['nullable', 'uuid'],
            'permitted_user_ids' => ['array'],
            'permitted_user_ids.*' => ['integer', 'exists:users,id'],
            'permitted_user_uuid_v7s' => ['array'],
            'permitted_user_uuid_v7s.*' => ['uuid'],
            'preview_mode' => ['nullable', 'in:keep,none,upload,library'],
            'preview_upload' => ['nullable', 'file', 'image', 'max:8192'],
            'preview_image_id' => ['nullable', 'integer', 'exists:images,id'],
            'preview_image_uuid_v7' => ['nullable', 'uuid'],
        ]);

        $parentGallery = $this->resolvedParentGallery($data['parent_gallery_uuid_v7'] ?? null, $gallery->owner ?? $user, $gallery);

        $gallery->update([
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['slug'] ?: $data['title'], $gallery->id),
            'description' => $data['description'] ?? null,
            'visibility' => $data['visibility'],
            'parent_gallery_uuid_v7' => $parentGallery?->uuid_v7,
        ]);

        $this->syncPermissions($gallery, $this->resolvedPermittedUserIds($data));
        $this->applyPreviewFromRequest($gallery, $request, $data, $user, true);

        return redirect()->route('galleries.show', $gallery)->with('status', 'Gallery updated.');
    }

    public function preview(Request $request, Gallery $gallery)
    {
        if (! $gallery->isViewableBy($request->user())) {
            abort(404);
        }

        if (! $gallery->hasPreviewImage() || empty($gallery->preview_image_blob)) {
            abort(404);
        }

        return response($gallery->preview_image_blob, 200, [
            'Content-Type' => $gallery->preview_image_mime_type,
            'Content-Length' => (string) ($gallery->preview_image_size_bytes ?? 0),
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function show(Gallery $gallery)
    {
        $user = Auth::user();
        if (! $gallery->isViewableBy($user)) {
            if (! $user) {
                return redirect()->guest(route('login'));
            }
            abort(403);
        }

        $galleryImages = GalleryImage::with(['image.variants'])
            ->where('gallery_uuid_v7', $gallery->uuid_v7)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $galleryImages = $galleryImages
            ->filter(fn (GalleryImage $item) => (bool) $item->image)
            ->values();

        $metadataMap = [];
        foreach ($galleryImages as $item) {
            $metadataMap[$item->image_id] = $this->metadataItemsForGallery($item->image, $gallery);
        }

        $ancestorChain = $gallery->ancestorChain()
            ->filter(fn (Gallery $ancestor) => $ancestor->isViewableBy($user))
            ->values();

        $parentGallery = $gallery->parentGallery && $gallery->parentGallery->isViewableBy($user)
            ? $gallery->parentGallery
            : null;

        $nestedArchiveRoots = $this->descendantArchiveRoots($gallery, $user);

        return view('galleries.show', [
            'gallery' => $gallery->load('metadataConfigs', 'owner'),
            'galleryImages' => $galleryImages,
            'metadataMap' => $metadataMap,
            'canManage' => $gallery->isManageableBy($user),
            'isFavorited' => $gallery->isFavoritedBy($user),
            'ancestorChain' => $ancestorChain,
            'parentGallery' => $parentGallery,
            'nestedArchiveRoots' => $nestedArchiveRoots,
        ]);
    }

    public function favorite(Request $request, Gallery $gallery)
    {
        $user = $request->user();
        if (! $user || ! $gallery->isViewableBy($user)) {
            abort(403);
        }

        GalleryFavorite::firstOrCreate([
            'user_uuid_v7' => $user->uuid_v7,
            'gallery_uuid_v7' => $gallery->uuid_v7,
        ]);

        return redirect()->route('galleries.show', $gallery)->with('status', 'Archive marked as a favorite.');
    }

    public function unfavorite(Request $request, Gallery $gallery)
    {
        $user = $request->user();
        if (! $user || ! $gallery->isViewableBy($user)) {
            abort(403);
        }

        GalleryFavorite::query()
            ->where('user_uuid_v7', $user->uuid_v7)
            ->where('gallery_uuid_v7', $gallery->uuid_v7)
            ->delete();

        return redirect()->route('galleries.show', $gallery)->with('status', 'Archive removed from favorites.');
    }

    public function destroy(Request $request, Gallery $gallery)
    {
        $user = $request->user();
        if (! $user || $gallery->owner_user_uuid_v7 !== $user->uuid_v7) {
            abort(403);
        }

        $result = $this->recycleBinService->recycleGallery($gallery);

        $recycledImageCount = count($result['image_ids'] ?? []);
        $recycledNestedArchiveCount = max(0, ((int) ($result['gallery_count'] ?? 1)) - 1);
        $messageParts = ['Archive moved to the Recycle Bin.'];

        if ($recycledNestedArchiveCount > 0) {
            $messageParts[] = $recycledNestedArchiveCount.' nested archive(s) were moved with it.';
        }

        if ($recycledImageCount > 0) {
            $messageParts[] = $recycledImageCount.' image(s) were moved with it.';
        }

        $message = implode(' ', $messageParts);

        return redirect()->route('galleries.index')->with('status', $message);
    }

    private function descendantArchiveRoots(Gallery $gallery, ?User $user): Collection
    {
        $descendantUuids = $gallery->descendantUuidBinaries();

        if ($descendantUuids === []) {
            return collect();
        }

        $descendants = Gallery::query()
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
            ->whereIn('uuid_v7', $descendantUuids)
            ->orderBy('title')
            ->get()
            ->filter(fn (Gallery $descendant) => $descendant->isViewableBy($user))
            ->values();

        $forest = GalleryHierarchy::buildForest($descendants);
        GalleryHierarchy::flattenForest($forest)->each(function (Gallery $descendant): void {
            $descendant->setAttribute('visible_nested_archive_count', $descendant->relationLoaded('childGalleries')
                ? $descendant->childGalleries->count()
                : 0);
        });

        return $forest;
    }

    private function parentGalleryOptionsForOwner(?User $owner, ?Gallery $gallery = null): array
    {
        if (! $owner) {
            return [];
        }

        $excludedUuids = $gallery
            ? collect([$gallery->uuid_v7])->merge($gallery->descendantUuidBinaries())->all()
            : [];

        $options = Gallery::query()
            ->select(['uuid_v7', 'title', 'parent_gallery_uuid_v7'])
            ->where('owner_user_uuid_v7', $owner->uuid_v7)
            ->when($excludedUuids !== [], function ($query) use ($excludedUuids): void {
                $query->whereNotIn('uuid_v7', $excludedUuids);
            })
            ->orderBy('title')
            ->get();

        $forest = GalleryHierarchy::buildForest($options);

        return GalleryHierarchy::flattenForest($forest)
            ->map(fn (Gallery $option): array => [
                'uuid_v7' => $option->uuid_v7_text,
                'label' => (string) ($option->getAttribute('hierarchy_label') ?? $option->title),
                'path' => (string) ($option->getAttribute('hierarchy_path') ?? $option->title),
            ])
            ->values()
            ->all();
    }

    private function resolvedParentGallery(mixed $parentGalleryUuid, ?User $owner, ?Gallery $gallery = null): ?Gallery
    {
        $normalizedParentUuid = $this->normalizeUuidV7($parentGalleryUuid);
        if (! $normalizedParentUuid) {
            return null;
        }

        if (! $owner) {
            throw ValidationException::withMessages([
                'parent_gallery_uuid_v7' => 'Only owned archives can be used as parent archives.',
            ]);
        }

        $query = Gallery::query()
            ->where('uuid_v7', UuidV7::stringToBinary($normalizedParentUuid))
            ->where('owner_user_uuid_v7', $owner->uuid_v7);

        if ($gallery) {
            $query->where('uuid_v7', '!=', $gallery->uuid_v7);
        }

        /** @var Gallery|null $parentGallery */
        $parentGallery = $query->first();

        if (! $parentGallery) {
            throw ValidationException::withMessages([
                'parent_gallery_uuid_v7' => 'Choose one of your existing archives as the parent archive.',
            ]);
        }

        if ($gallery) {
            $descendantKeys = collect($gallery->descendantUuidBinaries())
                ->map(fn (string $uuid) => bin2hex($uuid))
                ->all();

            if (in_array(bin2hex($parentGallery->uuid_v7), $descendantKeys, true)) {
                throw ValidationException::withMessages([
                    'parent_gallery_uuid_v7' => 'An archive cannot be moved inside one of its own nested archives.',
                ]);
            }
        }

        return $parentGallery;
    }

    private function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: Str::lower(Str::random(8));
        $slug = $base;
        $n = 2;

        while (true) {
            $query = Gallery::where('slug', $slug);
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }
            if (! $query->exists()) {
                return $slug;
            }
            $slug = $base.'-'.$n;
            $n++;
        }
    }

    private function syncPermissions(Gallery $gallery, array $userIds): void
    {
        $userIds = collect($userIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id !== (int) $gallery->owner_user_id)
            ->unique()
            ->values();

        GalleryPermission::where('gallery_uuid_v7', $gallery->uuid_v7)->delete();

        if ($gallery->visibility !== 'restricted') {
            return;
        }

        foreach ($userIds as $userId) {
            GalleryPermission::create([
                'gallery_id' => $gallery->id,
                'user_id' => $userId,
                'permission' => 'view',
            ]);
        }
    }

    private function resolvedPermittedUserIds(array $data): array
    {
        return $this->resolveModelPrimaryKeys(
            User::class,
            $data['permitted_user_ids'] ?? [],
            $data['permitted_user_uuid_v7s'] ?? []
        );
    }

    private function previewImagesForUser(User $user)
    {
        $query = Image::query()
            ->select(['id', 'owner_user_id', 'owner_user_uuid_v7', 'original_filename', 'mime_type', 'created_at', 'uuid_v7'])
            ->with('owner:id,uuid_v7,display_name')
            ->where('mime_type', 'like', 'image/%')
            ->orderByDesc('created_at')
            ->limit(250);

        if (! $user->isAdmin()) {
            $query->where('owner_user_uuid_v7', $user->uuid_v7);
        }

        return $query->get();
    }

    private function previewImagesForGallery(Gallery $gallery)
    {
        return $gallery->galleryImages()
            ->with([
                'image.owner:id,uuid_v7,display_name',
                'image.variants:id,image_uuid_v7,variant_type',
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->pluck('image')
            ->filter()
            ->unique('id')
            ->values();
    }

    private function applyPreviewFromRequest(
        Gallery $gallery,
        Request $request,
        array $data,
        User $user,
        bool $allowKeep
    ): void {
        $mode = (string) ($data['preview_mode'] ?? ($allowKeep ? 'keep' : 'none'));

        if ($mode === 'keep' && $allowKeep) {
            return;
        }

        if ($mode === 'none') {
            $this->clearGalleryPreview($gallery);

            return;
        }

        if ($mode === 'upload') {
            $file = $request->file('preview_upload');
            if (! $file) {
                throw ValidationException::withMessages([
                    'preview_upload' => 'Select an image file to upload as the gallery preview.',
                ]);
            }

            $binary = $this->buildPreviewJpegBinaryFromPath($file->getRealPath(), 'preview_upload');
            $this->writePreviewToGallery(
                $gallery,
                $binary,
                (string) ($file->getClientOriginalName() ?: 'preview-image.jpg'),
                null
            );

            return;
        }

        if ($mode === 'library') {
            $selectedImageId = $this->resolveModelPrimaryKey(
                Image::class,
                $data['preview_image_id'] ?? null,
                $data['preview_image_uuid_v7'] ?? null
            );
            if (! $selectedImageId) {
                throw ValidationException::withMessages([
                    'preview_image_id' => 'Select one of your uploaded images.',
                ]);
            }

            $image = Image::with('variants')->where('id', $selectedImageId)->first();
            if (! $image) {
                throw ValidationException::withMessages([
                    'preview_image_id' => 'That image is not available for use as a gallery preview.',
                ]);
            }

            if ($allowKeep) {
                $inGallery = GalleryImage::query()
                    ->where('gallery_uuid_v7', $gallery->uuid_v7)
                    ->where('image_uuid_v7', $image->uuid_v7)
                    ->exists();
                if (! $inGallery) {
                    throw ValidationException::withMessages([
                        'preview_image_id' => 'Select one of the images currently in this gallery.',
                    ]);
                }
            } elseif (! $this->canUseImageAsPreview($image, $user)) {
                throw ValidationException::withMessages([
                    'preview_image_id' => 'That image is not available for use as a gallery preview.',
                ]);
            }

            $variant = $image->variant('thumb');
            if (! $variant) {
                throw ValidationException::withMessages([
                    'preview_image_id' => 'Selected image does not have a preview-sized variant available.',
                ]);
            }

            if (empty($variant->binary_blob)) {
                throw ValidationException::withMessages([
                    'preview_image_id' => 'Selected image data could not be found in the database.',
                ]);
            }

            $binary = $this->buildPreviewJpegBinaryFromBinary($variant->binary_blob, 'preview_image_id');
            $this->writePreviewToGallery($gallery, $binary, $image->original_filename, $image->id);

            return;
        }

        throw ValidationException::withMessages([
            'preview_mode' => 'Invalid gallery preview option selected.',
        ]);
    }

    private function canUseImageAsPreview(Image $image, User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $image->owner_user_uuid_v7 === $user->uuid_v7;
    }

    private function writePreviewToGallery(
        Gallery $gallery,
        string $binary,
        string $filename,
        ?int $sourceImageId
    ): void {
        $gallery->forceFill([
            'preview_image_source_image_id' => $sourceImageId,
            'preview_image_filename' => $filename,
            'preview_image_mime_type' => 'image/jpeg',
            'preview_image_size_bytes' => strlen($binary),
            'preview_image_blob' => $binary,
            'preview_image_updated_at' => now(),
        ])->save();
    }

    private function buildPreviewJpegBinaryFromPath(string $path, string $errorField): string
    {
        $info = @getimagesize($path);
        if (! $info || empty($info['mime'])) {
            throw ValidationException::withMessages([
                $errorField => 'Unable to decode the selected image.',
            ]);
        }

        $source = match ((string) $info['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/gif' => @imagecreatefromgif($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };

        if (! $source) {
            throw ValidationException::withMessages([
                $errorField => 'Unsupported preview image format.',
            ]);
        }

        $srcWidth = (int) ($info[0] ?? 0);
        $srcHeight = (int) ($info[1] ?? 0);
        $ratio = min(420 / max(1, $srcWidth), 420 / max(1, $srcHeight), 1);
        $targetWidth = max(1, (int) round($srcWidth * $ratio));
        $targetHeight = max(1, (int) round($srcHeight * $ratio));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $srcWidth, $srcHeight);

        imagedestroy($source);

        foreach ([86, 80, 74, 68, 62, 56] as $quality) {
            ob_start();
            imagejpeg($canvas, null, $quality);
            $binary = (string) ob_get_clean();

            if ($binary !== '' && strlen($binary) <= self::PREVIEW_MAX_BYTES) {
                imagedestroy($canvas);

                return $binary;
            }
        }

        imagedestroy($canvas);

        throw ValidationException::withMessages([
            $errorField => 'Preview image is too detailed; use a simpler/smaller image.',
        ]);
    }

    private function buildPreviewJpegBinaryFromBinary(string $binary, string $errorField): string
    {
        $info = @getimagesizefromstring($binary);
        if (! $info || empty($info['mime'])) {
            throw ValidationException::withMessages([
                $errorField => 'Unable to decode the selected image.',
            ]);
        }

        $source = @imagecreatefromstring($binary);
        if (! $source) {
            throw ValidationException::withMessages([
                $errorField => 'Unsupported preview image format.',
            ]);
        }

        $srcWidth = (int) ($info[0] ?? 0);
        $srcHeight = (int) ($info[1] ?? 0);
        $ratio = min(420 / max(1, $srcWidth), 420 / max(1, $srcHeight), 1);
        $targetWidth = max(1, (int) round($srcWidth * $ratio));
        $targetHeight = max(1, (int) round($srcHeight * $ratio));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $srcWidth, $srcHeight);

        imagedestroy($source);

        foreach ([86, 80, 74, 68, 62, 56] as $quality) {
            ob_start();
            imagejpeg($canvas, null, $quality);
            $jpegBinary = (string) ob_get_clean();

            if ($jpegBinary !== '' && strlen($jpegBinary) <= self::PREVIEW_MAX_BYTES) {
                imagedestroy($canvas);

                return $jpegBinary;
            }
        }

        imagedestroy($canvas);

        throw ValidationException::withMessages([
            $errorField => 'Preview image is too detailed; use a simpler/smaller image.',
        ]);
    }

    private function clearGalleryPreview(Gallery $gallery): void
    {
        $gallery->forceFill([
            'preview_image_source_image_id' => null,
            'preview_image_filename' => null,
            'preview_image_mime_type' => null,
            'preview_image_size_bytes' => null,
            'preview_image_blob' => null,
            'preview_image_updated_at' => null,
        ])->save();
    }

    private function metadataItemsForGallery($image, Gallery $gallery): array
    {
        $payload = is_array($image->metadata_json) ? $image->metadata_json : [];
        $configs = $gallery->metadataConfigs->where('is_enabled', true)->sortBy('sort_order');

        $items = [];
        foreach ($configs as $config) {
            $value = $payload[$config->field_key] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $items[] = [
                'label' => $config->display_label,
                'value' => is_scalar($value) ? (string) $value : json_encode($value),
            ];
        }

        return $items;
    }
}
