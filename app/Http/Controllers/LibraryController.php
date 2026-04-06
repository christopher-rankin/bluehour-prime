<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Services\ArchiveStatsService;
use App\Services\DashboardService;
use App\Services\RecycleBinService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\Process\Process;

class LibraryController extends Controller
{
    private const TEMPORARY_MY_IMAGES_CONTEXT_SESSION_KEY = 'library.my-images.temporary-context';

    private const TEMPORARY_MY_IMAGES_CONTEXT_TTL_SECONDS = 300;

    public function __construct(
        private readonly ArchiveStatsService $archiveStatsService,
        private readonly DashboardService $dashboardService,
        private readonly RecycleBinService $recycleBinService,
    )
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $temporaryPageContext = $this->temporaryMyImagesContext($request);
        $imageSearch = $this->dashboardService->buildImageSearchPayload($user, [
            'gallery_id' => $request->query('search_gallery_id'),
            'gallery_uuid_v7' => $request->query('search_gallery_uuid_v7'),
            'title' => $request->query('search_title'),
        ]);

        return view('library.index', [
            'archiveStats' => $this->archiveStatsService->forUser($user),
            ...$this->dashboardService->dashboardViewData($user, DashboardService::PAGE_MY_IMAGES, [
                'imageSearch' => $imageSearch,
                'pageContext' => $temporaryPageContext,
            ]),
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
            'layout.*.type' => ['required', 'string', Rule::in($this->dashboardService->availableWidgetTypes(DashboardService::PAGE_MY_IMAGES))],
            'layout.*.x' => ['required', 'integer', 'min:0', 'max:47'],
            'layout.*.y' => ['required', 'integer', 'min:0', 'max:800'],
            'layout.*.w' => ['required', 'integer', 'min:1', 'max:48'],
            'layout.*.h' => ['required', 'integer', 'min:1', 'max:240'],
            'layout.*.grid_version' => ['nullable', 'integer'],
        ]);

        $layout = array_values($validated['layout']);

        if ($message = $this->dashboardService->singleInstanceRuleMessage(DashboardService::PAGE_MY_IMAGES, $layout)) {
            return response()->json([
                'message' => $message,
            ], 422);
        }

