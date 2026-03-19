<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\QuickUploadDraft;
use App\Models\QuickUploadDraftVariant;
use App\Models\User;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UploadController extends Controller
{
    private const DREAMHOST_WEB_UPLOAD_MAX_BYTES = 629145600;
    private const QUICK_UPLOAD_MAX_STAGED = 10;

    public function __construct(private readonly ImageService $imageService)
    {
    }

    public function create(Request $request)
    {
        $galleries = $this->manageableGalleries($request);

        return view('upload.create', [
            'galleries' => $galleries,
            'allowedUploadExtensions' => $this->imageService->allowedExtensions(),
        ]);
    }

    public function store(Request $request)
    {
        $maxUploadKilobytes = $this->uploadValidationKilobytes();

        $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['file', 'max:'.$maxUploadKilobytes],
            'gallery_ids' => ['array'],
            'gallery_ids.*' => ['integer'],
            'gallery_uuid_v7s' => ['array'],
            'gallery_uuid_v7s.*' => ['uuid'],
        ]);

        $files = $request->file('images', []);
        $selectedGalleryIds = collect($this->resolveModelPrimaryKeys(
            Gallery::class,
            $request->input('gallery_ids', []),
            $request->input('gallery_uuid_v7s', []),
            fn ($query) => $query->whereIn('id', $this->manageableGalleries($request)->pluck('id')->all())
        ));

        if ($selectedGalleryIds->isEmpty()) {
            throw ValidationException::withMessages([
                'gallery_ids' => 'Select at least one archive for this upload.',
            ]);
        }

        $createdCount = 0;
        $skipped = [];

        DB::transaction(function () use ($request, $files, $selectedGalleryIds, &$createdCount, &$skipped): void {
            $maxOrder = [];
            foreach ($selectedGalleryIds as $galleryId) {
                $galleryUuid = Gallery::query()->where('id', $galleryId)->value('uuid_v7');
                $maxOrder[$galleryId] = (int) GalleryImage::where('gallery_uuid_v7', $galleryUuid)->max('sort_order');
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

        if ($request->expectsJson()) {
            return response()->json([
                'uploaded' => true,
                'created_count' => $createdCount,
                'skipped' => $skipped,
                'message' => $message,
                'redirect_url' => route('library.index'),
            ]);
        }

        return redirect()->route('library.index')->with('status', $message);
    }

    public function quickStore(Request $request): JsonResponse
    {
        $maxUploadKilobytes = $this->uploadValidationKilobytes();

        $request->validate([
            'image' => ['required', 'file', 'max:'.$maxUploadKilobytes],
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

        if (QuickUploadDraft::where('owner_user_uuid_v7', $request->user()->uuid_v7)->count() >= self::QUICK_UPLOAD_MAX_STAGED) {
            return response()->json([
                'message' => self::QUICK_UPLOAD_MAX_STAGED.' staged uploads ready to apply. Apply or Cancel before uploading more.',
            ], 422);
        }

        try {
            [$draft, $draftCount] = DB::transaction(function () use ($request, $file): array {
                $draft = $this->storeQuickUploadDraft($file, $request->user()->id);

                return [
                    $draft->fresh(['variants']),
                    QuickUploadDraft::where('owner_user_uuid_v7', $request->user()->uuid_v7)->count(),
                ];
            });
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'staged' => true,
            'draft_count' => $draftCount,
            'item' => [
                'id' => $draft->id,
                'uuid_v7' => $draft->uuid_v7_text,
                'filename' => $draft->original_filename,
                'thumb_url' => route('upload.quick.draft.thumb', $draft),
            ],
        ]);
    }

    public function quickApply(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'gallery_id' => ['nullable', 'integer'],
            'gallery_uuid_v7' => ['nullable', 'uuid'],
        ]);
        $drafts = QuickUploadDraft::query()
            ->with('variants')
            ->where('owner_user_uuid_v7', $user->uuid_v7)
            ->orderBy('id')
            ->get();

        if ($drafts->isEmpty()) {
            return response()->json([
                'message' => 'There are no staged quick uploads to save.',
            ], 422);
        }

        $selectedGalleryId = $this->resolveModelPrimaryKey(
            Gallery::class,
            $data['gallery_id'] ?? null,
            $data['gallery_uuid_v7'] ?? null,
            fn ($query) => $query->where('owner_user_uuid_v7', $user->uuid_v7)
        );
        $selectedGallery = null;

        if ($selectedGalleryId) {
            $selectedGallery = $this->manageableQuickUploadTarget($user, $selectedGalleryId);
            if (! $selectedGallery) {
                return response()->json([
                    'message' => 'That archive is not available for quick upload.',
                ], 422);
            }
        }

        [$gallery, $savedCount] = DB::transaction(function () use ($user, $drafts, $selectedGallery): array {
            $gallery = $selectedGallery;

            if (! $gallery instanceof Gallery) {
                [$gallery] = $this->ensureQuickUploadGallery($user);
            }

            $nextSortOrder = (int) GalleryImage::where('gallery_uuid_v7', $gallery->uuid_v7)->max('sort_order');

            foreach ($drafts as $draft) {
                $image = $this->storeImageFromQuickUploadDraft($draft);
                $nextSortOrder++;

                GalleryImage::create([
                    'gallery_id' => $gallery->id,
                    'image_id' => $image->id,
                    'sort_order' => $nextSortOrder,
                ]);
            }

            $gallery->touch();
            QuickUploadDraft::whereIn('id', $drafts->pluck('id'))->delete();

            return [$gallery->fresh(), $drafts->count()];
        });

        return response()->json([
            'saved' => true,
            'saved_count' => $savedCount,
            'gallery' => [
                'id' => $gallery->id,
                'uuid_v7' => $gallery->uuid_v7_text,
                'title' => $gallery->title,
                'url' => route('galleries.show', $gallery),
            ],
        ]);
    }

    public function quickCancel(Request $request): JsonResponse
    {
        $deletedCount = QuickUploadDraft::query()
            ->where('owner_user_uuid_v7', $request->user()->uuid_v7)
            ->count();

        QuickUploadDraft::query()
            ->where('owner_user_uuid_v7', $request->user()->uuid_v7)
            ->delete();

        return response()->json([
            'cancelled' => true,
            'cancelled_count' => $deletedCount,
        ]);
    }

    public function quickDiscardDraft(Request $request, QuickUploadDraft $draft): JsonResponse
    {
        if ($draft->owner_user_uuid_v7 !== $request->user()->uuid_v7) {
            abort(403);
        }

        $draftId = $draft->id;
        $draft->delete();

        return response()->json([
            'discarded' => true,
            'draft_id' => $draftId,
            'draft_uuid_v7' => $draft->uuid_v7_text,
            'draft_count' => QuickUploadDraft::where('owner_user_uuid_v7', $request->user()->uuid_v7)->count(),
        ]);
    }

    public function quickDraftThumb(Request $request, QuickUploadDraft $draft)
    {
        if ($draft->owner_user_uuid_v7 !== $request->user()->uuid_v7) {
            abort(403);
        }

        $variant = $draft->variants()->where('variant_type', 'thumb')->first();
        if (! $variant || empty($variant->binary_blob)) {
            abort(404);
        }

        return response($variant->binary_blob, 200, [
            'Content-Type' => $variant->mime_type ?: 'image/jpeg',
            'Content-Length' => (string) strlen($variant->binary_blob),
            'Cache-Control' => 'private, max-age=60',
        ]);
    }

    private function manageableGalleries(Request $request)
    {
        $user = $request->user();
        return $this->manageableGalleryQuery($user)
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
            ])
                ->with('owner:id,uuid_v7,display_name')
            ->orderBy('title')
            ->get();
    }

    private function manageableGalleryQuery(User $user)
    {
        $query = Gallery::query();

        if (! $user->isAdmin()) {
            $query->where('owner_user_uuid_v7', $user->uuid_v7);
        }

        return $query;
    }

    private function manageableQuickUploadTarget(User $user, int $galleryId): ?Gallery
    {
        return $this->manageableGalleryQuery($user)
            ->where('id', $galleryId)
            ->first();
    }

    private function storeUploadedImage(UploadedFile $file, int $ownerUserId): Image
    {
        $result = $this->imageService->processUpload($file);

        return $this->storeImageFromPayload($result, $ownerUserId, $file->getClientOriginalName());
    }

    private function storeQuickUploadDraft(UploadedFile $file, int $ownerUserId): QuickUploadDraft
    {
        $result = $this->imageService->processUpload($file);

        $draft = QuickUploadDraft::create([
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
            QuickUploadDraftVariant::create([
                'quick_upload_draft_id' => $draft->id,
                'variant_type' => $variantType,
                'mime_type' => $variant['mime_type'],
                'stored_filename' => $variant['stored_filename'],
                'width' => $variant['width'],
                'height' => $variant['height'],
                'filesize_bytes' => $variant['filesize_bytes'],
                'binary_blob' => $variant['binary_blob'],
            ]);
        }

        return $draft;
    }

    private function storeImageFromQuickUploadDraft(QuickUploadDraft $draft): Image
    {
        $payload = [
            'stored_filename' => $draft->stored_filename,
            'mime_type' => $draft->mime_type,
            'width' => $draft->width,
            'height' => $draft->height,
            'filesize_bytes' => $draft->filesize_bytes,
            'checksum' => $draft->checksum,
            'original_blob' => $draft->original_blob,
            'metadata_json' => $draft->metadata_json,
            'variants' => $draft->variants->mapWithKeys(function (QuickUploadDraftVariant $variant): array {
                return [
                    $variant->variant_type => [
                        'stored_filename' => $variant->stored_filename,
                        'mime_type' => $variant->mime_type,
                        'width' => $variant->width,
                        'height' => $variant->height,
                        'filesize_bytes' => $variant->filesize_bytes,
                        'binary_blob' => $variant->binary_blob,
                    ],
                ];
            })->all(),
        ];

        return $this->storeImageFromPayload($payload, (int) $draft->owner_user_id, $draft->original_filename);
    }

    private function storeImageFromPayload(array $payload, int $ownerUserId, string $originalFilename): Image
    {
        $image = Image::create([
            'owner_user_id' => $ownerUserId,
            'original_filename' => $originalFilename,
            'stored_filename' => $payload['stored_filename'],
            'mime_type' => $payload['mime_type'],
            'width' => $payload['width'],
            'height' => $payload['height'],
            'filesize_bytes' => $payload['filesize_bytes'],
            'checksum' => $payload['checksum'],
            'original_blob' => $payload['original_blob'],
            'metadata_json' => $payload['metadata_json'],
        ]);

        foreach ($payload['variants'] as $variantType => $variant) {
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
            ->where('owner_user_uuid_v7', $user->uuid_v7)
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

    private function uploadValidationKilobytes(): int
    {
        $effectiveBytes = min(
            self::DREAMHOST_WEB_UPLOAD_MAX_BYTES,
            $this->phpIniBytes('upload_max_filesize'),
            $this->phpIniBytes('post_max_size')
        );

        return max(1, (int) floor($effectiveBytes / 1024));
    }

    private function phpIniBytes(string $directive): int
    {
        $rawValue = trim((string) ini_get($directive));
        if ($rawValue === '') {
            return PHP_INT_MAX;
        }

        $unit = strtolower(substr($rawValue, -1));
        $number = (float) $rawValue;

        return match ($unit) {
            'g' => (int) round($number * 1024 * 1024 * 1024),
            'm' => (int) round($number * 1024 * 1024),
            'k' => (int) round($number * 1024),
            default => (int) round((float) $rawValue),
        };
    }
}
