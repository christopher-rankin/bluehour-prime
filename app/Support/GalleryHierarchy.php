<?php

namespace App\Support;

use App\Models\Gallery;
use Illuminate\Support\Collection;

class GalleryHierarchy
{
    public static function buildForest(Collection $galleries, string $separator = ' / '): Collection
    {
        if ($galleries->isEmpty()) {
            return collect();
        }

        $pathMap = self::pathMap($galleries, $separator);
        $sorted = $galleries
            ->sortBy(function (Gallery $gallery) use ($pathMap): string {
                $key = self::galleryKey($gallery);

                return mb_strtolower($pathMap[$key] ?? $gallery->title);
            })
            ->values();

        $byKey = [];
        foreach ($sorted as $gallery) {
            $key = self::galleryKey($gallery);

            $gallery->setRelation('childGalleries', collect());
            $gallery->setAttribute('hierarchy_path', $pathMap[$key] ?? $gallery->title);
            $byKey[$key] = $gallery;
        }

        $roots = collect();

        foreach ($sorted as $gallery) {
            $key = self::galleryKey($gallery);
            $parentKey = self::binaryKey($gallery->getAttribute('parent_gallery_uuid_v7'));

            if ($parentKey && $parentKey !== $key && isset($byKey[$parentKey])) {
                /** @var \Illuminate\Support\Collection $children */
                $children = $byKey[$parentKey]->getRelation('childGalleries');
                $children->push($gallery);
                $byKey[$parentKey]->setRelation('childGalleries', $children);

                continue;
            }

            $roots->push($gallery);
        }

        self::applyDepths($roots);

        return $roots->values();
    }

    public static function flattenForest(Collection $galleries): Collection
    {
        $flat = collect();

        foreach ($galleries as $gallery) {
            $flat->push($gallery);

            if ($gallery->relationLoaded('childGalleries')) {
                $flat = $flat->concat(self::flattenForest($gallery->childGalleries));
            }
        }

        return $flat->values();
    }

    public static function pathMap(Collection $galleries, string $separator = ' / '): array
    {
        $byKey = [];
        foreach ($galleries as $gallery) {
            $byKey[self::galleryKey($gallery)] = $gallery;
        }

        $memo = [];
        $visiting = [];

        $buildPath = function (Gallery $gallery) use (&$buildPath, $byKey, $separator, &$memo, &$visiting): string {
            $key = self::galleryKey($gallery);

            if (isset($memo[$key])) {
                return $memo[$key];
            }

            if (isset($visiting[$key])) {
                return $gallery->title;
            }

            $visiting[$key] = true;
            $path = $gallery->title;
            $parentKey = self::binaryKey($gallery->getAttribute('parent_gallery_uuid_v7'));

            if ($parentKey && $parentKey !== $key && isset($byKey[$parentKey])) {
                $parentPath = $buildPath($byKey[$parentKey]);
                $path = $parentPath !== '' ? $parentPath.$separator.$gallery->title : $gallery->title;
            }

            unset($visiting[$key]);
            $memo[$key] = $path;

            return $path;
        };

        foreach ($galleries as $gallery) {
            $buildPath($gallery);
        }

        return $memo;
    }

    private static function applyDepths(Collection $galleries, int $depth = 0): void
    {
        foreach ($galleries as $gallery) {
            $gallery->setAttribute('hierarchy_depth', $depth);
            $gallery->setAttribute('hierarchy_label', str_repeat('— ', $depth).$gallery->title);

            if (! $gallery->relationLoaded('childGalleries')) {
                continue;
            }

            self::applyDepths($gallery->childGalleries, $depth + 1);
        }
    }

    private static function galleryKey(Gallery $gallery): string
    {
        return self::binaryKey($gallery->getAttribute('uuid_v7'))
            ?? spl_object_hash($gallery);
    }

    private static function binaryKey(mixed $binary): ?string
    {
        return is_string($binary) && strlen($binary) === 16
            ? bin2hex($binary)
            : null;
    }
}