        $this->dashboardService->saveLayout(
            $user,
            DashboardService::PAGE_MY_IMAGES,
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

        $payload = $this->dashboardService->widgetMarkup($user, DashboardService::PAGE_MY_IMAGES, $type, [
            'imageSearch' => $this->dashboardService->buildImageSearchPayload($user, [
                'gallery_id' => $request->query('search_gallery_id'),
                'gallery_uuid_v7' => $request->query('search_gallery_uuid_v7'),
                'title' => $request->query('search_title'),
            ]),
            'myImagesGridArchiveId' => $request->integer('archive_id') ?: $request->integer('search_gallery_id') ?: null,
            'myImagesGridSearchText' => trim((string) ($request->query('search_text', $request->query('search_title', '')))),
            'myImagesGridSelectedImageId' => $request->integer('selected_image_id') ?: null,
        ]);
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
            DashboardService::PAGE_MY_IMAGES,
            $widgetId,
            $request->input('exclude_image_id'),
            $request->input('exclude_image_uuid_v7'),
            [
                'imageSearch' => $this->dashboardService->buildImageSearchPayload($user, [
                    'gallery_id' => $request->query('search_gallery_id'),
                    'gallery_uuid_v7' => $request->query('search_gallery_uuid_v7'),
                    'title' => $request->query('search_title'),
                ]),
                'myImagesGridArchiveId' => $request->integer('archive_id') ?: $request->integer('search_gallery_id') ?: null,
                'myImagesGridSearchText' => trim((string) ($request->query('search_text', $request->query('search_title', '')))),
                'myImagesGridSelectedImageId' => $request->integer('selected_image_id') ?: null,
            ],
            $request->integer('page') ?: null,
            $request->integer('per_page') ?: null,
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

        $layout = $this->dashboardService->effectiveDashboardLayout($user, DashboardService::PAGE_MY_IMAGES);
        $widget = collect($layout)->firstWhere('id', $widgetId);
        if (! is_array($widget)) {
            return response()->json([
                'message' => 'That widget could not be found on your My Images page.',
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
            DashboardService::PAGE_MY_IMAGES,
            $widgetId,
            $data['style_slug'] ?? null,
            (array) ($data['settings'] ?? [])
        );

        if (! $payload) {
            return response()->json([
                'message' => 'That widget could not be found on your My Images page.',
            ], 404);
        }

        return response()->json($payload);
    }

    public function saveWorkspace(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $data = $request->validate([
            'workspace_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'layout' => ['required', 'array', 'min:1', 'max:24'],
            'authored_width_px' => ['nullable', 'integer', 'min:320', 'max:10000'],
            'layout.*.id' => ['required', 'string', 'max:120'],
            'layout.*.type' => ['required', 'string', Rule::in($this->dashboardService->availableWidgetTypes(DashboardService::PAGE_MY_IMAGES))],
            'layout.*.x' => ['required', 'integer', 'min:0', 'max:47'],
            'layout.*.y' => ['required', 'integer', 'min:0', 'max:800'],
            'layout.*.w' => ['required', 'integer', 'min:1', 'max:48'],
            'layout.*.h' => ['required', 'integer', 'min:1', 'max:240'],
            'layout.*.grid_version' => ['nullable', 'integer'],
            'widget_preferences' => ['nullable', 'array'],
            'context' => ['nullable', 'array'],
        ]);

        $layout = array_values($data['layout']);

        if ($message = $this->dashboardService->singleInstanceRuleMessage(DashboardService::PAGE_MY_IMAGES, $layout)) {
            return response()->json([
                'message' => $message,
            ], 422);
        }

        $payload = $this->dashboardService->saveWorkspace(
            $user,
            DashboardService::PAGE_MY_IMAGES,
            trim((string) ($data['name'] ?? '')),
            $layout,
            (array) ($data['widget_preferences'] ?? []),
            (array) ($data['context'] ?? []),
            isset($data['workspace_id']) ? (int) $data['workspace_id'] : null,
            isset($data['authored_width_px']) ? (int) $data['authored_width_px'] : null
        );

        if (! $payload) {
            return response()->json([
                'message' => 'That workspace could not be found.',
            ], 404);
        }

        return response()->json($payload);
    }

    public function activateWorkspace(Request $request, int $workspace)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $payload = $this->dashboardService->activateWorkspace(
            $user,
            DashboardService::PAGE_MY_IMAGES,
            $workspace
        );

        if (! $payload) {
            return response()->json([
                'message' => 'That workspace could not be found.',
            ], 404);
        }

        return response()->json($payload);
    }

    public function updateWorkspaceContext(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $data = $request->validate([
            'context' => ['required', 'array'],
        ]);

        $context = (array) $data['context'];
        $this->storeTemporaryMyImagesContext($request, $context);

        return response()->json([
            'saved' => true,
            'workspace_saved' => $this->dashboardService->updateActiveWorkspaceContext(
                $user,
                DashboardService::PAGE_MY_IMAGES,
                $context
            ),
        ]);
    }

    private function temporaryMyImagesContext(Request $request): array
    {
        $payload = $request->session()->get(self::TEMPORARY_MY_IMAGES_CONTEXT_SESSION_KEY);
        if (! is_array($payload)) {
            return [];
        }

        $expiresAt = $payload['expires_at'] ?? null;
        $context = $payload['context'] ?? null;
        if (! is_string($expiresAt) || ! is_array($context)) {
            $request->session()->forget(self::TEMPORARY_MY_IMAGES_CONTEXT_SESSION_KEY);
            return [];
        }

        try {
            $resolvedExpiry = Carbon::parse($expiresAt);
        } catch (\Throwable) {
            $request->session()->forget(self::TEMPORARY_MY_IMAGES_CONTEXT_SESSION_KEY);
            return [];
        }

        if ($resolvedExpiry->isPast()) {
            $request->session()->forget(self::TEMPORARY_MY_IMAGES_CONTEXT_SESSION_KEY);
            return [];
        }

        return $context;
    }

    private function storeTemporaryMyImagesContext(Request $request, array $context): void
    {
        $request->session()->put(self::TEMPORARY_MY_IMAGES_CONTEXT_SESSION_KEY, [
            'expires_at' => now()->addSeconds(self::TEMPORARY_MY_IMAGES_CONTEXT_TTL_SECONDS)->toIso8601String(),
            'context' => $context,
        ]);
    }

    public function recycleBin(Request $request)
    {
        $user = $request->user();

        $images = $this->manageableImageListingQuery($request, true)
            ->orderByDesc('deleted_at')
            ->limit(500)
            ->get();

        return view('library.recycle-bin', [
            'images' => $images,
            'archiveStats' => $this->archiveStatsService->forUser($user),
        ]);
    }

    public function systemImages(Request $request)
    {
        $user = $request->user();

        $images = Image::query()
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
            ])
            ->whereHas('themeBackgroundAssets')
            ->withCount('themeBackgroundAssets')
            ->latest()
            ->limit(500)
            ->get();

