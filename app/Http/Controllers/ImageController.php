<?php

namespace App\Http\Controllers;

use App\Models\AnonVote;
use App\Models\Comment;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\ImageFavorite;
use App\Models\StarRating;
use App\Models\Tag;
use App\Services\ImageEngagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ImageController extends Controller
{
    public function __construct(
        private readonly ImageEngagementService $imageEngagementService,
    )
    {
    }

    public function variant(Request $request, Gallery $gallery, Image $image, string $variant)
    {
        $this->guardGalleryAccess($request, $gallery);
        $this->ensureImageInGallery($gallery, $image);

        if (! in_array($variant, ['thumb', 'display'], true)) {
            abort(404);
        }

        $row = $image->variant($variant);
        if (! $row) {
            abort(404);
        }

        if (empty($row->binary_blob)) {
            abort(404);
        }

        return response($row->binary_blob, 200, [
            'Content-Type' => $row->mime_type ?: 'image/jpeg',
            'Content-Length' => (string) strlen($row->binary_blob),
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function download(Request $request, Gallery $gallery, Image $image)
    {
        $this->guardGalleryAccess($request, $gallery);
        $this->ensureImageInGallery($gallery, $image);

        if (empty($image->original_blob)) {
            abort(404);
        }

        return response()->streamDownload(
            fn () => print($image->original_blob),
            $image->original_filename,
            [
                'Content-Type' => $image->mime_type ?: 'application/octet-stream',
                'Content-Length' => (string) strlen($image->original_blob),
            ]
        );
    }

    public function show(Request $request, Gallery $gallery, Image $image)
    {
        $this->guardGalleryAccess($request, $gallery);
        $this->ensureImageInGallery($gallery, $image);
        $this->imageEngagementService->incrementViewCount($image);

        $comments = Comment::with('user')
            ->where('image_uuid_v7', $image->uuid_v7)
            ->where('is_deleted', false)
            ->latest()
            ->get();

        $summary = StarRating::where('image_uuid_v7', $image->uuid_v7)
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as count_rating')
            ->first();

        $userRating = null;
        if ($request->user()) {
            $userRating = StarRating::where('image_uuid_v7', $image->uuid_v7)
                ->where('user_uuid_v7', $request->user()->uuid_v7)
                ->value('rating');
        }

        $upCount = AnonVote::where('image_uuid_v7', $image->uuid_v7)->where('vote', 'up')->count();
        $downCount = AnonVote::where('image_uuid_v7', $image->uuid_v7)->where('vote', 'down')->count();

        return view('images.show', [
            'gallery' => $gallery->load('metadataConfigs'),
            'image' => $image->load(['variants', 'tags']),
            'comments' => $comments,
            'avgRating' => $summary && $summary->count_rating ? round((float) $summary->avg_rating, 2) : null,
            'starCount' => (int) ($summary->count_rating ?? 0),
            'upCount' => $upCount,
            'downCount' => $downCount,
            'userRating' => $userRating,
            'metadataItems' => $this->metadataItemsForGallery($image, $gallery),
            'isFavorited' => $image->isFavoritedBy($request->user()),
            'userTags' => $request->user()
                ? Tag::query()
                    ->where('user_uuid_v7', $request->user()->uuid_v7)
                    ->orderBy('name')
                    ->get()
                : collect(),
        ]);
    }

    public function addTag(Request $request, Gallery $gallery, Image $image)
    {
        $this->guardGalleryAccess($request, $gallery);
        $this->ensureImageInGallery($gallery, $image);

        $user = $request->user();
        if (! $image->isManageableBy($user)) {
            abort(403);
        }

        $data = $request->validate([
            'tag_name' => ['required', 'string', 'max:80'],
        ]);

        $name = $this->normalizedTagName($data['tag_name']);
        if ($name === '') {
            return redirect()->route('images.show', [$gallery, $image])->with('status', 'Tag name cannot be empty.');
        }

        $tag = Tag::query()->firstOrCreate(
            [
                'user_uuid_v7' => $user->uuid_v7,
                'normalized_name' => Str::lower($name),
            ],
            [
                'name' => $name,
            ]
        );

        $image->tags()->syncWithoutDetaching([$tag->uuid_v7]);

        return redirect()->route('images.show', [$gallery, $image])->with('status', 'Tag added.');
    }

    public function removeTag(Request $request, Gallery $gallery, Image $image, Tag $tag)
    {
        $this->guardGalleryAccess($request, $gallery);
        $this->ensureImageInGallery($gallery, $image);

        $user = $request->user();
        if (! $image->isManageableBy($user)) {
            abort(403);
        }

        if ($tag->user_uuid_v7 !== $user->uuid_v7) {
            abort(403);
        }

        $image->tags()->detach($tag->uuid_v7);

        return redirect()->route('images.show', [$gallery, $image])->with('status', 'Tag removed.');
    }

    public function favorite(Request $request, Gallery $gallery, Image $image)
    {
        $this->guardGalleryAccess($request, $gallery);
        $this->ensureImageInGallery($gallery, $image);

        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        ImageFavorite::firstOrCreate([
            'user_uuid_v7' => $user->uuid_v7,
            'image_uuid_v7' => $image->uuid_v7,
        ]);

        return redirect()->route('images.show', [$gallery, $image])->with('status', 'Image marked as a favorite.');
    }

    public function unfavorite(Request $request, Gallery $gallery, Image $image)
    {
        $this->guardGalleryAccess($request, $gallery);
        $this->ensureImageInGallery($gallery, $image);

        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        ImageFavorite::query()
            ->where('user_uuid_v7', $user->uuid_v7)
            ->where('image_uuid_v7', $image->uuid_v7)
            ->delete();

        return redirect()->route('images.show', [$gallery, $image])->with('status', 'Image removed from favorites.');
    }

    public function comment(Request $request, Gallery $gallery, Image $image)
    {
        $this->guardGalleryAccess($request, $gallery);
        $this->ensureImageInGallery($gallery, $image);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        Comment::create([
            'image_id' => $image->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'is_deleted' => false,
        ]);

        return redirect()->route('images.show', [$gallery, $image])->with('status', 'Comment added.');
    }

    public function star(Request $request, Gallery $gallery, Image $image)
    {
        $this->guardGalleryAccess($request, $gallery);
        $this->ensureImageInGallery($gallery, $image);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        StarRating::updateOrCreate(
            ['image_uuid_v7' => $image->uuid_v7, 'user_uuid_v7' => $request->user()->uuid_v7],
            ['rating' => $data['rating']]
        );

        return redirect()->route('images.show', [$gallery, $image])->with('status', 'Star rating saved.');
    }

    public function vote(Request $request, Gallery $gallery, Image $image)
    {
        $this->guardGalleryAccess($request, $gallery);
        $this->ensureImageInGallery($gallery, $image);

        if ($request->user()) {
            return redirect()->route('images.show', [$gallery, $image])->with('status', 'Use the 1-5 star rating when logged in.');
        }

        $data = $request->validate([
            'vote' => ['required', 'in:up,down'],
        ]);

        $anonId = $request->cookie('anon_voter_id') ?: (string) Str::uuid();
        $fingerprintHash = hash('sha256', $anonId);
        $ipHash = $request->ip() ? hash('sha256', $request->ip()) : null;

        AnonVote::updateOrCreate(
            ['image_uuid_v7' => $image->uuid_v7, 'fingerprint_hash' => $fingerprintHash],
            ['vote' => $data['vote'], 'ip_hash' => $ipHash]
        );

        $response = redirect()->route('images.show', [$gallery, $image])->with('status', 'Vote saved.');

        if (! $request->cookie('anon_voter_id')) {
            $response->cookie('anon_voter_id', $anonId, 60 * 24 * 365, null, null, false, true, false, 'Lax');
        }

        return $response;
    }

    private function guardGalleryAccess(Request $request, Gallery $gallery): void
    {
        if ($gallery->isViewableBy($request->user())) {
            return;
        }

        if (! $request->user()) {
            abort(403);
        }

        abort(403);
    }

    private function ensureImageInGallery(Gallery $gallery, Image $image): void
    {
        $exists = GalleryImage::where('gallery_uuid_v7', $gallery->uuid_v7)
            ->where('image_uuid_v7', $image->uuid_v7)
            ->exists();

        if (! $exists) {
            abort(404);
        }
    }

    private function metadataItemsForGallery(Image $image, Gallery $gallery): array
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

    private function normalizedTagName(mixed $value): string
    {
        $tag = trim((string) $value);
        $tag = preg_replace('/\s+/u', ' ', $tag) ?? $tag;

        return Str::limit($tag, 80, '');
    }
}
