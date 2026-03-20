<?php

namespace App\Services;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ArchiveStatsService
{
    public function forUser(?User $user): array
    {
        return [
            'last_login_text' => $this->lastLoginText($user),
            'accessible_gallery_count' => $this->accessibleGalleryCount($user),
            'accessible_image_count' => $this->accessibleImageCount($user),
        ];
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
                ->orWhere('owner_user_uuid_v7', $user->uuid_v7)
                ->orWhereExists(function ($permissionQuery) use ($user): void {
                    $permissionQuery->selectRaw('1')
                        ->from('gallery_permissions')
                        ->whereColumn('gallery_permissions.gallery_uuid_v7', 'galleries.uuid_v7')
                        ->where('gallery_permissions.user_uuid_v7', $user->uuid_v7);
                });
        });
    }

    private function accessibleGalleryCount(?User $user): int
    {
        return (int) $this->viewableGalleriesQuery($user)->count();
    }

    private function accessibleImageCount(?User $user): int
    {
        $accessibleGalleryUuids = $this->viewableGalleriesQuery($user)->select('galleries.uuid_v7');

        return (int) GalleryImage::query()
            ->whereIn('gallery_uuid_v7', $accessibleGalleryUuids)
            ->whereHas('image', function (Builder $imageQuery): void {
                $imageQuery->whereNull('images.deleted_at');
            })
            ->distinct('image_uuid_v7')
            ->count('image_uuid_v7');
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