        return view('library.system-images', [
            'images' => $images,
            'archiveStats' => $this->archiveStatsService->forUser($user),
        ]);
    }

    public function emptyRecycleBin(Request $request)
    {
        $query = Image::onlyTrashed();

        if (! $request->user()->isAdmin()) {
            $query->where('owner_user_uuid_v7', $request->user()->uuid_v7);
        }

        $deletedCount = (clone $query)->count();
        $query->forceDelete();

        $message = $deletedCount === 0
            ? 'Recycle Bin was already empty.'
            : 'Recycle Bin emptied. Permanently deleted '.$deletedCount.' image(s).';

        if ($request->expectsJson()) {
            return response()->json([
                'emptied' => true,
                'deleted_count' => $deletedCount,
                'message' => $message,
                ...$this->formattedArchiveStatsPayload($request),
            ]);
        }

        return redirect()->back()->with('status', $message);
    }

    public function restore(Request $request, string $image)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $resolvedId = $this->resolveModelPrimaryKey(
            Image::class,
            $image,
            $image,
            function ($query) use ($user): void {
                $query->withTrashed();

                if (! $user->isAdmin()) {
                    $query->where('owner_user_uuid_v7', $user->uuid_v7);
                }
            }
        );

        if (! $resolvedId) {
            abort(404);
        }

        $resolvedImage = Image::withTrashed()->where('id', $resolvedId)->firstOrFail();
        if (! $resolvedImage->trashed()) {
            abort(404);
        }

        if (! $user->isAdmin() && $resolvedImage->owner_user_uuid_v7 !== $user->uuid_v7) {
            abort(403);
        }

        $result = $this->recycleBinService->restoreImage($resolvedImage);
        $restoredGalleryCount = (int) ($result['restored_gallery_count'] ?? 0);
        $message = $restoredGalleryCount > 0
            ? 'Image restored to '.$restoredGalleryCount.' archive'.($restoredGalleryCount === 1 ? '' : 's').'.'
            : 'Image restored.';

        if ($request->expectsJson()) {
            return response()->json([
                'restored' => true,
                'image_id' => $resolvedImage->id,
                'restored_gallery_count' => $restoredGalleryCount,
                'message' => $message,
                ...$this->formattedArchiveStatsPayload($request),
            ]);
        }

        return redirect()->route('library.recycle-bin')->with('status', $message);
    }

    public function thumb(Request $request, Image $image)
    {
        if (! $image->isManageableBy($request->user())) {
            abort(403);
        }

        $variant = $image->variant('thumb');
        if (! $variant) {
            abort(404);
        }

        if (empty($variant->binary_blob)) {
            abort(404);
        }

        return response($variant->binary_blob, 200, [
            'Content-Type' => $variant->mime_type ?: 'image/jpeg',
            'Content-Length' => (string) strlen($variant->binary_blob),
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function display(Request $request, Image $image)
    {
        if (! $image->isManageableBy($request->user())) {
            abort(403);
        }

        $variant = $image->variant('display') ?: $image->variant('thumb');
        if (! $variant) {
            abort(404);
        }

        if (empty($variant->binary_blob)) {
            abort(404);
        }

        return response($variant->binary_blob, 200, [
            'Content-Type' => $variant->mime_type ?: 'image/jpeg',
            'Content-Length' => (string) strlen($variant->binary_blob),
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function download(Request $request, Image $image)
    {
        if (! $image->isManageableBy($request->user())) {
            abort(403);
        }

        $targets = $this->imageConversionTargets();
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'format' => ['nullable', 'string', Rule::in(array_keys($targets))],
        ]);

        if (empty($image->original_blob)) {
            abort(404);
        }

        $currentFormat = $this->imageDownloadFormatForFilename($image->original_filename);
        $requestedFormat = (string) ($data['format'] ?? '');
        $requestedBasename = trim((string) ($data['name'] ?? ''));
        $downloadBasename = $requestedBasename !== ''
            ? $requestedBasename
            : pathinfo($image->original_filename, PATHINFO_FILENAME);

        if ($requestedFormat !== '' && ($currentFormat === '' || $requestedFormat !== $currentFormat)) {
            $target = $targets[$requestedFormat];
            $binary = $this->convertImageBinary($image, $target);
            if ($binary === null || $binary === '') {
                return response()->json([
                    'message' => 'Could not convert the image to '.$target['label'].'.',
                ], 422);
            }

            return response()->streamDownload(
                fn () => print($binary),
                $downloadBasename.'.'.$target['extension'],
                [
                    'Content-Type' => $target['mime_type'],
                    'Content-Length' => (string) strlen($binary),
                    'Cache-Control' => 'private, no-store, max-age=0',
                ]
            );
        }

        $downloadExtension = pathinfo($image->original_filename, PATHINFO_EXTENSION);
        $downloadName = $downloadExtension !== ''
            ? $downloadBasename.'.'.$downloadExtension
            : $downloadBasename;

        return response()->streamDownload(
            fn () => print($image->original_blob),
            $downloadName,
            [
                'Content-Type' => $image->mime_type ?: 'application/octet-stream',
                'Content-Length' => (string) strlen($image->original_blob),
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }

    public function convert(Request $request, Image $image)
    {
        if (! $image->isManageableBy($request->user())) {
            abort(403);
        }

        $targets = $this->imageConversionTargets();
        $data = $request->validate([
            'format' => ['required', 'string', Rule::in(array_keys($targets))],
        ]);

        if (empty($image->original_blob)) {
            abort(404);
        }

        $target = $targets[(string) $data['format']];
        $binary = $this->convertImageBinary($image, $target);
        if ($binary === null || $binary === '') {
            return response()->json([
                'message' => 'Could not convert the image to '.$target['label'].'.',
            ], 422);
        }

        $downloadName = pathinfo($image->original_filename, PATHINFO_FILENAME).'.'.$target['extension'];

        return response()->streamDownload(
            fn () => print($binary),
            $downloadName,
            [
                'Content-Type' => $target['mime_type'],
                'Content-Length' => (string) strlen($binary),
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }

    public function recycleBinThumb(Request $request, string $image)
    {
        $resolvedId = $this->resolveModelPrimaryKey(
            Image::class,
            $image,
            $image,
            function ($query) use ($request): void {
                $query->withTrashed();

                if (! $request->user()->isAdmin()) {
                    $query->where('owner_user_uuid_v7', $request->user()->uuid_v7);
                }
            }
        );

        if (! $resolvedId) {
            abort(404);
        }

        $resolvedImage = Image::withTrashed()->where('id', $resolvedId)->firstOrFail();
        if (! $resolvedImage->trashed()) {
            abort(404);
        }

        $variant = $resolvedImage->variant('thumb');
        if (! $variant) {
            abort(404);
        }

        if (empty($variant->binary_blob)) {
            abort(404);
        }

        return response($variant->binary_blob, 200, [
            'Content-Type' => $variant->mime_type ?: 'image/jpeg',
            'Content-Length' => (string) strlen($variant->binary_blob),
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function editGalleries(Request $request, Image $image)
    {
        if (! $image->isManageableBy($request->user())) {
            abort(403);
        }

        $galleries = $this->manageableGalleries($request);
        $selectedGalleryIds = GalleryImage::where('image_uuid_v7', $image->uuid_v7)->pluck('gallery_id')->all();

        return view('library.image-galleries', [
            'image' => $image,
            'galleries' => $galleries,
            'selectedGalleryIds' => $selectedGalleryIds,
        ]);
    }

    public function updateGalleries(Request $request, Image $image)
    {
        if (! $image->isManageableBy($request->user())) {
            abort(403);
        }

        $request->validate([
            'gallery_ids' => ['array'],
            'gallery_ids.*' => ['integer'],
            'gallery_uuid_v7s' => ['array'],
            'gallery_uuid_v7s.*' => ['uuid'],
        ]);

        $manageableIds = $this->manageableGalleries($request)->pluck('id')->all();
        $selectedIds = collect($this->resolveModelPrimaryKeys(
            Gallery::class,
            $request->input('gallery_ids', []),
            $request->input('gallery_uuid_v7s', []),
            fn ($query) => $query->whereIn('id', $manageableIds)
        ));

        $manageableGalleryUuids = Gallery::query()
            ->whereIn('id', $manageableIds)
            ->pluck('uuid_v7');

        $existingLinks = GalleryImage::where('image_uuid_v7', $image->uuid_v7)
            ->whereIn('gallery_uuid_v7', $manageableGalleryUuids)
            ->get();

        $existingByGallery = $existingLinks->keyBy('gallery_id');
        $changedGalleryIds = collect();

        foreach ($existingByGallery as $galleryId => $link) {
            if (! $selectedIds->contains((int) $galleryId)) {
                $link->delete();
                $changedGalleryIds->push((int) $galleryId);
            }
        }

        foreach ($selectedIds as $galleryId) {
            if ($existingByGallery->has($galleryId)) {
                continue;
            }

            $gallery = Gallery::query()->select(['id', 'uuid_v7'])->where('id', $galleryId)->firstOrFail();
            $maxOrder = (int) GalleryImage::where('gallery_uuid_v7', $gallery->uuid_v7)->max('sort_order');
            GalleryImage::create([
                'gallery_id' => $galleryId,
                'image_id' => $image->id,
                'sort_order' => $maxOrder + 1,
            ]);
            $changedGalleryIds->push((int) $galleryId);
        }

        if ($changedGalleryIds->isNotEmpty()) {
            Gallery::whereIn('id', $changedGalleryIds->unique()->values()->all())
                ->update(['updated_at' => now()]);
        }

        return redirect()->route('library.index')->with('status', 'Gallery assignments updated.');
    }

    public function rename(Request $request, Image $image)
    {
        $user = $request->user();
        if (! $user || $image->owner_user_uuid_v7 !== $user->uuid_v7) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $nextName = trim((string) ($data['name'] ?? ''));
        if ($nextName === '') {
            return response()->json([
                'message' => 'Image name is required.',
            ], 422);
        }

        $wasDirty = $image->original_filename !== $nextName;

        if ($wasDirty) {
            $image->forceFill([
                'original_filename' => $nextName,
            ])->save();
        }

        return response()->json([
            'saved' => $wasDirty,
            'dirty' => $wasDirty,
            'image_id' => $image->id,
            'filename' => $image->original_filename,
        ]);
    }

    public function metadata(Request $request, Image $image)
    {
        $user = $request->user();
        if (! $user || $image->owner_user_uuid_v7 !== $user->uuid_v7) {
            abort(403);
        }

        return response()->json($this->imageMetadataPayload($image));
    }

    public function updateMetadata(Request $request, Image $image)
    {
        $user = $request->user();
        if (! $user || $image->owner_user_uuid_v7 !== $user->uuid_v7) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'metadata' => ['nullable', 'array', 'max:300'],
            'metadata.*.key' => ['nullable', 'string', 'max:120'],
            'metadata.*.value' => ['nullable', 'string', 'max:4000'],
        ]);

        $currentName = (string) $image->original_filename;
        $extension = (string) pathinfo($currentName, PATHINFO_EXTENSION);
        $nextBasename = trim((string) ($data['name'] ?? ''));
        if ($nextBasename === '') {
            return response()->json([
                'message' => 'Image name is required.',
            ], 422);
        }

        $nextName = $extension !== '' ? $nextBasename.'.'.$extension : $nextBasename;
        $existingMetadata = is_array($image->metadata_json) ? $image->metadata_json : [];
        $nextMetadata = $this->mergeImageMetadataPayload(
            $existingMetadata,
            $this->normalizeImageMetadataEntries((array) ($data['metadata'] ?? []))
        );

        $wasDirty = $currentName !== $nextName || $existingMetadata != $nextMetadata;

        if ($wasDirty) {
            $image->forceFill([
                'original_filename' => $nextName,
                'metadata_json' => $nextMetadata,
            ])->save();
        }

        return response()->json([
            'saved' => $wasDirty,
            'dirty' => $wasDirty,
            ...$this->imageMetadataPayload($image->fresh() ?: $image),
        ]);
    }

    public function destroy(Request $request, Image $image)
    {
        $user = $request->user();
        if (! $user || $image->owner_user_uuid_v7 !== $user->uuid_v7) {
            abort(403);
        }

        $result = $this->recycleBinService->recycleImage($image);

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'recycled' => true,
                'image_id' => $image->id,
                'recycled_at' => optional($result['recycled_at'] ?? null)?->toIso8601String(),
                ...$this->formattedArchiveStatsPayload($request),
            ]);
        }

        return redirect()->route('library.index')->with('status', 'Image moved to the Recycle Bin.');
    }

    private function manageableImageListingQuery(Request $request, bool $trashed = false)
    {
        $user = $request->user();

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

    private function formattedArchiveStatsPayload(Request $request): array
    {
        $stats = $this->archiveStatsService->forUser($request->user());

        return [
            'last_login_text' => $stats['last_login_text'],
            'accessible_gallery_count' => $stats['accessible_gallery_count'],
            'accessible_gallery_count_text' => number_format($stats['accessible_gallery_count']),
            'accessible_image_count' => $stats['accessible_image_count'],
            'accessible_image_count_text' => number_format($stats['accessible_image_count']),
        ];
    }

    private function imageConversionTargets(): array
    {
        return [
            'jpg' => [
                'label' => 'JPG',
                'extension' => 'jpg',
                'mime_type' => 'image/jpeg',
                'alpha' => false,
                'writer' => fn (\GdImage $canvas): bool => imagejpeg($canvas, null, 92),
            ],
            'png' => [
                'label' => 'PNG',
                'extension' => 'png',
                'mime_type' => 'image/png',
                'alpha' => true,
                'writer' => fn (\GdImage $canvas): bool => imagepng($canvas, null, 6),
            ],
            'webp' => [
                'label' => 'WebP',
                'extension' => 'webp',
                'mime_type' => 'image/webp',
                'alpha' => true,
                'writer' => fn (\GdImage $canvas): bool => function_exists('imagewebp') && imagewebp($canvas, null, 90),
            ],
            'gif' => [
                'label' => 'GIF',
                'extension' => 'gif',
                'mime_type' => 'image/gif',
                'alpha' => true,
                'writer' => fn (\GdImage $canvas): bool => function_exists('imagegif') && imagegif($canvas),
            ],
            'bmp' => [
                'label' => 'BMP',
                'extension' => 'bmp',
                'mime_type' => 'image/bmp',
                'encoder' => 'gd',
                'alpha' => false,
                'writer' => fn (\GdImage $canvas): bool => function_exists('imagebmp') && imagebmp($canvas),
            ],
            'tiff' => [
                'label' => 'TIFF',
                'extension' => 'tiff',
                'mime_type' => 'image/tiff',
                'encoder' => 'imagemagick',
                'format' => 'TIFF',
            ],
        ];
    }

    private function convertImageBinary(Image $image, array $target): ?string
    {
        if (($target['encoder'] ?? 'gd') === 'imagemagick') {
            return $this->convertImageBinaryWithImageMagick($image, $target);
        }

        return $this->convertImageBinaryWithGd($image->original_blob, $target);
    }

    private function convertImageBinaryWithGd(string $sourceBinary, array $target): ?string
    {
        $source = @imagecreatefromstring($sourceBinary);
        if (! $source) {
            return null;
        }

        $canvas = $this->conversionCanvasFor($source, (bool) ($target['alpha'] ?? false));

        ob_start();
        $encoded = ($target['writer'])($canvas);
        $binary = $encoded ? (string) ob_get_clean() : '';
        imagedestroy($canvas);
        imagedestroy($source);

        if (! $encoded || $binary === '') {
            return null;
        }

        return $binary;
    }

    private function convertImageBinaryWithImageMagick(Image $image, array $target): ?string
    {
        if (class_exists(\Imagick::class)) {
            try {
                $imagick = new \Imagick();
                $imagick->readImageBlob($image->original_blob);
                $imagick->setImageFormat((string) ($target['format'] ?? $target['extension']));
                $binary = (string) $imagick->getImageBlob();
                $imagick->clear();
                $imagick->destroy();

                return $binary !== '' ? $binary : null;
            } catch (\Throwable) {
                // Fall back to the CLI binary when the extension cannot decode/encode this image.
            }
        }

        $binaryPath = $this->imageMagickBinaryPath();
        if (! $binaryPath) {
            return null;
        }

        $sourceExtension = strtolower((string) pathinfo($image->original_filename, PATHINFO_EXTENSION));
        if (! preg_match('/^[a-z0-9]{1,10}$/', $sourceExtension)) {
            $sourceExtension = 'img';
        }

        $temporaryDirectory = sys_get_temp_dir().'/bluehour-image-convert-'.bin2hex(random_bytes(12));
        if (! mkdir($temporaryDirectory, 0700, true) && ! is_dir($temporaryDirectory)) {
            return null;
        }

        $inputPath = $temporaryDirectory.'/source.'.$sourceExtension;
        $outputPath = $temporaryDirectory.'/converted.'.$target['extension'];

        try {
            if (file_put_contents($inputPath, $image->original_blob) === false) {
                return null;
            }

            $process = new Process([$binaryPath, $inputPath, $outputPath]);
            $process->setTimeout(30);
            $process->run();

            if (! $process->isSuccessful() || ! is_file($outputPath)) {
                return null;
            }

            $binary = file_get_contents($outputPath);

            return is_string($binary) && $binary !== '' ? $binary : null;
        } finally {
            @unlink($inputPath);
            @unlink($outputPath);
            @rmdir($temporaryDirectory);
        }
    }

    private function imageMagickBinaryPath(): ?string
    {
        foreach ([
            '/opt/homebrew/bin/magick',
            '/usr/local/bin/magick',
            '/usr/bin/magick',
            '/opt/homebrew/bin/convert',
            '/usr/local/bin/convert',
            '/usr/bin/convert',
        ] as $candidate) {
            if (is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function imageDownloadFormatForFilename(string $filename): string
    {
        return match (strtolower((string) pathinfo($filename, PATHINFO_EXTENSION))) {
            'jpeg' => 'jpg',
            'tif' => 'tiff',
            'jpg', 'png', 'webp', 'gif', 'bmp', 'tiff' => strtolower((string) pathinfo($filename, PATHINFO_EXTENSION)),
            default => '',
        };
    }

    private function imageMetadataPayload(Image $image): array
    {
        $editableMetadata = [];
        foreach ((array) ($image->metadata_json ?? []) as $key => $value) {
            if ($key === '_bluehour') {
                continue;
            }

            $editableMetadata[] = [
                'key' => (string) $key,
                'value' => $this->metadataFieldValue($value),
            ];
        }

        $extension = (string) pathinfo($image->original_filename, PATHINFO_EXTENSION);

        return [
            'image_id' => $image->id,
            'filename' => $image->original_filename,
            'basename' => pathinfo($image->original_filename, PATHINFO_FILENAME),
            'extension' => $extension !== '' ? '.'.$extension : '',
            'metadata' => $editableMetadata,
        ];
    }

    private function metadataFieldValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return json_encode($value, JSON_UNESCAPED_SLASHES) ?: '';
    }

    private function normalizeImageMetadataEntries(array $entries): array
    {
        $metadata = [];

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $key = trim((string) ($entry['key'] ?? ''));
            $value = trim((string) ($entry['value'] ?? ''));

            if ($key === '' && $value === '') {
                continue;
            }

            if ($key === '' || $key === '_bluehour' || str_starts_with($key, '_bluehour.')) {
                continue;
            }

            $metadata[$key] = $this->coerceImageMetadataValue($value);
        }

        return $metadata;
    }

    private function coerceImageMetadataValue(string $value): mixed
    {
        if ($value === '') {
            return '';
        }

        if ($value === 'true') {
            return true;
        }

        if ($value === 'false') {
            return false;
        }

        if ($value === 'null') {
            return null;
        }

        if (preg_match('/^-?(?:0|[1-9]\d*)$/', $value)) {
            return (int) $value;
        }

        if (preg_match('/^-?(?:0|[1-9]\d*)\.\d+$/', $value)) {
            return (float) $value;
        }

        return $value;
    }

    private function mergeImageMetadataPayload(array $existingMetadata, array $editableMetadata): array
    {
        if (! array_key_exists('_bluehour', $existingMetadata)) {
            return $editableMetadata;
        }

        return [
            ...$editableMetadata,
            '_bluehour' => $existingMetadata['_bluehour'],
        ];
    }

    private function conversionCanvasFor(\GdImage $source, bool $preserveAlpha): \GdImage
    {
        $width = max(1, imagesx($source));
        $height = max(1, imagesy($source));
        $canvas = imagecreatetruecolor($width, $height);

        if ($preserveAlpha) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $fill = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        } else {
            $fill = imagecolorallocate($canvas, 255, 255, 255);
        }

        imagefilledrectangle($canvas, 0, 0, $width, $height, $fill);
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

        return $canvas;
    }

    private function manageableGalleries(Request $request)
    {
        $user = $request->user();
        $columns = [
            'id',
            'uuid_v7',
            'title',
            'slug',
            'visibility',
            'owner_user_id',
            'owner_user_uuid_v7',
            'preview_image_mime_type',
            'preview_image_size_bytes',
        ];

        if ($user->isAdmin()) {
            return Gallery::select($columns)
                ->with('owner:id,uuid_v7,display_name')
                ->orderBy('title')
                ->get();
        }

        return Gallery::select($columns)
            ->with('owner:id,uuid_v7,display_name')
            ->where('owner_user_uuid_v7', $user->uuid_v7)
            ->orderBy('title')
            ->get();
    }
}
