<?php

namespace Tests\Feature;

use App\Models\ThemeBackgroundAsset;
use App\Models\ThemeDefinition;
use App\Models\Image;
use App\Models\ThemeImage;
use App\Models\User;
use App\Services\ThemeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;
use ZipArchive;

class AdminThemeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_theme_editor_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = ThemeDefinition::query()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.themes'))
            ->assertOk()
            ->assertSee('Theme Editor')
            ->assertSee($theme->label)
            ->assertSee('theme-editor-card-preview-logo', false);

        $this->actingAs($admin)
            ->get(route('admin.themes.edit', $theme))
            ->assertOk()
            ->assertSee('Modifying '.$theme->label)
            ->assertSee($theme->label)
            ->assertSeeInOrder(['Preview', 'Theme Name', 'Theme Settings', 'Background Texture', 'Theme Colors', 'Surfaces & Atmosphere', 'Background Image'])
            ->assertSee('Theme Name')
            ->assertSee('Used for primary buttons and highlighted actions.')
            ->assertSee('Primary Action')
            ->assertSee('Menu Stripe Surface')
            ->assertSee('Menu Stripe Edge')
            ->assertSee('Background Texture')
            ->assertSee('Background Image Presets')
            ->assertSee('Save Current as Preset')
            ->assertSee('Theme Image Set')
            ->assertSee('Upload Theme Image Set')
            ->assertSee('theme-editor-live-preview-logo', false)
            ->assertSee('theme-editor-live-preview-photo-card--seven', false)
            ->assertSee('data-theme-preview-tooltip-box', false)
            ->assertSee('data-theme-token-picker', false)
            ->assertSee('box-radius')
            ->assertSee('Widget Border Glow')
            ->assertSee('data-theme-reset-button', false)
            ->assertSee('data-theme-save-button', false)
            ->assertSee('data-theme-cancel-button', false)
            ->assertSee('disabled', false);
    }

    public function test_widget_glow_setting_is_hidden_for_unsupported_themes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = ThemeDefinition::query()->where('key', 'light')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.themes.edit', $theme))
            ->assertOk()
            ->assertDontSee('Widget Border Glow');
    }

    public function test_custom_menu_stripe_setting_is_available_for_other_themes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = ThemeDefinition::query()->where('key', 'light')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.themes.edit', $theme))
            ->assertOk()
            ->assertSee('Custom Menu Stripe')
            ->assertSee('Use a custom CSS menu stripe treatment instead of the shared default stripe.')
            ->assertSee('Custom Menu Stripe Preset')
            ->assertSee('data-theme-custom-menu-stripe-toggle', false)
            ->assertSee('data-theme-custom-menu-stripe-preset', false);
    }

    public function test_custom_menu_stripe_setting_is_available_for_relabelled_assimilated_theme(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = $this->assimilatedTheme();
        $theme->update(['label' => 'Assimilated']);

        $this->assertTrue(app(ThemeService::class)->hasCustomMenuStripePreset($theme->key));

        $this->actingAs($admin)
            ->get(route('admin.themes.edit', $theme))
            ->assertOk()
            ->assertSee('Custom Menu Stripe')
            ->assertSee('Custom Menu Stripe Preset')
            ->assertSee('data-theme-custom-menu-stripe-toggle', false);
    }

    public function test_widget_glow_setting_is_visible_for_romulus(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = ThemeDefinition::query()->where('key', 'romulus')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.themes.edit', $theme))
            ->assertOk()
            ->assertSee('Widget Border Glow');
    }

    public function test_custom_menu_stripe_setting_is_available_for_assimilated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = $this->assimilatedTheme();

        $this->actingAs($admin)
            ->get(route('admin.themes.edit', $theme))
            ->assertOk()
            ->assertSee('Custom Menu Stripe')
            ->assertSeeText('custom CSS menu stripe treatment instead of the shared default stripe.')
            ->assertSee('Custom Menu Stripe Preset')
            ->assertSee('value="assimilated"', false)
            ->assertSee('data-theme-custom-menu-stripe-toggle', false)
            ->assertSee('data-theme-custom-menu-stripe-preset', false);
    }

    public function test_admin_can_update_theme_definition(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = $this->assimilatedTheme();
        $asset = ThemeBackgroundAsset::create([
            'asset_key' => 'test-theme-asset',
            'label' => 'Test Theme Asset',
            'theme_definition_uuid_v7' => $theme->uuid_v7,
            'fit' => 'cover',
            'position_x_percent' => 50,
            'position_y_percent' => 50,
            'opacity' => 0.6,
            'blend_mode' => 'normal',
            'repeat_mode' => 'no-repeat',
            'header_enabled' => true,
            'content_enabled' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.themes.update', $theme), [
            'label' => 'Edited Theme',
            'sort_order' => 123,
            'background_texture' => 'ion-mesh',
            'theme_background_asset_uuid_v7' => $asset->uuid_v7_text,
            'background_asset_width_percent' => '86',
            'background_asset_height_percent' => '92',
            'background_asset_position_x_percent' => '18',
            'background_asset_position_y_percent' => '24',
            'background_asset_opacity' => '55',
            'is_active' => '1',
            'custom_menu_stripe_enabled' => '1',
            'custom_menu_stripe_preset' => 'assimilated',
            'tokens' => array_merge($theme->tokens ?? [], [
                'page-bg' => '#112233',
                'header-bg' => '#223344',
                'box-radius' => '18px',
                'widget-glow' => '#44ffaa',
            ]),
        ]);

        $response->assertRedirect(route('admin.themes.edit', $theme));

        $theme->refresh();

        $this->assertSame('Edited Theme', $theme->label);
        $this->assertSame(123, $theme->sort_order);
        $this->assertSame('ion-mesh', $theme->background_texture);
        $this->assertTrue($theme->is_active);
        $this->assertSame('#112233', $theme->tokens['page-bg'] ?? null);
        $this->assertSame('#223344', $theme->tokens['header-bg'] ?? null);
        $this->assertSame('18px', $theme->tokens['box-radius'] ?? null);
        $this->assertSame('#44ffaa', $theme->tokens['widget-glow'] ?? null);
        $this->assertSame('1', $theme->tokens[ThemeService::CUSTOM_MENU_STRIPE_ENABLED_TOKEN] ?? null);
        $this->assertSame('assimilated', $theme->tokens[ThemeService::CUSTOM_MENU_STRIPE_PRESET_TOKEN] ?? null);
        $this->assertSame($asset->uuid_v7_text, $theme->backgroundAsset?->uuid_v7_text);
        $this->assertSame('86.00', (string) $asset->fresh()->width_percent);
        $this->assertSame('92.00', (string) $asset->fresh()->height_percent);
        $this->assertSame('18.00', (string) $asset->fresh()->position_x_percent);
        $this->assertSame('24.00', (string) $asset->fresh()->position_y_percent);
        $this->assertSame('0.550', (string) $asset->fresh()->opacity);
    }

    public function test_custom_menu_stripe_toggle_persists_selected_preset_for_non_assimilated_themes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = ThemeDefinition::query()->where('key', 'light')->firstOrFail();

        $response = $this->actingAs($admin)->put(route('admin.themes.update', $theme), [
            'label' => $theme->label,
            'sort_order' => $theme->sort_order,
            'background_texture' => $theme->background_texture,
            'theme_background_asset_uuid_v7' => '',
            'background_asset_width_percent' => '',
            'background_asset_height_percent' => '',
            'background_asset_position_x_percent' => '',
            'background_asset_position_y_percent' => '',
            'background_asset_opacity' => '',
            'is_active' => $theme->is_active ? '1' : '0',
            'custom_menu_stripe_enabled' => '1',
            'custom_menu_stripe_preset' => 'assimilated',
            'tokens' => array_merge($theme->tokens ?? [], [
                'page-bg' => '#ffffff',
                'header-bg' => '#eeeeee',
                'box-radius' => '10px',
                'menu-stripe-bg' => '#dddddd',
                'menu-stripe-edge' => '#bbbbbb',
            ]),
        ]);

        $response->assertRedirect(route('admin.themes.edit', $theme));

        $theme->refresh();

        $this->assertSame('1', $theme->tokens[ThemeService::CUSTOM_MENU_STRIPE_ENABLED_TOKEN] ?? null);
        $this->assertSame('assimilated', $theme->tokens[ThemeService::CUSTOM_MENU_STRIPE_PRESET_TOKEN] ?? null);
    }

    public function test_theme_editor_lists_themes_in_alphabetical_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $themes = ThemeDefinition::query()->orderBy('id')->take(3)->get();

        $themes[0]->update(['label' => 'Zulu Theme', 'sort_order' => 999]);
        $themes[1]->update(['label' => 'Alpha Theme', 'sort_order' => 1]);
        $themes[2]->update(['label' => 'Mu Theme', 'sort_order' => 500]);

        $this->actingAs($admin)
            ->get(route('admin.themes'))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Theme', 'Mu Theme', 'Zulu Theme']);
    }

    public function test_admin_can_upload_theme_background_asset_and_assign_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = ThemeDefinition::query()->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.themes.background-assets.store', $theme), [
            'asset_label' => 'New Theme Background',
            'asset_key' => 'new-theme-background',
            'assign_uploaded_asset' => '1',
            'background_upload' => UploadedFile::fake()->image('background.png', 1600, 900),
        ]);

        $response->assertRedirect(route('admin.themes.edit', $theme));

        $theme->refresh();
        $asset = ThemeBackgroundAsset::query()->where('asset_key', 'new-theme-background')->first();

        $this->assertNotNull($asset);
        $this->assertSame('New Theme Background', $asset->label);
        $this->assertNotNull($asset->image_uuid_v7);
        $this->assertNotNull($asset->image);
        $this->assertSame($asset->uuid_v7_text, $theme->backgroundAsset?->uuid_v7_text);
        $this->assertSame('100.00', (string) $asset->width_percent);
        $this->assertSame('100.00', (string) $asset->height_percent);
    }

    public function test_theme_service_rebuilds_cached_theme_css_after_theme_update(): void
    {
        Cache::flush();

        $theme = $this->assimilatedTheme();
        $service = app(ThemeService::class);

        $initialCss = $service->themeVariablesCss();

        $tokens = is_array($theme->tokens) ? $theme->tokens : [];
        $tokens['page-bg'] = '#102938';
        $tokens[ThemeService::CUSTOM_MENU_STRIPE_ENABLED_TOKEN] = '1';

        $theme->update(['tokens' => $tokens]);

        $updatedCss = $service->themeVariablesCss();

        $this->assertNotSame($initialCss, $updatedCss);
        $this->assertStringContainsString('--page-bg: #102938;', $updatedCss);
        $this->assertStringContainsString('--menu-stripe-surface: var(--menu-stripe-custom-surface, var(--menu-stripe-default-surface));', $updatedCss);
    }

    private function assimilatedTheme(): ThemeDefinition
    {
        $theme = ThemeDefinition::query()->firstOrCreate(
            ['key' => 'assimilated'],
            [
                'label' => 'Assimilated',
                'background_texture' => 'matte-carbon',
                'tokens' => [],
                'sort_order' => 75,
                'is_active' => true,
            ]
        );
        $tokens = is_array($theme->tokens) ? $theme->tokens : [];
        $tokens['page-bg'] = $tokens['page-bg'] ?? '#111111';
        $tokens['header-bg'] = $tokens['header-bg'] ?? '#0d2a1d';
        $tokens['widget-glow'] = $tokens['widget-glow'] ?? '#44ffaa';
        $tokens['menu-stripe-bg'] = $tokens['menu-stripe-bg'] ?? '#0d2a1d';
        $tokens['menu-stripe-edge'] = $tokens['menu-stripe-edge'] ?? '#57d29e';
        $tokens['box-radius'] = $tokens['box-radius'] ?? '10px';
        $theme->update([
            'label' => 'Assimilated',
            'background_texture' => $theme->background_texture ?? 'matte-carbon',
            'tokens' => $tokens,
            'sort_order' => $theme->sort_order ?? 75,
            'is_active' => true,
        ]);

        return $theme->fresh();
    }

    public function test_fallback_theme_image_urls_use_configured_asset_version(): void
    {
        config()->set('app.asset_version', 'build-20260325');

        $url = app(ThemeService::class)->themeImageUrlFor('bluehour-atlas', ThemeImage::VARIANT_ICON_256);

        $this->assertStringContainsString('images/bluehour_atlas_icon/bluehour_atlas_256.png', $url);
        $this->assertStringContainsString('?v=build-20260325', $url);
    }

    public function test_admin_can_save_background_image_preset_from_selected_asset(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = ThemeDefinition::query()->firstOrFail();
        $image = Image::create([
            'owner_user_id' => $admin->id,
            'original_filename' => 'preset-source.png',
            'stored_filename' => 'preset-source.png',
            'mime_type' => 'image/png',
            'width' => 1600,
            'height' => 900,
            'filesize_bytes' => 120000,
            'checksum' => str_repeat('d', 64),
            'original_blob' => 'preset-source-bytes',
            'metadata_json' => [],
        ]);
        $asset = ThemeBackgroundAsset::create([
            'asset_key' => 'source-preset',
            'label' => 'Source Preset',
            'image_id' => $image->id,
            'image_uuid_v7' => $image->uuid_v7,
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

        $response = $this->actingAs($admin)->post(route('admin.themes.background-presets.store', $theme), [
            'preset_label' => 'Panoramic Left',
            'source_background_asset_uuid_v7' => $asset->uuid_v7_text,
            'preset_width_percent' => '86',
            'preset_height_percent' => '92',
            'preset_position_x_percent' => '18',
            'preset_position_y_percent' => '24',
            'preset_opacity' => '55',
        ]);

        $response->assertRedirect(route('admin.themes.edit', $theme));

        $theme->refresh();
        $preset = ThemeBackgroundAsset::query()->where('label', 'Panoramic Left')->first();

        $this->assertNotNull($preset);
        $this->assertSame($image->uuid_v7, $preset->image_uuid_v7);
        $this->assertSame('86.00', (string) $preset->width_percent);
        $this->assertSame('92.00', (string) $preset->height_percent);
        $this->assertSame('18.00', (string) $preset->position_x_percent);
        $this->assertSame('24.00', (string) $preset->position_y_percent);
        $this->assertSame('0.550', (string) $preset->opacity);
        $this->assertSame($preset->uuid_v7_text, $theme->backgroundAsset?->uuid_v7_text);
    }

    public function test_admin_can_delete_a_theme_background_image(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = ThemeDefinition::query()->firstOrFail();
        $asset = ThemeBackgroundAsset::create([
            'asset_key' => 'delete-me',
            'label' => 'Delete Me',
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

        $theme->update([
            'theme_background_asset_id' => $asset->id,
            'theme_background_asset_uuid_v7' => $asset->uuid_v7,
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('admin.themes.background-assets.destroy', [$theme, $asset]))
            ->assertOk()
            ->assertJson(['deleted' => true]);

        $theme->refresh();

        $this->assertNull($theme->theme_background_asset_id);
        $this->assertNull($theme->theme_background_asset_uuid_v7);
        $this->assertDatabaseMissing('theme_background_assets', ['id' => $asset->id]);
    }

    public function test_admin_can_upload_theme_image_set_and_active_theme_uses_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $defaultThemeKey = app(ThemeService::class)->defaultThemeKey();
        $theme = ThemeDefinition::query()->where('key', $defaultThemeKey)->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.themes.image-set.store', $theme), [
            'theme_image_zip' => $this->themeImageSetZipUpload(),
        ]);

        $response->assertRedirect(route('admin.themes.edit', $theme));

        $themeImages = ThemeImage::query()
            ->where('theme_definition_uuid_v7', $theme->uuid_v7)
            ->get()
            ->keyBy('variant_key');

        $this->assertCount(count(ThemeImage::requiredVariantKeys()), $themeImages);
        $this->assertArrayHasKey(ThemeImage::VARIANT_FAVICON, $themeImages->all());
        $this->assertArrayHasKey(ThemeImage::VARIANT_ICON_256, $themeImages->all());

        $this->assertSame(
            app(ThemeService::class)->themeImageUrlFor($theme->key, ThemeImage::VARIANT_FAVICON),
            app(ThemeService::class)->faviconUrlFor($theme->key)
        );
        $this->assertSame(
            app(ThemeService::class)->themeImageUrlFor($theme->key, ThemeImage::VARIANT_ICON_256),
            app(ThemeService::class)->headerLogoUrlFor($theme->key)
        );

        $fallbackTheme = ThemeDefinition::query()
            ->where('key', '!=', $theme->key)
            ->orderBy('label')
            ->firstOrFail();

        $this->assertSame(
            app(ThemeService::class)->themeImageUrlFor($theme->key, ThemeImage::VARIANT_ICON_256),
            app(ThemeService::class)->headerLogoUrlFor($fallbackTheme->key)
        );
        $this->assertSame(
            app(ThemeService::class)->themeImageUrlFor($theme->key, ThemeImage::VARIANT_FAVICON),
            app(ThemeService::class)->faviconUrlFor($fallbackTheme->key)
        );

        $response = $this->actingAs($admin)->get(route('admin.themes.edit', $theme));

        $response->assertOk();
        $response->assertSee(route('theme.image', $themeImages[ThemeImage::VARIANT_ICON_256]), false);
    }

    public function test_theme_image_set_upload_reports_missing_required_images(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = ThemeDefinition::query()->firstOrFail();

        $response = $this->actingAs($admin)
            ->from(route('admin.themes.edit', $theme))
            ->post(route('admin.themes.image-set.store', $theme), [
                'theme_image_zip' => $this->themeImageSetZipUpload([ThemeImage::VARIANT_ICON_512]),
            ]);

        $response->assertRedirect(route('admin.themes.edit', $theme));
        $response->assertSessionHasErrors('theme_image_zip');
        $this->assertDatabaseCount('theme_images', 0);

        $this->actingAs($admin)
            ->followingRedirects()
            ->post(route('admin.themes.image-set.store', $theme), [
                'theme_image_zip' => $this->themeImageSetZipUpload([ThemeImage::VARIANT_ICON_512]),
            ])
            ->assertSee('512x512 image');
    }

    private function themeImageSetZipUpload(array $skipVariantKeys = []): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'theme-image-set');
        if ($path === false) {
            throw new \RuntimeException('Unable to create a temporary zip file for testing.');
        }

        $zipPath = $path.'.zip';
        rename($path, $zipPath);

        $this->beforeApplicationDestroyed(static function () use ($zipPath): void {
            @unlink($zipPath);
        });

        $zip = new ZipArchive();
        $result = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($result !== true) {
            throw new \RuntimeException('Unable to open a temporary zip file for testing.');
        }

        foreach (ThemeImage::variantDefinitions() as $variantKey => $variant) {
            if (in_array($variantKey, $skipVariantKeys, true)) {
                continue;
            }

            if ($variantKey === ThemeImage::VARIANT_FAVICON) {
                $zip->addFromString('favicon.ico', 'theme-favicon');
                continue;
            }

            $zip->addFromString(
                $variant['label'].'.png',
                $this->pngBytes((int) $variant['width'], (int) $variant['height'])
            );
        }

        $zip->close();

        return new UploadedFile($zipPath, 'theme-image-set.zip', 'application/zip', null, true);
    }

    private function pngBytes(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            throw new \RuntimeException('Unable to create a test image.');
        }

        $background = imagecolorallocate($image, 56, 88, 124);
        $highlight = imagecolorallocate($image, 220, 228, 240);
        imagefill($image, 0, 0, $background);
        imageline($image, 0, 0, $width - 1, $height - 1, $highlight);
        imageline($image, $width - 1, 0, 0, $height - 1, $highlight);

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        if (! is_string($png) || $png === '') {
            throw new \RuntimeException('Unable to encode a test image.');
        }

        return $png;
    }
}
