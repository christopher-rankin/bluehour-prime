<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\GalleryPermission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class GalleryController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $galleries = Gallery::with('owner')
            ->latest()
            ->get()
            ->filter(fn (Gallery $gallery) => $gallery->isViewableBy($user));

        return view('galleries.index', ['galleries' => $galleries]);
    }

    public function create()
    {
        $users = User::orderBy('display_name')->get();

        return view('galleries.form', [
            'gallery' => null,
            'users' => $users,
            'selectedUserIds' => [],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'visibility' => ['required', 'in:public,restricted'],
            'permitted_user_ids' => ['array'],
            'permitted_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $slug = $this->uniqueSlug($data['slug'] ?: $data['title']);

        $gallery = Gallery::create([
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'visibility' => $data['visibility'],
            'owner_user_id' => $user->id,
        ]);

        $this->syncPermissions($gallery, $data['permitted_user_ids'] ?? []);

        return redirect()->route('galleries.show', $gallery)->with('status', 'Gallery created.');
    }

    public function edit(Gallery $gallery)
    {
        $user = Auth::user();
        if (! $gallery->isManageableBy($user)) {
            abort(403);
        }

        $users = User::orderBy('display_name')->get();
        $selectedUserIds = $gallery->permissions()->pluck('user_id')->all();

        return view('galleries.form', [
            'gallery' => $gallery,
            'users' => $users,
            'selectedUserIds' => $selectedUserIds,
        ]);
    }

    public function update(Request $request, Gallery $gallery)
    {
        $user = $request->user();
        if (! $gallery->isManageableBy($user)) {
            abort(403);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'visibility' => ['required', 'in:public,restricted'],
            'permitted_user_ids' => ['array'],
            'permitted_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $gallery->update([
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['slug'] ?: $data['title'], $gallery->id),
            'description' => $data['description'] ?? null,
            'visibility' => $data['visibility'],
        ]);

        $this->syncPermissions($gallery, $data['permitted_user_ids'] ?? []);

        return redirect()->route('galleries.show', $gallery)->with('status', 'Gallery updated.');
    }

    public function show(Gallery $gallery)
    {
        $user = Auth::user();
        if (! $gallery->isViewableBy($user)) {
            if (! $user) {
                return redirect()->guest(route('login'));
            }
            abort(403);
        }

        $galleryImages = GalleryImage::with(['image.variants'])
            ->where('gallery_id', $gallery->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $metadataMap = [];
        foreach ($galleryImages as $item) {
            $metadataMap[$item->image_id] = $this->metadataItemsForGallery($item->image, $gallery);
        }

        return view('galleries.show', [
            'gallery' => $gallery->load('metadataConfigs', 'owner'),
            'galleryImages' => $galleryImages,
            'metadataMap' => $metadataMap,
            'canManage' => $gallery->isManageableBy($user),
        ]);
    }

    private function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: Str::lower(Str::random(8));
        $slug = $base;
        $n = 2;

        while (true) {
            $query = Gallery::where('slug', $slug);
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }
            if (! $query->exists()) {
                return $slug;
            }
            $slug = $base.'-'.$n;
            $n++;
        }
    }

    private function syncPermissions(Gallery $gallery, array $userIds): void
    {
        $userIds = collect($userIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id !== (int) $gallery->owner_user_id)
            ->unique()
            ->values();

        GalleryPermission::where('gallery_id', $gallery->id)->delete();

        if ($gallery->visibility !== 'restricted') {
            return;
        }

        foreach ($userIds as $userId) {
            GalleryPermission::create([
                'gallery_id' => $gallery->id,
                'user_id' => $userId,
                'permission' => 'view',
            ]);
        }
    }

    private function metadataItemsForGallery($image, Gallery $gallery): array
    {
        $payload = is_array($image->metadata_json) ? $image->metadata_json : [];
        $configs = $gallery->metadataConfigs->where('is_enabled', true)->sortBy('sort_order');

        $items = [];
        foreach ($configs as $config) {
            $value = $payload[$config->field_key] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $items[] = [
                'label' => $config->display_label,
                'value' => is_scalar($value) ? (string) $value : json_encode($value),
            ];
        }

        return $items;
    }
}
