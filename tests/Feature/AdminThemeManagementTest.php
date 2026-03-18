<?php

namespace Tests\Feature;

use App\Models\ThemeBackgroundAsset;
use App\Models\ThemeDefinition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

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
            ->assertSeeInOrder(['Preview', 'Theme Settings', 'Background Texture', 'Theme Colors', 'Background Asset'])
            ->assertSee('Theme Name')
            ->assertSee('Used for primary buttons and highlighted actions.')
            ->assertSee('Primary Action')
            ->assertSee('Background Texture')
            ->assertSee('theme-editor-live-preview-logo', false)
            ->assertSee('theme-editor-live-preview-photo-card--seven', false)
            ->assertSee('data-theme-preview-tooltip-box', false)
            ->assertSee('data-theme-token-picker', false)
            ->assertSee('box-radius')
            ->assertSee('data-theme-reset-button', false)
            ->assertSee('data-theme-save-button', false)
            ->assertSee('data-theme-cancel-button', false)
            ->assertSee('disabled', false);
    }

    public function test_admin_can_update_theme_definition(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $theme = ThemeDefinition::query()->firstOrFail();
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
            'is_active' => '1',
            'tokens' => array_merge($theme->tokens ?? [], [
                'page-bg' => '#112233',
                'header-bg' => '#223344',
                'box-radius' => '18px',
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
        $this->assertSame($asset->uuid_v7_text, $theme->backgroundAsset?->uuid_v7_text);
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
    }
}
