<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $galleryUpdates = $this->viewableGalleriesQuery($user)
            ->select([
                'id',
                'title',
                'slug',
                'visibility',
                'owner_user_id',
                'updated_at',
            ])
            ->with(['owner:id,display_name'])
            ->orderByDesc('updated_at')
            ->limit(12)
            ->get();

        $recentUploads = $this->recentUploadLinks($user);

        return view('home', [
            'galleryUpdates' => $galleryUpdates,
            'recentUploads' => $recentUploads,
            'isPersonalUploads' => (bool) $user,
        ]);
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

    private function recentUploadLinks(?User $user): Collection
    {
        $query = GalleryImage::query()
            ->with([
                'gallery:id,title,slug,visibility,owner_user_id',
                'image:id,owner_user_id,original_filename,created_at',
            ])
            ->orderByDesc('created_at')
            ->limit(80);

        if ($user) {
            $query->whereHas('image', function (Builder $imageQuery) use ($user): void {
                $imageQuery->where('owner_user_id', $user->id);
            });
        } else {
            $query->whereHas('gallery', function (Builder $galleryQuery): void {
                $galleryQuery->where('visibility', 'public');
            });
        }

        return $query->get()
            ->filter(function (GalleryImage $galleryImage) use ($user): bool {
                $gallery = $galleryImage->gallery;
                if (! $gallery || ! $galleryImage->image) {
                    return false;
                }

                return $gallery->isViewableBy($user);
            })
            ->unique('image_id')
            ->take(12)
            ->values();
    }
}
