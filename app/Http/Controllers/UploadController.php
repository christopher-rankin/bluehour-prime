<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
                    $result = $this->imageService->processUpload($file);
                } catch (\Throwable $e) {
                    $skipped[] = $file->getClientOriginalName().' ('.$e->getMessage().')';
                    continue;
                }

                $image = Image::create([
                    'owner_user_id' => $request->user()->id,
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
}
