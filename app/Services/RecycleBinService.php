<?php

namespace App\Services;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecycleBinService
{
    public function recycleGallery(Gallery $gallery): array
    {
        return DB::transaction(function () use ($gallery): array {
            $imageIds = GalleryImage::query()
                ->where('gallery_id', $gallery->id)
                ->pluck('image_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            $gallery->delete();

            $recycledImageIds = $this->recycleOrphanedImages($imageIds, $gallery->id);

            return [
                'gallery_id' => $gallery->id,
                'image_ids' => $recycledImageIds->all(),
                'recycled_at' => $gallery->deleted_at,
            ];
        });
    }

    public function recycleImage(Image $image): array
    {
        return DB::transaction(function () use ($image): array {
            if ($image->trashed()) {
                return [
                    'image_id' => $image->id,
                    'recycled_at' => $image->deleted_at,
                ];
            }

            $galleryIds = GalleryImage::query()
                ->where('image_id', $image->id)
                ->whereHas('gallery')
                ->pluck('gallery_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            $image->delete();

            if ($galleryIds->isNotEmpty()) {
                Gallery::query()
                    ->whereIn('id', $galleryIds->all())
                    ->update(['updated_at' => now()]);
            }

            return [
                'image_id' => $image->id,
                'recycled_at' => $image->deleted_at,
            ];
        });
    }

    private function recycleOrphanedImages(Collection $imageIds, int $deletedGalleryId): Collection
    {
        if ($imageIds->isEmpty()) {
            return collect();
        }

        $images = Image::query()
            ->whereIn('id', $imageIds->all())
            ->get()
            ->keyBy('id');

        return $imageIds
            ->filter(function (int $imageId) use ($deletedGalleryId): bool {
                return ! GalleryImage::query()
                    ->where('image_id', $imageId)
                    ->where('gallery_id', '!=', $deletedGalleryId)
                    ->whereHas('gallery')
                    ->exists();
            })
            ->map(function (int $imageId) use ($images): ?int {
                $image = $images->get($imageId);
                if (! $image || $image->trashed()) {
                    return null;
                }

                $this->recycleImage($image);

                return $imageId;
            })
            ->filter()
            ->values();
    }
}
