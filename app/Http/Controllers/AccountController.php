<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\ThemeBackgroundAsset;
use App\Models\ThemeImage;
use App\Models\User;
use App\Services\AvatarService;
use App\Services\ThemeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function __construct(
        private readonly AvatarService $avatarService,
        private readonly ThemeService $themeService,
    )
    {
    }

    public function edit(Request $request)
    {
        $user = $request->user();
        $gravatarEmail = old('gravatar_email', $user->gravatar_email ?: $user->email);
        $gravatarCandidates = $this->avatarService->gravatarCandidates($gravatarEmail);
        $nameParts = $this->splitDisplayName((string) $user->display_name);
        $backgroundPreference = $this->backgroundPreferenceState($user);
        $selectedBackgroundGalleryId = $this->selectedBackgroundGalleryId(
            $user,
            isset($backgroundPreference['selected_image_id']) ? (int) $backgroundPreference['selected_image_id'] : null,
            old('background_gallery_id') !== null ? (int) old('background_gallery_id') : null
        );

        return view('account.edit', [
            'user' => $user,
            'gravatarEmail' => $gravatarEmail,
            'gravatarCandidates' => $gravatarCandidates,
            'themeOptions' => $this->themeOptions(),
            'backgroundTextureOptions' => $this->backgroundTextureOptions(),
            'backgroundGalleryOptions' => $this->backgroundGalleryOptions($user, $selectedBackgroundGalleryId),
            'backgroundImageOptions' => $this->backgroundImageOptions(
                $user,
                $selectedBackgroundGalleryId,
                $backgroundPreference['selected_image_id']
            ),
            'themeBackgroundTexture' => $this->themeBackgroundTexture($user->preferredTheme()),
            'selectedBackgroundSource' => old('background_source', $backgroundPreference['source']),
            'selectedBackgroundTexture' => old('background_texture_slug', $backgroundPreference['texture_slug']),
            'selectedBackgroundImageId' => (int) old('background_image_id', $backgroundPreference['selected_image_id'] ?? 0),
            'selectedBackgroundGalleryId' => (int) ($selectedBackgroundGalleryId ?? 0),
            'currentBackgroundImageUrl' => $backgroundPreference['image_url'],
            'titleOptions' => $this->titleOptions(),
            'selectedTitle' => old('title', (string) ($user->title ?? '')),
            'firstName' => old('first_name', (string) ($user->first_name ?: $nameParts['first_name'])),
            'lastName' => old('last_name', (string) ($user->last_name ?: $nameParts['last_name'])),
            'currentEmail' => (string) $user->email,
            'selectedInactivityTimeoutMinutes' => (int) old('inactivity_timeout_minutes', $user->inactivityTimeoutMinutes()),
            'selectedThemePreference' => old('theme_preference', $user->preferredThemeIdentifier()),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $normalizedTitle = trim((string) $request->input('title'));
        $normalizedEmailInput = strtolower(trim((string) $request->input('email')));

        $request->merge([
            'title' => $normalizedTitle !== '' ? $normalizedTitle : null,
            'email' => $normalizedEmailInput,
        ]);

        if (! $request->has('inactivity_timeout_minutes')) {
            $request->merge([
                'inactivity_timeout_minutes' => $user->inactivityTimeoutMinutes(),
            ]);
        }

        $data = $request->validate([
            'title' => ['nullable', Rule::in($this->titleOptions())],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'inactivity_timeout_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'theme_preference' => ['required', Rule::in($this->themePreferenceIdentifiers())],
            'avatar_source' => ['required', Rule::in(['none', 'upload', 'gravatar'])],
            'avatar_upload' => ['nullable', 'file', 'image', 'max:8192'],
            'gravatar_email' => ['nullable', 'email', 'max:255'],
            'gravatar_url' => ['nullable', 'url', 'max:2048'],
            'background_source' => ['required', Rule::in(['none', 'image', 'texture'])],
            'background_gallery_id' => ['nullable', 'integer'],
            'background_gallery_uuid_v7' => ['nullable', 'uuid'],
            'background_image_id' => ['nullable', 'integer'],
            'background_image_uuid_v7' => ['nullable', 'uuid'],
            'background_texture_slug' => ['nullable', Rule::in(array_keys($this->backgroundTextureOptions()))],
        ]);

        $normalizedEmail = (string) $data['email'];
        $emailChanged = strcasecmp((string) $user->email, $normalizedEmail) !== 0;
        $firstName = trim((string) $data['first_name']);
        $lastName = trim((string) $data['last_name']);
        $displayName = trim($firstName.' '.$lastName);
        if ($displayName === '') {
            $displayName = (string) $user->display_name;
        }

        $resolvedThemeKey = $this->themeService->keyForIdentifier($data['theme_preference']);
        $resolvedThemeUuid = $this->themeService->uuidForKey($resolvedThemeKey);

        $update = [
            'title' => $data['title'] ?: null,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'display_name' => $displayName,
            'email' => $normalizedEmail,
            'inactivity_timeout_minutes' => (int) $data['inactivity_timeout_minutes'],
            'theme_preference' => $resolvedThemeKey,
            'theme_preference_uuid_v7' => $resolvedThemeUuid,
        ];

        $avatarSource = $data['avatar_source'];
        if ($avatarSource === 'upload') {
            if (! $request->hasFile('avatar_upload') && ($user->avatar_source !== 'upload' || empty($user->avatar_path))) {
                return back()
                    ->withErrors(['avatar_upload' => 'Please upload an avatar image.'])
                    ->withInput();
            }

            if ($request->hasFile('avatar_upload')) {
                $this->deleteUploadedAvatar($user);
                $storedPath = $request->file('avatar_upload')->store('avatars', 'local');
                $update['avatar_path'] = $storedPath;
            } else {
                $update['avatar_path'] = $user->avatar_path;
            }

            $update['avatar_source'] = 'upload';
            $update['gravatar_email'] = null;
            $update['gravatar_url'] = null;
        } elseif ($avatarSource === 'gravatar') {
            $this->deleteUploadedAvatar($user);

            $gravatarEmail = $this->avatarService->normalizeEmail($data['gravatar_email'] ?? $user->email);
            if ($gravatarEmail === '') {
                return back()
                    ->withErrors(['gravatar_email' => 'A Gravatar email is required.'])
                    ->withInput();
            }

            $candidates = $this->avatarService->gravatarCandidates($gravatarEmail);
            if (count($candidates) === 0) {
                $candidates[] = [
                    'label' => 'Primary Gravatar',
                    'url' => $this->avatarService->gravatarDefaultUrl($gravatarEmail),
                ];
            }

            $candidateUrls = collect($candidates)->pluck('url')->all();
            $selectedUrl = (string) ($data['gravatar_url'] ?? '');
            if (! in_array($selectedUrl, $candidateUrls, true)) {
                $selectedUrl = $candidateUrls[0];
            }

            $update['avatar_source'] = 'gravatar';
            $update['avatar_path'] = null;
            $update['gravatar_email'] = $gravatarEmail;
            $update['gravatar_url'] = $selectedUrl;
        } else {
            $this->deleteUploadedAvatar($user);
            $update['avatar_source'] = 'none';
            $update['avatar_path'] = null;
            $update['gravatar_email'] = null;
            $update['gravatar_url'] = null;
        }

        $backgroundSource = $data['background_source'];
        if ($backgroundSource === 'image') {
            $selectedImageId = $this->normalizedAccessibleBackgroundImageId(
                $user,
                $data['background_image_id'] ?? null,
                $data['background_image_uuid_v7'] ?? null
            );

            if (! $selectedImageId && ! $user->hasUploadedBackgroundImage()) {
                return back()
                    ->withErrors(['background_image_id' => 'Please choose one of your accessible images.'])
                    ->withInput();
            }

            if ($selectedImageId) {
                $this->deleteUploadedBackgroundImage($user);
                $update['background_image_path'] = null;
            } else {
                $update['background_image_path'] = $user->background_image_path;
            }

            $update['background_image_id'] = $selectedImageId;
            $update['background_texture_slug'] = null;
        } elseif ($backgroundSource === 'texture') {
            $selectedTexture = (string) ($data['background_texture_slug'] ?? '');
            if ($selectedTexture === '') {
                return back()
                    ->withErrors(['background_texture_slug' => 'Please choose a background texture.'])
                    ->withInput();
            }

            $this->deleteUploadedBackgroundImage($user);
            $update['background_image_id'] = null;
            $update['background_image_path'] = null;
            $update['background_texture_slug'] = $selectedTexture;
        } else {
            $this->deleteUploadedBackgroundImage($user);
            $update['background_image_id'] = null;
            $update['background_image_path'] = null;
            $update['background_texture_slug'] = null;
        }

        $user->update($update);
        $request->session()->put('auth.inactivity_timeout_minutes', $user->fresh()->inactivityTimeoutMinutes());
        $request->session()->put('auth.last_activity_at', now()->timestamp);

        if ($emailChanged) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Email address updated. Please sign in with your new email.');
        }

        return redirect()->route('account.edit')->with('status', 'Account settings updated.');
    }

    public function updateTheme(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'theme_preference' => ['required', Rule::in($this->themePreferenceIdentifiers())],
        ]);

        $user = $request->user();
        $resolvedThemeKey = $this->themeService->keyForIdentifier($data['theme_preference']);
        $resolvedThemeUuid = $this->themeService->uuidForKey($resolvedThemeKey);
        $resolvedThemeLabel = $this->themeLabel($resolvedThemeKey);
        $user->update([
            'theme_preference' => $resolvedThemeKey,
            'theme_preference_uuid_v7' => $resolvedThemeUuid,
        ]);

        $backgroundPayload = $this->resolvedBackgroundPayload($user->fresh(), $resolvedThemeKey);

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => true,
                'theme_preference' => $resolvedThemeUuid ?? $resolvedThemeKey,
                'theme_key' => $resolvedThemeKey,
                'theme_uuid_v7' => $resolvedThemeUuid,
                'theme_label' => $resolvedThemeLabel,
                'theme_custom_menu_stripe_enabled' => $this->themeService->customMenuStripeEnabledFor($resolvedThemeKey),
                'theme_custom_menu_stripe_preset' => $this->themeService->customMenuStripePresetFor($resolvedThemeKey),
                'theme_assets' => $this->themeAssetPayload($resolvedThemeKey),
                'theme_background_texture' => $backgroundPayload['theme_background_texture'],
                'background_source' => $backgroundPayload['background_source'],
                'background_image_url' => $backgroundPayload['background_image_url'],
                'background_texture' => $backgroundPayload['background_texture'],
            ]);
        }

        return back()->with('status', sprintf('Applied %s.', $resolvedThemeLabel));
    }

    public function updateBackgroundPreference(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'background_source' => ['required', Rule::in(['none', 'texture'])],
            'background_texture_slug' => ['nullable', Rule::in(array_keys($this->backgroundTextureOptions()))],
        ]);

        if ($data['background_source'] === 'texture' && empty($data['background_texture_slug'])) {
            return response()->json([
                'message' => 'Please choose a background texture.',
            ], 422);
        }

        $user->update([
            'background_image_id' => null,
            'background_image_path' => null,
            'background_texture_slug' => $data['background_source'] === 'texture'
                ? (string) $data['background_texture_slug']
                : null,
        ]);

        $backgroundPayload = $this->resolvedBackgroundPayload($user->fresh());

        return response()->json([
            'saved' => true,
            'background_source' => $backgroundPayload['background_source'],
            'background_texture' => $backgroundPayload['background_texture'],
            'background_image_url' => $backgroundPayload['background_image_url'],
            'theme_background_texture' => $backgroundPayload['theme_background_texture'],
            'background_texture_slug' => $user->preferredBackgroundTexture(),
        ]);
    }

    public function backgroundGalleryImages(Request $request): JsonResponse
    {
        $user = $request->user();
        $selectedGalleryId = $this->normalizedAccessibleBackgroundGalleryId(
            $user,
            $request->input('gallery_id'),
            $request->input('gallery_uuid_v7')
        );
        $selectedImageId = $this->normalizedAccessibleBackgroundImageId(
            $user,
            $request->input('selected_image_id'),
            $request->input('selected_image_uuid_v7')
        );
        $imageOptions = $this->backgroundImageOptions($user, $selectedGalleryId, $selectedImageId);

        return response()->json([
            'gallery_id' => $selectedGalleryId,
            'image_count' => count($imageOptions),
            'html' => view('account.partials.background-image-options', [
                'backgroundImageOptions' => $imageOptions,
                'selectedBackgroundGalleryId' => (int) ($selectedGalleryId ?? 0),
                'selectedBackgroundImageId' => (int) ($selectedImageId ?? 0),
            ])->render(),
        ]);
    }

    private function themeOptions(): array
    {
        return collect($this->themeService->preferenceOptions())
            ->sortBy(function (array $theme, string $identifier): string {
                return mb_strtolower($theme['label'] ?? Str::headline($theme['key'] ?? $identifier));
            })
            ->all();
    }

    private function themePreferenceIdentifiers(): array
    {
        return array_values(array_unique(array_merge(
            array_keys($this->themeOptions()),
            $this->themeService->keys()
        )));
    }

    private function themeLabel(?string $themeKey): string
    {
        $definition = $this->themeService->definitionFor($themeKey);

        return (string) ($definition['label'] ?? Str::headline($definition['key'] ?? (string) $themeKey));
    }

    private function backgroundTextureOptions(): array
    {
        return config('backgrounds.textures', []);
    }

    private function themeBackgroundTexture(string $themeKey): ?string
    {
        $texture = $this->themeService->backgroundTextureFor($themeKey);

        return is_string($texture) && array_key_exists($texture, $this->backgroundTextureOptions())
            ? $texture
            : null;
    }

    private function backgroundPreferenceState(User $user): array
    {
        $selectedImageId = $this->normalizedAccessibleBackgroundImageId($user, $user->background_image_id);
        $imageUrl = $selectedImageId || $user->hasUploadedBackgroundImage()
            ? route('account.background-image', ['v' => $user->updated_at?->timestamp ?? 0])
            : null;

        if ($selectedImageId || $user->hasUploadedBackgroundImage()) {
            return [
                'source' => 'image',
                'selected_image_id' => $selectedImageId,
                'texture_slug' => null,
                'image_url' => $imageUrl,
            ];
        }

        $texture = $user->preferredBackgroundTexture();
        if ($texture) {
            return [
                'source' => 'texture',
                'selected_image_id' => null,
                'texture_slug' => $texture,
                'image_url' => null,
            ];
        }

        return [
            'source' => 'none',
            'selected_image_id' => null,
            'texture_slug' => null,
            'image_url' => null,
        ];
    }

    private function resolvedBackgroundPayload(User $user, ?string $themeKey = null): array
    {
        $theme = $themeKey ?: $user->preferredTheme();
        $preference = $this->backgroundPreferenceState($user);
        $themeBackgroundTexture = $this->themeBackgroundTexture($theme);
        $activeTexture = $preference['source'] === 'texture'
            ? $preference['texture_slug']
            : ($preference['source'] === 'none' ? $themeBackgroundTexture : null);

        return [
            'background_source' => $preference['source'],
            'background_image_url' => $preference['source'] === 'image' ? $preference['image_url'] : null,
            'background_texture' => $activeTexture,
            'theme_background_texture' => $themeBackgroundTexture,
        ];
    }

    private function backgroundGalleryOptions(User $user, ?int $selectedGalleryId = null): array
    {
        $galleries = GalleryImage::query()
            ->with('gallery:id,title,slug,visibility,owner_user_id,owner_user_uuid_v7,uuid_v7')
            ->orderByDesc('created_at')
            ->get()
            ->filter(function (GalleryImage $galleryImage) use ($user): bool {
                return (bool) $galleryImage->gallery
                    && $galleryImage->gallery->isViewableBy($user);
            })
            ->map(fn (GalleryImage $galleryImage): ?Gallery => $galleryImage->gallery)
            ->filter()
            ->unique('id')
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        if ($selectedGalleryId && ! $galleries->contains(fn (Gallery $gallery): bool => (int) $gallery->id === $selectedGalleryId)) {
            $selectedGallery = Gallery::query()
                ->select(['id', 'title', 'slug', 'visibility', 'owner_user_id', 'owner_user_uuid_v7', 'uuid_v7'])
                ->where('id', $selectedGalleryId)
                ->whereHas('galleryImages')
                ->first();

            if ($selectedGallery && $selectedGallery->isViewableBy($user)) {
                $galleries->prepend($selectedGallery);
            }
        }

        return $galleries
            ->map(fn (Gallery $gallery): array => [
                'id' => $gallery->id,
                'uuid_v7' => $gallery->uuid_v7_text,
                'title' => $gallery->title,
            ])
            ->values()
            ->all();
    }

    private function backgroundImageOptions(User $user, ?int $selectedGalleryId = null, ?int $selectedImageId = null): array
    {
        if (! $selectedGalleryId) {
            return [];
        }

        $selectedGalleryUuid = Gallery::query()->where('id', $selectedGalleryId)->value('uuid_v7');
        if (! $selectedGalleryUuid) {
            return [];
        }

        $links = GalleryImage::query()
            ->with([
                'gallery:id,title,slug,visibility,owner_user_id,owner_user_uuid_v7,uuid_v7',
                'image:id,owner_user_id,owner_user_uuid_v7,original_filename,created_at,uuid_v7',
                'image.variants:id,image_uuid_v7,variant_type,stored_filename',
            ])
            ->where('gallery_uuid_v7', $selectedGalleryUuid)
            ->orderByDesc('created_at')
            ->limit(120)
            ->get()
            ->filter(function (GalleryImage $galleryImage) use ($user): bool {
                $gallery = $galleryImage->gallery;

                return (bool) $gallery
                    && (bool) $galleryImage->image
                    && $gallery->isViewableBy($user);
            })
            ->unique('image_uuid_v7')
            ->values();

        $selectedImageUuid = $selectedImageId ? Image::query()->where('id', $selectedImageId)->value('uuid_v7') : null;

        if ($selectedImageUuid && ! $links->contains(fn (GalleryImage $galleryImage): bool => $galleryImage->image_uuid_v7 === $selectedImageUuid)) {
            $selectedLink = GalleryImage::query()
                ->with([
                    'gallery:id,title,slug,visibility,owner_user_id,owner_user_uuid_v7,uuid_v7',
                    'image:id,owner_user_id,owner_user_uuid_v7,original_filename,created_at,uuid_v7',
                    'image.variants:id,image_uuid_v7,variant_type,stored_filename',
                ])
                ->where('image_uuid_v7', $selectedImageUuid)
                ->latest('created_at')
                ->get()
                ->first(function (GalleryImage $galleryImage) use ($user): bool {
                    return (bool) $galleryImage->gallery
                        && (bool) $galleryImage->image
                        && $galleryImage->gallery->isViewableBy($user);
                });

            if ($selectedLink) {
                $links->prepend($selectedLink);
            }
        }

        return $links
            ->take(48)
            ->map(function (GalleryImage $galleryImage): array {
                $gallery = $galleryImage->gallery;
                $image = $galleryImage->image;

                return [
                    'id' => $image->id,
                    'uuid_v7' => $image->uuid_v7_text,
                    'filename' => $image->original_filename,
                    'gallery_title' => $gallery->title,
                    'thumb_url' => route('images.variant', [$gallery, $image, 'thumb']),
                    'display_url' => route('images.variant', [$gallery, $image, 'display']),
                ];
            })
            ->values()
            ->all();
    }

    private function selectedBackgroundGalleryId(User $user, ?int $selectedImageId = null, ?int $requestedGalleryId = null): ?int
    {
        $normalizedRequestedGalleryId = $this->normalizedAccessibleBackgroundGalleryId($user, $requestedGalleryId);
        if ($normalizedRequestedGalleryId) {
            return $normalizedRequestedGalleryId;
        }

        if (! $selectedImageId) {
            return null;
        }

        $galleryImage = GalleryImage::query()
            ->with('gallery:id,title,slug,visibility,owner_user_id,owner_user_uuid_v7,uuid_v7')
            ->where('image_uuid_v7', Image::query()->where('id', $selectedImageId)->value('uuid_v7'))
            ->latest('created_at')
            ->get()
            ->first(function (GalleryImage $link) use ($user): bool {
                return (bool) $link->gallery && $link->gallery->isViewableBy($user);
            });

        return $galleryImage?->gallery ? (int) $galleryImage->gallery->id : null;
    }

    private function normalizedAccessibleBackgroundGalleryId(User $user, mixed $galleryId, mixed $galleryUuid = null): ?int
    {
        $resolvedGalleryId = $this->resolveModelPrimaryKey(Gallery::class, $galleryId, $galleryUuid);
        if (! $resolvedGalleryId) {
            return null;
        }

        $gallery = Gallery::query()
            ->select(['id', 'title', 'slug', 'visibility', 'owner_user_id', 'owner_user_uuid_v7', 'uuid_v7'])
            ->where('id', $resolvedGalleryId)
            ->whereHas('galleryImages')
            ->first();

        return $gallery && $gallery->isViewableBy($user)
            ? (int) $gallery->id
            : null;
    }

    private function normalizedAccessibleBackgroundImageId(User $user, mixed $imageId, mixed $imageUuid = null): ?int
    {
        $normalizedId = $this->resolveModelPrimaryKey(Image::class, $imageId, $imageUuid);
        if (! $normalizedId) {
            return null;
        }

        $galleryImage = GalleryImage::query()
            ->with('gallery:id,title,slug,visibility,owner_user_id,owner_user_uuid_v7,uuid_v7')
            ->where('image_uuid_v7', Image::query()->where('id', $normalizedId)->value('uuid_v7'))
            ->latest('created_at')
            ->get()
            ->first(function (GalleryImage $link) use ($user): bool {
                return (bool) $link->gallery && $link->gallery->isViewableBy($user);
            });

        return $galleryImage ? $normalizedId : null;
    }

    private function titleOptions(): array
    {
        $options = [
            'Mr.',
            'Mrs.',
            'Ms.',
            'Dr.',
            'Admiral',
            'Airman',
            'Airman Basic',
            'Airman First Class',
            'Brigadier General',
            'Captain',
            'Chief Master Sergeant',
            'Chief Master Sergeant of the Air Force',
            'Chief Master Sergeant of the Space Force',
            'Chief Petty Officer',
            'Chief Warrant Officer 2',
            'Chief Warrant Officer 3',
            'Chief Warrant Officer 4',
            'Chief Warrant Officer 5',
            'Colonel',
            'Command Chief Master Sergeant',
            'Command Sergeant Major',
            'Command Master Chief Petty Officer',
            'Commander',
            'Corporal',
            'Ensign',
            'First Lieutenant',
            'First Sergeant',
            'Fleet Admiral',
            'General',
            'General of the Air Force',
            'General of the Army',
            'General of the Space Force',
            'Gunnery Sergeant',
            'Lance Corporal',
            'Lieutenant',
            'Lieutenant (Junior Grade)',
            'Lieutenant Colonel',
            'Lieutenant Commander',
            'Lieutenant General',
            'Major',
            'Major General',
            'Master Chief Petty Officer of the Coast Guard',
            'Master Chief Petty Officer of the Navy',
            'Master Chief Petty Officer',
            'Master Gunnery Sergeant',
            'Master Sergeant',
            'Petty Officer First Class',
            'Petty Officer Second Class',
            'Petty Officer Third Class',
            'Private',
            'Private Second Class',
            'Private First Class',
            'Rear Admiral (Lower Half)',
            'Rear Admiral (Upper Half)',
            'Seaman',
            'Seaman Apprentice',
            'Seaman Recruit',
            'Second Lieutenant',
            'Senior Airman',
            'Senior Master Sergeant',
            'Senior Chief Petty Officer',
            'Sergeant',
            'Sergeant First Class',
            'Sergeant Major',
            'Sergeant Major of the Army',
            'Sergeant Major of the Marine Corps',
            'Specialist',
            'Staff Sergeant',
            'Technical Sergeant',
            'Vice Admiral',
            'Warrant Officer',
            'Warrant Officer 1',
        ];

        $unique = array_values(array_unique($options));
        usort($unique, static fn (string $a, string $b): int => strcasecmp($a, $b));

        return $unique;
    }

    private function splitDisplayName(string $displayName): array
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $displayName) ?? '');
        if ($normalized === '') {
            return ['first_name' => '', 'last_name' => ''];
        }

        $parts = explode(' ', $normalized, 2);

        return [
            'first_name' => $parts[0] ?? '',
            'last_name' => $parts[1] ?? '',
        ];
    }

    public function avatar(User $user)
    {
        if ($user->avatar_source !== 'upload' || empty($user->avatar_path)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($user->avatar_path)) {
            abort(404);
        }

        return response()->file($disk->path($user->avatar_path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function backgroundImage(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            abort(404);
        }

        $selectedImageId = $this->normalizedAccessibleBackgroundImageId($user, $user->background_image_id);
        if ($selectedImageId) {
            $image = Image::query()->where('id', $selectedImageId)->first();
            if (! $image) {
                abort(404);
            }

            return $this->backgroundImageResponseForImage($request, $image, 'private, max-age=31536000, immutable');
        }

        if (empty($user->background_image_path)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($user->background_image_path)) {
            abort(404);
        }

        return response()->file($disk->path($user->background_image_path), [
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }

    public function themeBackgroundImage(Request $request, ThemeBackgroundAsset $asset)
    {
        if (! $request->user()) {
            abort(404);
        }

        $imageUuid = $asset->image_uuid_v7;
        if (! $imageUuid) {
            abort(404);
        }

        $image = Image::query()->where('uuid_v7', $imageUuid)->first();
        if (! $image) {
            abort(404);
        }

        return $this->backgroundImageResponseForImage($request, $image, 'private, max-age=31536000, immutable');
    }

    public function themeImage(Request $request, ThemeImage $themeImage)
    {
        $binary = $themeImage->binary_blob;
        if (! is_string($binary) || $binary === '') {
            abort(404);
        }

        return $this->cachedBinaryResponse(
            $request,
            $binary,
            $themeImage->mime_type ?: 'application/octet-stream',
            'public, max-age=31536000, immutable',
            implode(':', array_filter([
                'theme-image',
                $themeImage->uuid_v7_text,
                $themeImage->updated_at?->timestamp,
                $themeImage->filesize_bytes,
            ], static fn ($value): bool => $value !== null && $value !== '')),
            $themeImage->updated_at ?? $themeImage->created_at
        );
    }

    private function backgroundImageResponseForImage(Request $request, Image $image, string $cacheControl)
    {
        if ($this->preservesBackgroundImageTransparency($image) && filled($image->original_blob)) {
            return $this->cachedBinaryResponse(
                $request,
                $image->original_blob,
                $image->mime_type ?: 'image/png',
                $cacheControl,
                implode(':', array_filter([
                    'background-original',
                    $image->uuid_v7_text,
                    $image->updated_at?->timestamp,
                    strlen($image->original_blob),
                ], static fn ($value): bool => $value !== null && $value !== '')),
                $image->updated_at ?? $image->created_at
            );
        }

        $variant = ImageVariant::query()
            ->where('image_uuid_v7', $image->uuid_v7)
            ->where('variant_type', 'display')
            ->first()
            ?: ImageVariant::query()
                ->where('image_uuid_v7', $image->uuid_v7)
                ->where('variant_type', 'thumb')
                ->first();

        if ($variant && filled($variant->binary_blob)) {
            return $this->cachedBinaryResponse(
                $request,
                $variant->binary_blob,
                $variant->mime_type ?: 'image/jpeg',
                $cacheControl,
                implode(':', array_filter([
                    'background-variant',
                    $image->uuid_v7_text,
                    $variant->variant_type,
                    $variant->updated_at?->timestamp,
                    strlen($variant->binary_blob),
                ], static fn ($value): bool => $value !== null && $value !== '')),
                $variant->updated_at ?? $image->updated_at ?? $variant->created_at ?? $image->created_at
            );
        }

        if (filled($image->original_blob)) {
            return $this->cachedBinaryResponse(
                $request,
                $image->original_blob,
                $image->mime_type ?: 'application/octet-stream',
                $cacheControl,
                implode(':', array_filter([
                    'background-fallback',
                    $image->uuid_v7_text,
                    $image->updated_at?->timestamp,
                    strlen($image->original_blob),
                ], static fn ($value): bool => $value !== null && $value !== '')),
                $image->updated_at ?? $image->created_at
            );
        }

        abort(404);
    }

    private function cachedBinaryResponse(
        Request $request,
        string $binary,
        string $contentType,
        string $cacheControl,
        string $etagSeed,
        mixed $lastModified = null,
    ) {
        $response = response($binary, 200, [
            'Content-Type' => $contentType,
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => $cacheControl,
        ]);

        $response->setEtag(sha1($etagSeed));

        if ($lastModified) {
            $response->setLastModified($lastModified);
        }

        $response->isNotModified($request);

        return $response;
    }

    private function themeAssetPayload(?string $themeKey): array
    {
        return [
            'header_logo_url' => $this->themeService->headerLogoUrlFor($themeKey),
            'archive_placeholder_logo_url' => $this->themeService->archivePlaceholderLogoUrlFor($themeKey),
            'favicon_url' => $this->themeService->faviconUrlFor($themeKey),
            'favicon_mime_type' => $this->themeService->themeImageMimeTypeFor($themeKey, \App\Models\ThemeImage::VARIANT_FAVICON),
            'favicon_32_url' => $this->themeService->themeImageUrlFor($themeKey, \App\Models\ThemeImage::VARIANT_ICON_32),
            'favicon_32_mime_type' => $this->themeService->themeImageMimeTypeFor($themeKey, \App\Models\ThemeImage::VARIANT_ICON_32),
            'apple_touch_icon_url' => $this->themeService->appleTouchIconUrlFor($themeKey),
        ];
    }

    private function preservesBackgroundImageTransparency(Image $image): bool
    {
        return in_array($image->mime_type, ['image/png', 'image/gif', 'image/webp'], true);
    }

    private function deleteUploadedAvatar(User $user): void
    {
        if ($user->avatar_source !== 'upload' || empty($user->avatar_path)) {
            return;
        }

        Storage::disk('local')->delete($user->avatar_path);
    }

    private function deleteUploadedBackgroundImage(User $user): void
    {
        if (empty($user->background_image_path)) {
            return;
        }

        Storage::disk('local')->delete($user->background_image_path);
    }

}
