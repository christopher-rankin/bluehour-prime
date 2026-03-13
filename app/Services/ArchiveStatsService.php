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
                ->orWhere('owner_user_id', $user->id)
                ->orWhereExists(function ($permissionQuery) use ($user): void {
                    $permissionQuery->selectRaw('1')
                        ->from('gallery_permissions')
                        ->whereColumn('gallery_permissions.gallery_id', 'galleries.id')
                        ->where('gallery_permissions.user_id', $user->id);
                });
        });
    }

    private function accessibleGalleryCount(?User $user): int
    {
        return (int) $this->viewableGalleriesQuery($user)->count();
    }

    private function accessibleImageCount(?User $user): int
    {
        $accessibleGalleryIds = $this->viewableGalleriesQuery($user)->select('galleries.id');

        return (int) GalleryImage::query()
            ->whereIn('gallery_id', $accessibleGalleryIds)
            ->whereHas('image')
            ->distinct('image_id')
            ->count('image_id');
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
