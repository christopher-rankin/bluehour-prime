<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\User;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    public function __construct(private readonly ImageService $imageService)
    {
    }

    public function create(Request $request)
    {
        $galleries = $this->manageableGalleries($request);

        return view('upload.create', ['galleries' => $galleries]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['file', 'max:65536'],
            'gallery_ids' => ['array'],
            'gallery_ids.*' => ['integer'],
        ]);

        $files = $request->file('images', []);
        $manageableIds = $this->manageableGalleries($request)->pluck('id')->all();
        $selectedGalleryIds = collect($request->input('gallery_ids', []))
            ->map(fn ($id) => (int) $id)
            ->intersect($manageableIds)
            ->values();

        $createdCount = 0;
        $skipped = [];

        DB::transaction(function () use ($request, $files, $selectedGalleryIds, &$createdCount, &$skipped): void {
            $maxOrder = [];
            foreach ($selectedGalleryIds as $galleryId) {
                $maxOrder[$galleryId] = (int) GalleryImage::where('gallery_id', $galleryId)->max('sort_order');
            }

            foreach ($files as $file) {
                if (! $this->imageService->isAllowedFile($file)) {
                    $skipped[] = $file->getClientOriginalName().' (unsupported extension)';
                    continue;
                }

                try {
                    $image = $this->storeUploadedImage($file, $request->user()->id);
                } catch (\Throwable $e) {
                    $skipped[] = $file->getClientOriginalName().' ('.$e->getMessage().')';
                    continue;
                }

                foreach ($selectedGalleryIds as $galleryId) {
                    $maxOrder[$galleryId]++;
                    GalleryImage::create([
                        'gallery_id' => $galleryId,
                        'image_id' => $image->id,
                        'sort_order' => $maxOrder[$galleryId],
                    ]);
                }

                $createdCount++;
            }

            if ($createdCount > 0 && $selectedGalleryIds->isNotEmpty()) {
                Gallery::whereIn('id', $selectedGalleryIds->all())->update(['updated_at' => now()]);
            }
        });

        $message = "Uploaded {$createdCount} image(s).";
        if (count($skipped) > 0) {
            $message .= ' Skipped: '.implode(', ', array_slice($skipped, 0, 5));
            if (count($skipped) > 5) {
                $message .= '...';
            }
        }

        return redirect()->route('library.index')->with('status', $message);
    }

    public function quickStore(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'max:65536'],
        ]);

        $file = $request->file('image');
        if (! $file instanceof UploadedFile) {
            return response()->json([
                'message' => 'No image file was provided.',
            ], 422);
        }

        if (! $this->imageService->isAllowedFile($file)) {
            return response()->json([
                'message' => 'That file type is not supported.',
            ], 422);
        }

        try {
            [$gallery, $createdGallery, $image] = DB::transaction(function () use ($request, $file): array {
                [$gallery, $createdGallery] = $this->ensureQuickUploadGallery($request->user());
                $image = $this->storeUploadedImage($file, $request->user()->id);

                $nextSortOrder = ((int) GalleryImage::where('gallery_id', $gallery->id)->max('sort_order')) + 1;
                GalleryImage::create([
                    'gallery_id' => $gallery->id,
                    'image_id' => $image->id,
                    'sort_order' => $nextSortOrder,
                ]);

                $gallery->touch();

                return [$gallery->fresh(), $createdGallery, $image->fresh(['variants'])];
            });
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'uploaded' => true,
            'created_gallery' => $createdGallery,
            'gallery' => [
                'title' => $gallery->title,
                'url' => route('galleries.show', $gallery),
            ],
            'item' => [
                'filename' => $image->original_filename,
                'thumb_url' => route('images.variant', [$gallery, $image, 'thumb']),
                'show_url' => route('images.show', [$gallery, $image]),
                'uploaded_at' => $image->created_at?->diffForHumans() ?? 'just now',
            ],
        ]);
    }

    private function manageableGalleries(Request $request)
    {
        $user = $request->user();
        $columns = [
            'id',
            'title',
            'slug',
            'visibility',
            'owner_user_id',
            'preview_image_mime_type',
            'preview_image_size_bytes',
        ];

        if ($user->isAdmin()) {
            return Gallery::select($columns)
                ->with('owner:id,display_name')
                ->orderBy('title')
                ->get();
        }

        return Gallery::select($columns)
            ->with('owner:id,display_name')
            ->where('owner_user_id', $user->id)
            ->orderBy('title')
            ->get();
    }

    private function storeUploadedImage(UploadedFile $file, int $ownerUserId): Image
    {
        $result = $this->imageService->processUpload($file);

        $image = Image::create([
            'owner_user_id' => $ownerUserId,
            'original_filename' => $file->getClientOriginalName(),
            'stored_filename' => $result['stored_filename'],
            'mime_type' => $result['mime_type'],
            'width' => $result['width'],
            'height' => $result['height'],
            'filesize_bytes' => $result['filesize_bytes'],
            'checksum' => $result['checksum'],
            'original_blob' => $result['original_blob'],
            'metadata_json' => $result['metadata_json'],
        ]);

        foreach ($result['variants'] as $variantType => $variant) {
            ImageVariant::create([
                'image_id' => $image->id,
                'variant_type' => $variantType,
                'mime_type' => $variant['mime_type'],
                'stored_filename' => $variant['stored_filename'],
                'width' => $variant['width'],
                'height' => $variant['height'],
                'filesize_bytes' => $variant['filesize_bytes'],
                'binary_blob' => $variant['binary_blob'],
            ]);
        }

        return $image;
    }

    private function ensureQuickUploadGallery(User $user): array
    {
        $gallery = Gallery::query()
            ->where('owner_user_id', $user->id)
            ->where('title', 'Quick Upload')
            ->orderBy('id')
            ->first();

        if ($gallery) {
            if ($gallery->visibility !== 'restricted') {
                $gallery->update(['visibility' => 'restricted']);
            }

            return [$gallery, false];
        }

        $gallery = Gallery::create([
            'title' => 'Quick Upload',
            'slug' => $this->uniqueGallerySlug('Quick Upload'),
            'description' => 'Private archive for homepage quick uploads.',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        return [$gallery, true];
    }

    private function uniqueGallerySlug(string $value): string
    {
        $base = Str::slug($value) ?: Str::lower(Str::random(8));
        $slug = $base;
        $n = 2;

        while (Gallery::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n;
            $n++;
        }

        return $slug;
    }
}
