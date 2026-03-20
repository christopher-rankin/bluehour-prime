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
            $imageUuids = GalleryImage::query()
                ->where('gallery_uuid_v7', $gallery->uuid_v7)
                ->pluck('image_uuid_v7')
                ->unique()
                ->values();

            $gallery->delete();

            $recycledImageIds = $this->recycleOrphanedImages($imageUuids, $gallery->uuid_v7);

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

            $galleryUuids = GalleryImage::query()
                ->where('image_uuid_v7', $image->uuid_v7)
                ->whereHas('gallery')
                ->pluck('gallery_uuid_v7')
                ->unique()
                ->values();

            $image->delete();

            if ($galleryUuids->isNotEmpty()) {
                Gallery::query()
                    ->whereIn('uuid_v7', $galleryUuids->all())
                    ->update(['updated_at' => now()]);
            }

            return [
                'image_id' => $image->id,
                'recycled_at' => $image->deleted_at,
            ];
        });
    }

    public function restoreImage(Image $image): array
    {
        return DB::transaction(function () use ($image): array {
            $galleryUuids = GalleryImage::query()
                ->where('image_uuid_v7', $image->uuid_v7)
                ->whereHas('gallery')
                ->pluck('gallery_uuid_v7')
                ->unique()
                ->values();

            if ($image->trashed()) {
                $image->restore();
            }

            if ($galleryUuids->isNotEmpty()) {
                Gallery::query()
                    ->whereIn('uuid_v7', $galleryUuids->all())
                    ->update(['updated_at' => now()]);
            }

            return [
                'image_id' => $image->id,
                'restored_gallery_count' => $galleryUuids->count(),
            ];
        });
    }

    private function recycleOrphanedImages(Collection $imageUuids, string $deletedGalleryUuid): Collection
    {
        if ($imageUuids->isEmpty()) {
            return collect();
        }

        $images = Image::query()
            ->whereIn('uuid_v7', $imageUuids->all())
            ->get()
            ->keyBy(fn (Image $image) => bin2hex($image->uuid_v7));

        return $imageUuids
            ->filter(function (string $imageUuid) use ($deletedGalleryUuid): bool {
                return ! GalleryImage::query()
                    ->where('image_uuid_v7', $imageUuid)
                    ->where('gallery_uuid_v7', '!=', $deletedGalleryUuid)
                    ->whereHas('gallery')
                    ->exists();
            })
            ->map(function (string $imageUuid) use ($images): ?int {
                $image = $images->get(bin2hex($imageUuid));
                if (! $image || $image->trashed()) {
                    return null;
                }

                $this->recycleImage($image);

                return $image->id;
            })
            ->filter()
            ->values();
    }
}
