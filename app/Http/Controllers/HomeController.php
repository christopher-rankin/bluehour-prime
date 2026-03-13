<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\QuickUploadDraft;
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
                'preview_image_mime_type',
                'preview_image_size_bytes',
                'updated_at',
            ])
            ->with(['owner:id,display_name'])
            ->orderByDesc('updated_at')
            ->limit(12)
            ->get();

        $recentUploads = $this->recentUploadLinks($user);
        $quickUploadDrafts = $this->quickUploadDrafts($user);
        $galleryCount = $this->accessibleGalleryCount($user);
        $imageCount = $this->accessibleImageCount($user);
        $lastLoginText = $this->lastLoginText($user);

        return view('home', [
            'galleryUpdates' => $galleryUpdates,
            'recentUploads' => $recentUploads,
            'quickUploadDrafts' => $quickUploadDrafts,
            'isPersonalUploads' => (bool) $user,
            'dashboardLayout' => $user?->homepage_widget_layout,
            'archiveStats' => [
                'last_login_text' => $lastLoginText,
                'accessible_gallery_count' => $galleryCount,
                'accessible_image_count' => $imageCount,
            ],
        ]);
    }

    public function updateLayout(Request $request)
    {
        $validated = $request->validate([
            'layout' => ['required', 'array', 'min:1', 'max:24'],
            'layout.*.id' => ['required', 'string', 'max:120'],
            'layout.*.type' => ['required', 'string', 'in:archive_stats,gallery_updates,quick_upload,recent_uploads'],
            'layout.*.x' => ['required', 'integer', 'min:0', 'max:11'],
            'layout.*.y' => ['required', 'integer', 'min:0', 'max:200'],
            'layout.*.w' => ['required', 'integer', 'min:1', 'max:12'],
            'layout.*.h' => ['required', 'integer', 'min:1', 'max:24'],
        ]);

        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $user->homepage_widget_layout = array_values($validated['layout']);
        $user->save();

        return response()->json([
            'saved' => true,
            'updated_at' => $user->updated_at?->toIso8601String(),
        ]);
    }

    public function stats(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        return response()->json([
            'last_login_text' => $this->lastLoginText($user),
            'accessible_gallery_count_text' => number_format($this->accessibleGalleryCount($user)),
            'accessible_image_count_text' => number_format($this->accessibleImageCount($user)),
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function widget(Request $request, string $type)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        if ($type === 'gallery_updates') {
            return response()->json([
                'type' => $type,
                'html' => view('home.widgets.archive-updates', [
                    'galleryUpdates' => $this->viewableGalleriesQuery($user)
                        ->select([
                            'id',
                            'title',
                            'slug',
                            'visibility',
                            'owner_user_id',
                            'preview_image_mime_type',
                            'preview_image_size_bytes',
                            'updated_at',
                        ])
                        ->with(['owner:id,display_name'])
                        ->orderByDesc('updated_at')
                        ->limit(12)
                        ->get(),
                ])->render(),
            ]);
        }

        if ($type === 'recent_uploads') {
            return response()->json([
                'type' => $type,
                'html' => view('home.widgets.recent-uploads', [
                    'recentUploads' => $this->recentUploadLinks($user),
                    'isPersonalUploads' => true,
                ])->render(),
            ]);
        }

        abort(404);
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
                'gallery:id,title,slug,visibility,owner_user_id,preview_image_mime_type,preview_image_size_bytes',
                'image:id,owner_user_id,original_filename,created_at',
                'image.variants:id,image_id,variant_type,stored_filename',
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
            ->map(function (GalleryImage $galleryImage): array {
                $gallery = $galleryImage->gallery;
                $image = $galleryImage->image;

                return [
                    'gallery' => $gallery,
                    'image' => $image,
                    'thumb_url' => $this->resolveRecentUploadThumbUrl($gallery, $image),
                ];
            })
            ->values();
    }

    private function resolveRecentUploadThumbUrl(Gallery $gallery, Image $image): string
    {
        $thumbVariant = $image->variants->firstWhere('variant_type', 'thumb');
        if ($thumbVariant) {
            return route('images.variant', [$gallery, $image, 'thumb']);
        }

        if ($gallery->hasPreviewImage()) {
            return route('galleries.preview', $gallery);
        }

        return asset('images/bluehour_atlas_icon/bluehour_atlas_icon_transparent_128.png');
    }

    private function quickUploadDrafts(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        return QuickUploadDraft::query()
            ->with([
                'variants:id,quick_upload_draft_id,variant_type',
            ])
            ->where('owner_user_id', $user->id)
            ->latest('created_at')
            ->limit(12)
            ->get()
            ->map(function (QuickUploadDraft $draft): array {
                return [
                    'id' => $draft->id,
                    'filename' => $draft->original_filename,
                    'thumb_url' => route('upload.quick.draft.thumb', $draft),
                    'remove_url' => route('upload.quick.draft.discard', $draft),
                ];
            })
            ->values();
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
