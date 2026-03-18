<?php

namespace App\Services;

use App\Models\ThemeDefinition;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ThemeService
{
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

    public function definitionFor(?string $themeKey): array
    {
        $definitions = $this->definitions();
        $normalizedKey = $this->normalizeThemeKey($themeKey);

        return $definitions->get($normalizedKey)
            ?? $definitions->first()
            ?? $this->fallbackDefinitions()['bluehour-atlas'];
    }

    private function definitions(): Collection
    {
        if (! Schema::hasTable('theme_definitions')) {
            return collect($this->fallbackDefinitions());
        }

        $definitions = ThemeDefinition::query()
            ->with('backgroundAsset.image')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get()
            ->mapWithKeys(fn (ThemeDefinition $theme): array => [
                $theme->key => [
                    'uuid_v7' => $theme->uuid_v7_text,
                    'label' => $theme->label,
                    'background_texture' => $theme->background_texture,
                    'background_asset' => $this->normalizedBackgroundAsset($theme),
                    'tokens' => is_array($theme->tokens) ? $theme->tokens : [],
                ],
            ]);

        return $definitions->isNotEmpty()
            ? $definitions
            : collect($this->fallbackDefinitions());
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
            'image_url' => route('theme.background-image', $asset),
            'width_percent' => (float) ($asset->width_percent ?? 100),
            'height_percent' => (float) ($asset->height_percent ?? 100),
            'position_x_percent' => (float) ($asset->position_x_percent ?? 50),
            'position_y_percent' => (float) ($asset->position_y_percent ?? 50),
            'opacity' => (float) ($asset->opacity ?? 1),
        ];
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
