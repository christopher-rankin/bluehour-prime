<?php

namespace App\Services;

use App\Models\ThemeImage;
use App\Models\ThemeBackgroundAsset;
use App\Models\ThemeDefinition;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ThemeService
{
    public const CUSTOM_MENU_STRIPE_ENABLED_TOKEN = 'custom-menu-stripe-enabled';

    public const CUSTOM_MENU_STRIPE_PRESET_TOKEN = 'custom-menu-stripe-preset';

    private const THEME_CACHE_REVISION_KEY = 'theme-service:revision';

    private const DEFINITIONS_CACHE_KEY_PREFIX = 'theme-service:definitions';

    private const THEME_CSS_CACHE_KEY_PREFIX = 'theme-service:css';

    public function defaultThemeUuid(): ?string
    {
        $defaultKey = $this->defaultThemeKey();

        return $this->uuidForKey($defaultKey);
    }

    public function defaultThemeKey(): string
    {
        $configuredDefault = $this->normalizeLegacyAlias((string) config('themes.default', 'bluehour-atlas'));

        if (in_array($configuredDefault, $this->keys(), true)) {
            return $configuredDefault;
        }

        return $this->definitions()->keys()->first() ?? $configuredDefault;
    }

    public function normalizeThemeKey(?string $themeKey): string
    {
        $normalized = $this->normalizeLegacyAlias((string) $themeKey);

        return in_array($normalized, $this->keys(), true)
            ? $normalized
            : $this->defaultThemeKey();
    }

    public function keys(): array
    {
        return array_keys($this->definitions()->all());
    }

    public function options(): array
    {
        return $this->definitions()->all();
    }

    public function preferenceOptions(): array
    {
        return $this->definitions()
            ->mapWithKeys(function (array $definition, string $themeKey): array {
                $identifier = $definition['uuid_v7'] ?? $themeKey;

                return [$identifier => $definition];
            })
            ->all();
    }

    public function hasCustomMenuStripePreset(?string $themeKey): bool
    {
        return $this->customMenuStripePresetOptions() !== [];
    }

    public function customMenuStripePresetOptions(): array
    {
        return collect($this->configuredCustomMenuStripePresets())
            ->mapWithKeys(static fn (array $preset, string $presetKey): array => [
                $presetKey => $preset['label'],
            ])
            ->all();
    }

    public function customMenuStripePresetSelectionFor(?string $themeKey, ?array $tokens = null): ?string
    {
        $normalized = $this->normalizeLegacyAlias(trim((string) $themeKey));
        $definition = is_array($tokens) ? null : $this->definitions()->get($normalized);
        $themeLabel = is_string($definition['label'] ?? null) ? (string) $definition['label'] : null;
        $themeTokens = is_array($tokens)
            ? $tokens
            : (is_array($definition['tokens'] ?? null) ? $definition['tokens'] : []);

        return $this->selectedCustomMenuStripePresetForTheme($normalized, $themeLabel, $themeTokens);
    }

    public function customMenuStripePresetFor(?string $themeKey, ?array $tokens = null): ?string
    {
        $normalized = $this->normalizeLegacyAlias(trim((string) $themeKey));
        $definition = is_array($tokens) ? null : $this->definitions()->get($normalized);
        $themeLabel = is_string($definition['label'] ?? null) ? (string) $definition['label'] : null;
        $themeTokens = is_array($tokens)
            ? $tokens
            : (is_array($definition['tokens'] ?? null) ? $definition['tokens'] : []);

        return $this->customMenuStripePresetForTheme(
            $normalized,
            $themeLabel,
            $themeTokens
        );
    }

    public function customMenuStripeEnabledFor(?string $themeKey, ?array $tokens = null): bool
    {
        $normalized = $this->normalizeLegacyAlias(trim((string) $themeKey));
        $definition = is_array($tokens) ? null : $this->definitions()->get($normalized);
        $themeLabel = is_string($definition['label'] ?? null) ? (string) $definition['label'] : null;
        $themeTokens = is_array($tokens)
            ? $tokens
            : (is_array($definition['tokens'] ?? null) ? $definition['tokens'] : []);

        return $this->customMenuStripeEnabledForTheme($normalized, $themeLabel, $themeTokens);
    }

    public function preferenceIdentifiers(): array
    {
        return array_keys($this->preferenceOptions());
    }

    public function normalizeThemePreferenceIdentifier(?string $themeIdentifier): string
    {
        $normalized = trim((string) $themeIdentifier);

        if ($normalized === '') {
            return $this->defaultThemeUuid() ?? $this->defaultThemeKey();
        }

        $keyFromIdentifier = $this->keyForIdentifier($normalized);

        return $this->uuidForKey($keyFromIdentifier)
            ?? $keyFromIdentifier;
    }

    public function keyForIdentifier(?string $themeIdentifier): string
    {
        $normalized = trim((string) $themeIdentifier);

        if ($normalized === '') {
            return $this->defaultThemeKey();
        }

        foreach ($this->definitions() as $themeKey => $theme) {
            if (($theme['uuid_v7'] ?? null) === $normalized) {
                return (string) $themeKey;
            }
        }

        return $this->normalizeThemeKey($normalized);
    }

    public function uuidForKey(?string $themeKey): ?string
    {
        $definition = $this->definitionFor($themeKey);
        $uuid = $definition['uuid_v7'] ?? null;

        return is_string($uuid) && $uuid !== ''
            ? $uuid
            : null;
    }

    public function tokensFor(?string $themeKey): array
    {
        $definition = $this->definitionFor($themeKey);

        return is_array($definition['tokens'] ?? null)
            ? $definition['tokens']
            : [];
    }

    public function backgroundTextureFor(?string $themeKey): ?string
    {
        $definition = $this->definitionFor($themeKey);
        $texture = $definition['background_texture'] ?? null;

        return is_string($texture) && $texture !== ''
            ? $texture
            : null;
    }

    public function backgroundAssetFor(?string $themeKey): ?array
    {
        $definition = $this->definitionFor($themeKey);
        $asset = $definition['background_asset'] ?? null;

        return is_array($asset)
            ? $asset
            : null;
    }

    public function themeImageSetFor(?string $themeKey): array
    {
        $normalizedThemeKey = $this->normalizeThemeKey($themeKey);
        $definition = $this->definitionFor($normalizedThemeKey);
        $images = $this->normalizedThemeImagesFromDefinition($definition);

        if ($images !== []) {
            return $images;
        }

        $defaultThemeKey = $this->defaultThemeKey();
        if ($normalizedThemeKey === $defaultThemeKey) {
            return [];
        }

        return $this->normalizedThemeImagesFromDefinition($this->definitionFor($defaultThemeKey));
    }

    public function themeImageUrlFor(?string $themeKey, string $variantKey): string
    {
        $image = $this->themeImageSetFor($themeKey)[$variantKey] ?? null;

        if (is_array($image) && filled($image['url'] ?? null)) {
            return (string) $image['url'];
        }

        return $this->fallbackThemeImageUrl($variantKey);
    }

    public function themeImageMimeTypeFor(?string $themeKey, string $variantKey): string
    {
        $image = $this->themeImageSetFor($themeKey)[$variantKey] ?? null;

        if (is_array($image) && filled($image['mime_type'] ?? null)) {
            return (string) $image['mime_type'];
        }

        return $this->fallbackThemeImageMimeType($variantKey);
    }

    public function headerLogoUrlFor(?string $themeKey): string
    {
        return $this->themeImageUrlFor($themeKey, ThemeImage::VARIANT_ICON_256);
    }

    public function archivePlaceholderLogoUrlFor(?string $themeKey): string
    {
        return $this->themeImageUrlFor($themeKey, ThemeImage::VARIANT_ICON_256);
    }

    public function appleTouchIconUrlFor(?string $themeKey): string
    {
        return $this->themeImageUrlFor($themeKey, ThemeImage::VARIANT_ICON_180);
    }

    public function faviconUrlFor(?string $themeKey): string
    {
        return $this->themeImageUrlFor($themeKey, ThemeImage::VARIANT_FAVICON);
    }

    public function definitionFor(?string $themeKey): array
    {
        $definitions = $this->definitions();
        $normalizedKey = $this->normalizeThemeKey($themeKey);

        return $definitions->get($normalizedKey)
            ?? $definitions->first()
            ?? $this->fallbackDefinitions()['bluehour-atlas'];
    }

    public function themeVariablesCss(): string
    {
        if (! Schema::hasTable('theme_definitions')) {
            return (string) view('layouts.theme-vars', [
                'themePresets' => $this->options(),
                'defaultTheme' => $this->defaultThemeKey(),
            ])->render();
        }

        $cacheKey = sprintf(
            '%s:%s',
            self::THEME_CSS_CACHE_KEY_PREFIX,
            $this->themeCacheRevision()
        );

        return Cache::rememberForever($cacheKey, function (): string {
            return (string) view('layouts.theme-vars', [
                'themePresets' => $this->options(),
                'defaultTheme' => $this->defaultThemeKey(),
            ])->render();
        });
    }

    public function assetVersion(): string
    {
        return (string) config('app.asset_version', '1');
    }

    public static function bumpCacheRevision(): void
    {
        $nextRevision = ((int) Cache::get(self::THEME_CACHE_REVISION_KEY, 0)) + 1;

        Cache::forever(self::THEME_CACHE_REVISION_KEY, $nextRevision);
    }

    private function definitions(): Collection
    {
        if (! Schema::hasTable('theme_definitions')) {
            return collect($this->fallbackDefinitions());
        }

        $cacheKey = sprintf(
            '%s:%s',
            self::DEFINITIONS_CACHE_KEY_PREFIX,
            $this->themeCacheRevision()
        );

        return Cache::rememberForever($cacheKey, function (): Collection {
            $query = ThemeDefinition::query()
                ->with('backgroundAsset.image')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('label');

            if (Schema::hasTable('theme_images')) {
                $query->with('themeImages');
            }

            $definitions = $query
                ->get()
                ->mapWithKeys(fn (ThemeDefinition $theme): array => [
                    $theme->key => [
                        'uuid_v7' => $theme->uuid_v7_text,
                        'label' => $theme->label,
                        'background_texture' => $theme->background_texture,
                        'background_asset' => $this->normalizedBackgroundAsset($theme),
                        'theme_images' => $this->normalizedThemeImages($theme),
                        'tokens' => is_array($theme->tokens) ? $theme->tokens : [],
                        'custom_menu_stripe_preset' => $this->customMenuStripePresetForTheme($theme->key, $theme->label, is_array($theme->tokens) ? $theme->tokens : []),
                        'custom_menu_stripe_enabled' => $this->customMenuStripeEnabledForTheme($theme->key, $theme->label, is_array($theme->tokens) ? $theme->tokens : []),
                    ],
                ]);

            return $definitions->isNotEmpty()
                ? $definitions
                : collect($this->fallbackDefinitions());
        });
    }

    private function normalizeLegacyAlias(string $themeKey): string
    {
        $aliases = config('themes.legacy_aliases', []);

        return is_string($aliases[$themeKey] ?? null)
            ? (string) $aliases[$themeKey]
            : $themeKey;
    }

    private function normalizedBackgroundAsset(ThemeDefinition $theme): ?array
    {
        $asset = $theme->backgroundAsset;
        if (! $asset || ! $asset->image_uuid_v7) {
            return null;
        }

        return [
            'uuid_v7' => $asset->uuid_v7_text,
            'image_url' => route('theme.background-image', [
                'asset' => $asset,
                'v' => $this->backgroundAssetVersion($asset),
            ]),
            'width_percent' => (float) ($asset->width_percent ?? 100),
            'height_percent' => (float) ($asset->height_percent ?? 100),
            'position_x_percent' => (float) ($asset->position_x_percent ?? 50),
            'position_y_percent' => (float) ($asset->position_y_percent ?? 50),
            'opacity' => (float) ($asset->opacity ?? 1),
        ];
    }

    private function normalizedThemeImages(ThemeDefinition $theme): array
    {
        if (! Schema::hasTable('theme_images')) {
            return [];
        }

        return $theme->themeImages
            ->filter(fn (ThemeImage $image): bool => (bool) $image->is_active)
            ->mapWithKeys(fn (ThemeImage $image): array => [
                $image->variant_key => [[
                    'url' => route('theme.image', [
                        'themeImage' => $image,
                        'v' => $this->themeImageVersion($image),
                    ]),
                    'mime_type' => (string) ($image->mime_type ?: $this->fallbackThemeImageMimeType($image->variant_key)),
                    'filename' => $image->filename,
                    'width' => $image->width,
                    'height' => $image->height,
                ]],
            ])
            ->map(fn (array $items): array => $items[0])
            ->all();
    }

    private function fallbackThemeImagePath(string $variantKey): string
    {
        return match ($variantKey) {
            ThemeImage::VARIANT_FAVICON => 'images/bluehour_atlas_icon/favicon.ico',
            ThemeImage::VARIANT_ICON_32 => 'images/bluehour_atlas_icon/bluehour_atlas_32.png',
            ThemeImage::VARIANT_ICON_64 => 'images/bluehour_atlas_icon/bluehour_atlas_64.png',
            ThemeImage::VARIANT_ICON_128 => 'images/bluehour_atlas_icon/bluehour_atlas_128.png',
            ThemeImage::VARIANT_ICON_180 => 'images/bluehour_atlas_icon/bluehour_atlas_180.png',
            ThemeImage::VARIANT_ICON_192 => 'images/bluehour_atlas_icon/bluehour_atlas_192.png',
            ThemeImage::VARIANT_ICON_256 => 'images/bluehour_atlas_icon/bluehour_atlas_256.png',
            ThemeImage::VARIANT_ICON_512 => 'images/bluehour_atlas_icon/bluehour_atlas_512.png',
            ThemeImage::VARIANT_ICON_1024 => 'images/bluehour_atlas_icon/bluehour_atlas_1024.png',
            default => 'images/bluehour_atlas_icon/bluehour_atlas_256.png',
        };
    }

    private function fallbackThemeImageUrl(string $variantKey): string
    {
        $path = $this->fallbackThemeImagePath($variantKey);

        return asset($path).'?v='.$this->assetVersion();
    }

    private function fallbackThemeImageMimeType(string $variantKey): string
    {
        return $variantKey === ThemeImage::VARIANT_FAVICON
            ? 'image/x-icon'
            : 'image/png';
    }

    private function themeImageVersion(ThemeImage $image): string
    {
        return implode('-', array_filter([
            $image->uuid_v7_text,
            $image->updated_at?->timestamp,
            $image->filesize_bytes,
        ], static fn ($value): bool => $value !== null && $value !== ''));
    }

    private function backgroundAssetVersion(ThemeBackgroundAsset $asset): string
    {
        return implode('-', array_filter([
            $asset->uuid_v7_text,
            $asset->updated_at?->timestamp,
            $asset->image?->updated_at?->timestamp,
            $asset->image?->id,
        ], static fn ($value): bool => $value !== null && $value !== ''));
    }

    private function normalizedThemeImagesFromDefinition(array $definition): array
    {
        $images = $definition['theme_images'] ?? null;

        return is_array($images)
            ? $images
            : [];
    }

    private function themeFlagIsEnabled(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, ['1', 'true', 'yes', 'on'], true);
    }

    private function configuredCustomMenuStripePresets(): array
    {
        $configuredPresets = config('themes.custom_menu_stripe_presets', []);
        $presets = [];

        foreach ($configuredPresets as $presetKey => $presetDefinition) {
            $normalizedPresetKey = strtolower(trim((string) $presetKey));

            if ($normalizedPresetKey === '') {
                continue;
            }

            $label = is_array($presetDefinition)
                ? trim((string) ($presetDefinition['label'] ?? ''))
                : trim((string) $presetDefinition);

            $presets[$normalizedPresetKey] = [
                'label' => $label !== ''
                    ? $label
                    : Str::headline(str_replace(['-', '_'], ' ', $normalizedPresetKey)),
            ];
        }

        return $presets;
    }

    private function selectedCustomMenuStripePresetForTheme(string $themeKey, ?string $themeLabel, array $tokens): ?string
    {
        $selectedPreset = strtolower(trim((string) ($tokens[self::CUSTOM_MENU_STRIPE_PRESET_TOKEN] ?? '')));

        if ($selectedPreset === '') {
            return null;
        }

        $availablePresets = $this->configuredCustomMenuStripePresets();

        return array_key_exists($selectedPreset, $availablePresets)
            ? $selectedPreset
            : null;
    }

    private function defaultCustomMenuStripePresetForTheme(string $themeKey, ?string $themeLabel = null): ?string
    {
        $normalizedKey = $this->normalizeLegacyAlias(trim($themeKey));
        $availablePresets = $this->configuredCustomMenuStripePresets();
        $preset = config('themes.custom_menu_stripe_theme_defaults', [])[$normalizedKey] ?? null;

        if (is_string($preset) && $preset !== '' && array_key_exists($preset, $availablePresets)) {
            return $preset;
        }

        $normalizedLabel = strtolower(trim((string) $themeLabel));
        $preset = $normalizedLabel !== ''
            ? (config('themes.custom_menu_stripe_label_defaults', [])[$normalizedLabel] ?? null)
            : null;

        return is_string($preset) && $preset !== '' && array_key_exists($preset, $availablePresets)
            ? $preset
            : null;
    }

    private function customMenuStripePresetForTheme(string $themeKey, ?string $themeLabel = null, array $tokens = []): ?string
    {
        return $this->selectedCustomMenuStripePresetForTheme($themeKey, $themeLabel, $tokens)
            ?? $this->defaultCustomMenuStripePresetForTheme($themeKey, $themeLabel);
    }

    private function customMenuStripeEnabledForTheme(string $themeKey, ?string $themeLabel, array $tokens): bool
    {
        if ($this->customMenuStripePresetForTheme($themeKey, $themeLabel, $tokens) === null) {
            return false;
        }

        return $this->themeFlagIsEnabled($tokens[self::CUSTOM_MENU_STRIPE_ENABLED_TOKEN] ?? null);
    }

    private function themeCacheRevision(): int
    {
        $revision = Cache::get(self::THEME_CACHE_REVISION_KEY);

        if (! is_numeric($revision)) {
            Cache::forever(self::THEME_CACHE_REVISION_KEY, 1);

            return 1;
        }

        return max(1, (int) $revision);
    }

    private function fallbackDefinitions(): array
    {
        return [
            'bluehour-atlas' => [
                'uuid_v7' => null,
                'label' => 'Bluehour Atlas',
                'background_texture' => null,
                'background_asset' => null,
                'tokens' => [
                    'bg' => '#0a061e',
                    'page-bg' => '#130d30',
                    'card' => '#221857',
                    'ink' => '#f4edff',
                    'muted' => '#cbbfe8',
                    'accent' => '#f0b496',
                    'border' => '#62509c',
                    'header-bg' => '#130d30',
                    'bg-glow' => '#31255f',
                    'button-ink' => '#1a1138',
                    'link' => '#ddd3ff',
                    'link-visited' => '#f3ccaf',
                    'header-line-top' => '#e1d8ff',
                    'header-line-mid' => '#7b63b4',
                    'header-line-bottom' => '#1d143c',
                    'box-radius' => '10px',
                    'shadow-rgb' => '7 4 18',
                    'overlay-rgb' => '10 8 31',
                    'overlay-ink' => '#f3f0ff',
                    'lightbox-rgb' => '8 7 24',
                ],
            ],
        ];
    }
}
