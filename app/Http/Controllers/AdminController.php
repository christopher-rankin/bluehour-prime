<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryMetadataConfig;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\ThemeBackgroundAsset;
use App\Models\ThemeDefinition;
use App\Models\ThemeImage;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\ImageService;
use App\Services\ThemeService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class AdminController extends Controller
{
    private const DEFAULT_METADATA_FIELDS = [
        'DateTimeOriginal' => 'Captured',
        'CreateDate' => 'Created',
        'Model' => 'Camera',
        'LensModel' => 'Lens',
        'FNumber' => 'Aperture',
        'ExposureTime' => 'Shutter',
        'ISO' => 'ISO',
        'FocalLength' => 'Focal Length',
        'ImageWidth' => 'Width',
        'ImageHeight' => 'Height',
    ];

    public function __construct(
        private readonly ImageService $imageService,
        private readonly DashboardService $dashboardService,
        private readonly ThemeService $themeService,
    )
    {
    }

    public function dashboard()
    {
        return view('admin.dashboard');
    }

    public function users()
    {
        return view('admin.users.index', [
            'users' => User::latest()->get(),
        ]);
    }

    public function createUser()
    {
        return view('admin.users.form', ['user' => null]);
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:user,admin'],
        ]);

        User::create([
            'display_name' => $data['display_name'],
            'email' => strtolower($data['email']),
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => true,
        ]);

        return redirect()->route('admin.users')->with('status', 'User created.');
    }

    public function editUser(User $user)
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'in:user,admin'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $update = [
            'display_name' => $data['display_name'],
            'email' => strtolower($data['email']),
            'role' => $data['role'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];

        if (! empty($data['password'])) {
            $update['password'] = $data['password'];
        }

        $user->update($update);

        return redirect()->route('admin.users')->with('status', 'User updated.');
    }

    public function deactivateUser(Request $request, User $user)
    {
        if ($request->user()->uuid_v7 === $user->uuid_v7) {
            return redirect()->route('admin.users')->with('status', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => false]);

        return redirect()->route('admin.users')->with('status', 'User deactivated.');
    }

    public function destroyUser(Request $request, User $user)
    {
        if ($request->user()->uuid_v7 === $user->uuid_v7) {
            return redirect()->route('admin.users')->with('status', 'You cannot delete your own account.');
        }

        if ($user->avatar_source === 'upload' && ! empty($user->avatar_path)) {
            Storage::disk('local')->delete($user->avatar_path);
        }

        $name = $user->display_name;
        $user->delete();

        return redirect()->route('admin.users')->with('status', "User '{$name}' deleted.");
    }

    public function galleries()
    {
        return view('admin.galleries.index', [
            'galleries' => Gallery::with('owner')->orderBy('title')->get(),
        ]);
    }

    public function themes()
    {
        return view('admin.themes.index', [
            'themes' => ThemeDefinition::query()
                ->with(['backgroundAsset.image', 'themeImages'])
                ->orderBy('label')
                ->get(),
        ]);
    }

    public function widgets()
    {
        return view('admin.widgets.index', [
            'pages' => $this->dashboardService->pageDefinitions(),
            'widgets' => $this->dashboardService->adminWidgetCatalog(),
            'assignments' => $this->dashboardService->widgetAssignmentsByPage(),
        ]);
    }

    public function updateWidgets(Request $request)
    {
        $widgetTypes = array_keys($this->dashboardService->widgetDefinitions());
        $rules = [
            'custom_titles' => ['nullable', 'array'],
        ];

        foreach ($widgetTypes as $widgetType) {
            $rules["custom_titles.{$widgetType}"] = ['nullable', 'string', 'max:120'];
        }

        foreach ($this->dashboardService->pageKeys() as $pageKey) {
            $rules["enabled_widgets.{$pageKey}"] = ['required', 'array', 'min:1'];
            $rules["enabled_widgets.{$pageKey}.*"] = ['string', Rule::in($widgetTypes)];
        }

        $data = $request->validate($rules);

        $this->dashboardService->updateWidgetCustomTitles($data['custom_titles'] ?? []);
        $this->dashboardService->updateWidgetAssignments($data['enabled_widgets'] ?? []);

        return redirect()->route('admin.widgets')->with('status', 'Dashboard widget settings updated.');
    }

    public function editTheme(ThemeDefinition $theme)
    {
        return view('admin.themes.form', [
            'theme' => $theme->load(['backgroundAsset.image', 'themeImages']),
            'tokenKeys' => $this->themeTokenKeys($theme),
            'backgroundTextures' => $this->backgroundTextureOptions(),
            'backgroundAssets' => ThemeBackgroundAsset::query()
                ->with('image')
                ->where('theme_definition_uuid_v7', $theme->uuid_v7)
                ->orderBy('label')
                ->get(),
            'themeImageVariants' => ThemeImage::variantDefinitions(),
        ]);
    }

    public function updateTheme(Request $request, ThemeDefinition $theme)
    {
        $textureKeys = array_keys($this->backgroundTextureOptions());
        $customMenuStripePresetKeys = array_keys($this->themeService->customMenuStripePresetOptions());

        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'background_texture' => ['nullable', Rule::in($textureKeys)],
            'theme_background_asset_uuid_v7' => ['nullable', 'uuid'],
            'background_asset_width_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'background_asset_height_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'background_asset_position_x_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'background_asset_position_y_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'background_asset_opacity' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'custom_menu_stripe_enabled' => ['nullable', 'boolean'],
            'custom_menu_stripe_preset' => ['nullable', 'string', Rule::in($customMenuStripePresetKeys)],
            'tokens' => ['required', 'array', 'min:1'],
            'tokens.*' => ['nullable', 'string', 'max:255'],
        ]);

        $asset = null;
        $assetUuid = (string) ($data['theme_background_asset_uuid_v7'] ?? '');
        if ($assetUuid !== '') {
            $asset = ThemeBackgroundAsset::query()
                ->where('theme_definition_uuid_v7', $theme->uuid_v7)
                ->get()
                ->first(fn (ThemeBackgroundAsset $candidate): bool => $candidate->uuid_v7_text === strtolower($assetUuid));
        }

        $tokens = is_array($theme->tokens) ? $theme->tokens : [];
        foreach ($this->themeTokenKeys($theme) as $tokenKey) {
            $value = trim((string) (($data['tokens'][$tokenKey] ?? '') ?: ''));
            if ($value !== '') {
                $tokens[$tokenKey] = $value;
            } else {
                unset($tokens[$tokenKey]);
            }
        }

        $selectedCustomMenuStripePreset = trim((string) ($data['custom_menu_stripe_preset'] ?? ''));
        if ($selectedCustomMenuStripePreset !== '') {
            $tokens[ThemeService::CUSTOM_MENU_STRIPE_PRESET_TOKEN] = $selectedCustomMenuStripePreset;
        } else {
            unset($tokens[ThemeService::CUSTOM_MENU_STRIPE_PRESET_TOKEN]);
        }

        if (
            $this->themeService->customMenuStripePresetFor($theme->key, $tokens) !== null
            && (bool) ($data['custom_menu_stripe_enabled'] ?? false)
        ) {
            $tokens[ThemeService::CUSTOM_MENU_STRIPE_ENABLED_TOKEN] = '1';
        } else {
            unset($tokens[ThemeService::CUSTOM_MENU_STRIPE_ENABLED_TOKEN]);
        }

        $theme->update([
            'label' => $data['label'],
            'sort_order' => (int) $data['sort_order'],
            'background_texture' => ($data['background_texture'] ?? '') !== '' ? $data['background_texture'] : null,
            'theme_background_asset_id' => $asset?->id,
            'theme_background_asset_uuid_v7' => $asset?->uuid_v7,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'tokens' => $tokens,
        ]);

        if ($asset) {
            $asset->update([
                'width_percent' => (float) ($data['background_asset_width_percent'] ?? ($asset->width_percent ?? 100)),
                'height_percent' => (float) ($data['background_asset_height_percent'] ?? ($asset->height_percent ?? 100)),
                'position_x_percent' => (float) ($data['background_asset_position_x_percent'] ?? ($asset->position_x_percent ?? 50)),
                'position_y_percent' => (float) ($data['background_asset_position_y_percent'] ?? ($asset->position_y_percent ?? 50)),
                'opacity' => ((float) ($data['background_asset_opacity'] ?? (($asset->opacity ?? 1) * 100))) / 100,
            ]);
        }

        return redirect()
            ->route('admin.themes.edit', $theme->fresh())
            ->with('status', 'Theme updated.');
    }

    public function uploadThemeBackgroundAsset(Request $request, ThemeDefinition $theme)
    {
        $data = $request->validate([
            'asset_label' => ['required', 'string', 'max:255'],
            'asset_key' => ['nullable', 'string', 'max:255'],
            'background_upload' => ['required', 'file', 'image', 'max:8192'],
            'assign_uploaded_asset' => ['nullable', 'boolean'],
        ]);

        $file = $request->file('background_upload');
        if (! $file instanceof UploadedFile) {
            return redirect()
                ->route('admin.themes.edit', $theme)
                ->withErrors(['background_upload' => 'Please choose an image to upload.']);
        }

        $image = $this->storeThemeBackgroundImage($file, (int) $request->user()->id);
        $assetKey = $this->uniqueThemeBackgroundAssetKey(
            (string) ($data['asset_key'] ?: $data['asset_label'] ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
        );

        $asset = ThemeBackgroundAsset::create([
            'asset_key' => $assetKey,
            'label' => $data['asset_label'],
            'image_id' => $image->id,
            'theme_definition_uuid_v7' => $theme->uuid_v7,
            'fit' => 'cover',
            'width_percent' => 100,
            'height_percent' => 100,
            'position_x_percent' => 50,
            'position_y_percent' => 50,
            'opacity' => 1,
            'blend_mode' => 'normal',
            'repeat_mode' => 'no-repeat',
            'header_enabled' => true,
            'content_enabled' => true,
            'is_active' => true,
        ]);

        if ((bool) ($data['assign_uploaded_asset'] ?? false)) {
            $theme->update([
                'theme_background_asset_id' => $asset->id,
                'theme_background_asset_uuid_v7' => $asset->uuid_v7,
            ]);
        }

        return redirect()
            ->route('admin.themes.edit', $theme->fresh())
            ->with('status', 'Background asset uploaded.');
    }

    public function uploadThemeImageSet(Request $request, ThemeDefinition $theme)
    {
        $data = $request->validate([
            'theme_image_zip' => ['required', 'file', 'max:51200', 'mimes:zip'],
        ]);

        $file = $request->file('theme_image_zip');
        if (! $file instanceof UploadedFile) {
            return redirect()
                ->route('admin.themes.edit', $theme)
                ->withErrors(['theme_image_zip' => 'Please choose a zip file to upload.']);
        }

        try {
            $variantPayloads = $this->themeImagePayloadsFromZip($file);
        } catch (\RuntimeException $exception) {
            return redirect()
                ->route('admin.themes.edit', $theme)
                ->withErrors(['theme_image_zip' => $exception->getMessage()]);
        }

        DB::transaction(function () use ($theme, $variantPayloads): void {
            foreach ($variantPayloads as $variantKey => $payload) {
                ThemeImage::query()->updateOrCreate(
                    [
                        'theme_definition_uuid_v7' => $theme->uuid_v7,
                        'variant_key' => $variantKey,
                    ],
                    [
                        'filename' => $payload['filename'],
                        'mime_type' => $payload['mime_type'],
                        'width' => $payload['width'],
                        'height' => $payload['height'],
                        'filesize_bytes' => $payload['filesize_bytes'],
                        'binary_blob' => $payload['binary_blob'],
                        'is_active' => true,
                    ]
                );
            }
        });

        return redirect()
            ->route('admin.themes.edit', $theme->fresh())
            ->with('status', 'Theme image set uploaded.');
    }

    public function storeThemeBackgroundPreset(Request $request, ThemeDefinition $theme)
    {
        $data = $request->validate([
            'preset_label' => ['required', 'string', 'max:255'],
            'source_background_asset_uuid_v7' => ['required', 'uuid'],
            'preset_width_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'preset_height_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'preset_position_x_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'preset_position_y_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'preset_opacity' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $sourceAsset = ThemeBackgroundAsset::query()
            ->where('theme_definition_uuid_v7', $theme->uuid_v7)
            ->get()
            ->first(fn (ThemeBackgroundAsset $asset): bool => $asset->uuid_v7_text === strtolower((string) $data['source_background_asset_uuid_v7']));

        if (! $sourceAsset || ! $sourceAsset->image_uuid_v7) {
            return redirect()
                ->route('admin.themes.edit', $theme)
                ->withInput()
                ->withErrors(['preset_label' => 'Please choose a background image before saving a preset.']);
        }

        $preset = ThemeBackgroundAsset::create([
            'asset_key' => $this->uniqueThemeBackgroundAssetKey((string) $data['preset_label']),
            'label' => $data['preset_label'],
            'image_id' => $sourceAsset->image_id,
            'image_uuid_v7' => $sourceAsset->image_uuid_v7,
            'theme_definition_uuid_v7' => $theme->uuid_v7,
            'fit' => $sourceAsset->fit ?: 'cover',
            'scale_percent' => $sourceAsset->scale_percent,
            'width_percent' => (float) $data['preset_width_percent'],
            'height_percent' => (float) $data['preset_height_percent'],
            'position_x_percent' => (float) $data['preset_position_x_percent'],
            'position_y_percent' => (float) $data['preset_position_y_percent'],
            'opacity' => ((float) $data['preset_opacity']) / 100,
            'blend_mode' => $sourceAsset->blend_mode ?: 'normal',
            'repeat_mode' => $sourceAsset->repeat_mode ?: 'no-repeat',
            'header_enabled' => $sourceAsset->header_enabled,
            'content_enabled' => $sourceAsset->content_enabled,
            'header_opacity' => $sourceAsset->header_opacity,
            'content_opacity' => $sourceAsset->content_opacity,
            'is_active' => true,
        ]);

        $theme->update([
            'theme_background_asset_id' => $preset->id,
            'theme_background_asset_uuid_v7' => $preset->uuid_v7,
        ]);

        return redirect()
            ->route('admin.themes.edit', $theme->fresh())
            ->with('status', 'Background image preset saved.');
    }

    public function destroyThemeBackgroundAsset(Request $request, ThemeDefinition $theme, ThemeBackgroundAsset $asset)
    {
        if ((string) $asset->theme_definition_uuid_v7 !== (string) $theme->uuid_v7) {
            abort(404);
        }

        if ((string) $theme->theme_background_asset_uuid_v7 === (string) $asset->uuid_v7) {
            $theme->update([
                'theme_background_asset_id' => null,
                'theme_background_asset_uuid_v7' => null,
            ]);
        }

        $asset->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'asset_id' => $asset->id,
                'asset_uuid_v7' => $asset->uuid_v7_text,
            ]);
        }

        return redirect()
            ->route('admin.themes.edit', $theme->fresh())
            ->with('status', 'Background image deleted.');
    }

    public function editGalleryMetadata(Gallery $gallery)
    {
        $existing = $gallery->metadataConfigs()->get()->keyBy('field_key');

        return view('admin.galleries.metadata', [
            'gallery' => $gallery,
            'fieldChoices' => $this->metadataFieldChoices($gallery),
            'existingByKey' => $existing,
        ]);
    }

    public function updateGalleryMetadata(Request $request, Gallery $gallery)
    {
        $fieldKeys = $request->input('field_keys', []);
        $labels = $request->input('labels', []);
        $sorts = $request->input('sorts', []);
        $enabled = $request->input('enabled', []);

        DB::transaction(function () use ($request, $gallery, $fieldKeys, $labels, $sorts, $enabled): void {
            foreach ($fieldKeys as $fieldKey) {
                $fieldKey = (string) $fieldKey;
                if ($fieldKey === '') {
                    continue;
                }

                GalleryMetadataConfig::updateOrCreate(
                    [
                        'gallery_id' => $gallery->id,
                        'field_key' => $fieldKey,
                    ],
                    [
                        'display_label' => (string) ($labels[$fieldKey] ?? $fieldKey),
                        'sort_order' => (int) ($sorts[$fieldKey] ?? 0),
                        'is_enabled' => isset($enabled[$fieldKey]),
                    ]
                );
            }

            $newFieldKey = trim((string) $request->input('new_field_key', ''));
            $newFieldLabel = trim((string) $request->input('new_field_label', $newFieldKey));

            if ($newFieldKey !== '') {
                GalleryMetadataConfig::updateOrCreate(
                    [
                        'gallery_id' => $gallery->id,
                        'field_key' => $newFieldKey,
                    ],
                    [
                        'display_label' => $newFieldLabel ?: $newFieldKey,
                        'sort_order' => 999,
                        'is_enabled' => true,
                    ]
                );
            }
        });

        return redirect()->route('admin.galleries.metadata.edit', $gallery)->with('status', 'Metadata settings saved.');
    }

    private function metadataFieldChoices(Gallery $gallery): array
    {
        $labels = self::DEFAULT_METADATA_FIELDS;

        $images = Image::query()
            ->whereHas('galleryImages', fn ($query) => $query->where('gallery_uuid_v7', $gallery->uuid_v7))
            ->get(['metadata_json']);

        foreach ($images as $image) {
            $payload = is_array($image->metadata_json) ? $image->metadata_json : [];
            foreach (array_keys($payload) as $key) {
                $labels[$key] = $labels[$key] ?? $key;
            }
        }

        foreach ($gallery->metadataConfigs as $row) {
            $labels[$row->field_key] = $row->display_label ?: $row->field_key;
        }

        ksort($labels);

        return $labels;
    }

    private function backgroundTextureOptions(): array
    {
        return config('backgrounds.textures', []);
    }

    private function themeTokenKeys(ThemeDefinition $theme): array
    {
        $tokens = is_array($theme->tokens) ? array_keys($theme->tokens) : [];
        $tokens[] = 'box-radius';
        $tokens[] = 'menu-stripe-bg';
        $tokens[] = 'menu-stripe-edge';
        foreach ($this->conditionalEditorTokensFor($theme) as $tokenKey) {
            $tokens[] = $tokenKey;
        }
        $tokens = array_filter($tokens, fn (string $tokenKey): bool => $tokenKey !== ThemeService::CUSTOM_MENU_STRIPE_ENABLED_TOKEN && $this->tokenIsVisibleForTheme($theme, $tokenKey));
        $tokens = array_values(array_unique($tokens));
        sort($tokens);

        return $tokens;
    }

    private function conditionalEditorTokensFor(ThemeDefinition $theme): array
    {
        $themeKey = $theme->key;
        $tokens = [];

        foreach (config('themes.editor_conditional_tokens', []) as $tokenKey => $supportedThemeKeys) {
            if (in_array($themeKey, (array) $supportedThemeKeys, true)) {
                $tokens[] = (string) $tokenKey;
            }
        }

        return $tokens;
    }

    private function tokenIsVisibleForTheme(ThemeDefinition $theme, string $tokenKey): bool
    {
        $conditionalTokens = config('themes.editor_conditional_tokens', []);
        $supportedThemeKeys = $conditionalTokens[$tokenKey] ?? null;

        if (! is_array($supportedThemeKeys)) {
            return true;
        }

        return in_array($theme->key, $supportedThemeKeys, true);
    }

    private function storeThemeBackgroundImage(UploadedFile $file, int $ownerUserId): Image
    {
        $payload = $this->imageService->processUpload($file);

        return $this->storeImageFromPayload($payload, $ownerUserId, $file->getClientOriginalName());
    }

    private function storeImageFromPayload(array $payload, int $ownerUserId, string $originalFilename): Image
    {
        $image = Image::create([
            'owner_user_id' => $ownerUserId,
            'original_filename' => $originalFilename,
            'stored_filename' => $payload['stored_filename'],
            'mime_type' => $payload['mime_type'],
            'width' => $payload['width'],
            'height' => $payload['height'],
            'filesize_bytes' => $payload['filesize_bytes'],
            'checksum' => $payload['checksum'],
            'original_blob' => $payload['original_blob'],
            'metadata_json' => $payload['metadata_json'],
        ]);

        foreach ($payload['variants'] as $variantType => $variant) {
            ImageVariant::create([
                'image_id' => $image->id,
                'variant_type' => $variantType,
                'mime_type' => $variant['mime_type'],
                'stored_filename' => $variant['stored_filename'],
                'width' => $variant['width'],
                'height' => $variant['height'],
                'filesize_bytes' => $variant['filesize_bytes'],
                'binary_blob' => $variant['binary_blob'],
            ]);
        }

        return $image;
    }

    private function uniqueThemeBackgroundAssetKey(string $seed): string
    {
        $base = Str::slug($seed);
        if ($base === '') {
            $base = 'theme-background';
        }

        $candidate = $base;
        $suffix = 2;

        while (ThemeBackgroundAsset::query()->where('asset_key', $candidate)->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function themeImagePayloadsFromZip(UploadedFile $file): array
    {
        $zip = new ZipArchive();
        $openResult = $zip->open($file->getRealPath());
        if ($openResult !== true) {
            throw new \RuntimeException('Bluehour could not open that zip file. Please try exporting it again.');
        }

        $definitions = ThemeImage::variantDefinitions();
        $payloads = [];

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entryName = (string) $zip->getNameIndex($index);
                if ($entryName === '' || str_ends_with($entryName, '/')) {
                    continue;
                }

                $contents = $zip->getFromIndex($index);
                if (! is_string($contents) || $contents === '') {
                    continue;
                }

                $filename = pathinfo($entryName, PATHINFO_BASENAME);
                $extension = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));

                if ($extension === 'ico' && ! isset($payloads[ThemeImage::VARIANT_FAVICON])) {
                    $payloads[ThemeImage::VARIANT_FAVICON] = [
                        'filename' => $filename,
                        'mime_type' => 'image/x-icon',
                        'width' => null,
                        'height' => null,
                        'filesize_bytes' => strlen($contents),
                        'binary_blob' => $contents,
                    ];

                    continue;
                }

                if (! in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                    continue;
                }

                $dimensions = @getimagesizefromstring($contents);
                if (! is_array($dimensions)) {
                    continue;
                }

                $width = isset($dimensions[0]) ? (int) $dimensions[0] : null;
                $height = isset($dimensions[1]) ? (int) $dimensions[1] : null;
                if (! $width || ! $height) {
                    continue;
                }

                foreach ($definitions as $variantKey => $definition) {
                    if ($variantKey === ThemeImage::VARIANT_FAVICON || isset($payloads[$variantKey])) {
                        continue;
                    }

                    if ((int) ($definition['width'] ?? 0) !== $width || (int) ($definition['height'] ?? 0) !== $height) {
                        continue;
                    }

                    $payloads[$variantKey] = [
                        'filename' => $filename,
                        'mime_type' => (string) ($dimensions['mime'] ?? $this->mimeTypeForThemeImageExtension($extension)),
                        'width' => $width,
                        'height' => $height,
                        'filesize_bytes' => strlen($contents),
                        'binary_blob' => $contents,
                    ];

                    break;
                }
            }
        } finally {
            $zip->close();
        }

        $missing = collect($definitions)
            ->reject(fn (array $definition, string $variantKey): bool => isset($payloads[$variantKey]))
            ->map(fn (array $definition): string => (string) $definition['description'])
            ->values()
            ->all();

        if ($missing !== []) {
            throw new \RuntimeException(
                'Theme image sets must include '.implode(', ', $missing).'.'
            );
        }

        return $payloads;
    }

    private function mimeTypeForThemeImageExtension(string $extension): string
    {
        return match ($extension) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            default => 'application/octet-stream',
        };
    }
}
