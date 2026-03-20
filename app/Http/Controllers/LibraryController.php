<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Services\ArchiveStatsService;
use App\Services\RecycleBinService;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function __construct(
        private readonly ArchiveStatsService $archiveStatsService,
        private readonly RecycleBinService $recycleBinService,
    )
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $query = $this->manageableImageListingQuery($request)
            ->whereDoesntHave('themeBackgroundAssets')
            ->latest();

        $images = $query->limit(500)->get();

        return view('library.index', [
            'images' => $images,
            'archiveStats' => $this->archiveStatsService->forUser($user),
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
