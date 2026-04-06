<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\ThemeBackgroundAsset;
use App\Models\ThemeDefinition;
use App\Models\ThemeImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_logged_in_user_can_update_theme_from_navbar(): void
    {
        $darkTheme = ThemeDefinition::query()->where('key', 'dark')->firstOrFail();
        $user = User::factory()->create([
            'theme_preference' => 'light',
        ]);

        $response = $this->actingAs($user)
            ->from(route('home'))
            ->put(route('account.theme'), [
                'theme_preference' => 'dark',
            ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('status', 'Applied '.$darkTheme->label.'.');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'theme_preference' => 'dark',
        ]);
        $this->assertSame($darkTheme->uuid_v7_text, $user->fresh()->preferredThemeUuid());
    }

    public function test_logged_in_user_can_update_theme_from_account_page_without_redirect(): void
    {
        $frontierTheme = ThemeDefinition::query()->where('key', 'the-final-frontier')->firstOrFail();
        $user = User::factory()->create([
            'theme_preference' => 'light',
        ]);

        $response = $this->actingAs($user)
            ->putJson(route('account.theme'), [
                'theme_preference' => 'the-final-frontier',
            ]);

        $response->assertOk();
        $response->assertJson([
            'saved' => true,
            'theme_key' => 'the-final-frontier',
            'theme_uuid_v7' => $frontierTheme->uuid_v7_text,
            'theme_label' => $frontierTheme->label,
        ]);
        $response->assertJsonPath('theme_preference', $frontierTheme->uuid_v7_text);
        $response->assertJsonPath('theme_assets.header_logo_url', app(\App\Services\ThemeService::class)->headerLogoUrlFor('the-final-frontier'));
        $response->assertJsonPath('theme_assets.favicon_url', app(\App\Services\ThemeService::class)->faviconUrlFor('the-final-frontier'));
        $this->assertStringContainsString('?v=', (string) $response->json('theme_assets.header_logo_url'));
        $this->assertStringContainsString('?v=', (string) $response->json('theme_assets.favicon_url'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'theme_preference' => 'the-final-frontier',
        ]);
        $this->assertSame($frontierTheme->uuid_v7_text, $user->fresh()->preferredThemeUuid());
    }

    public function test_theme_update_json_returns_uploaded_theme_image_set_urls_when_present(): void
    {
        $theme = ThemeDefinition::query()->where('key', 'the-final-frontier')->firstOrFail();
        $user = User::factory()->create([
            'theme_preference' => 'light',
        ]);

        $favicon = ThemeImage::create([
            'theme_definition_uuid_v7' => $theme->uuid_v7,
            'variant_key' => ThemeImage::VARIANT_FAVICON,
            'filename' => 'frontier.ico',
            'mime_type' => 'image/x-icon',
            'width' => null,
            'height' => null,
            'filesize_bytes' => 12,
            'binary_blob' => 'frontier-favicon',
            'is_active' => true,
        ]);
        $logo = ThemeImage::create([
            'theme_definition_uuid_v7' => $theme->uuid_v7,
            'variant_key' => ThemeImage::VARIANT_ICON_256,
            'filename' => 'frontier-256.png',
            'mime_type' => 'image/png',
            'width' => 256,
            'height' => 256,
            'filesize_bytes' => 128,
            'binary_blob' => 'frontier-logo',
            'is_active' => true,
        ]);
        ThemeImage::create([
            'theme_definition_uuid_v7' => $theme->uuid_v7,
            'variant_key' => ThemeImage::VARIANT_ICON_32,
            'filename' => 'frontier-32.png',
            'mime_type' => 'image/png',
            'width' => 32,
            'height' => 32,
            'filesize_bytes' => 64,
            'binary_blob' => 'frontier-32',
            'is_active' => true,
        ]);
        ThemeImage::create([
            'theme_definition_uuid_v7' => $theme->uuid_v7,
            'variant_key' => ThemeImage::VARIANT_ICON_180,
            'filename' => 'frontier-180.png',
            'mime_type' => 'image/png',
            'width' => 180,
            'height' => 180,
            'filesize_bytes' => 96,
            'binary_blob' => 'frontier-180',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->putJson(route('account.theme'), [
                'theme_preference' => 'the-final-frontier',
            ]);

        $response->assertOk();
        $response->assertJsonPath('theme_assets.favicon_url', app(\App\Services\ThemeService::class)->faviconUrlFor('the-final-frontier'));
        $response->assertJsonPath('theme_assets.header_logo_url', app(\App\Services\ThemeService::class)->headerLogoUrlFor('the-final-frontier'));
        $this->assertStringContainsString('?v=', (string) $response->json('theme_assets.favicon_url'));
        $this->assertStringContainsString('?v=', (string) $response->json('theme_assets.header_logo_url'));
    }

    public function test_theme_image_response_uses_long_lived_browser_cache_headers(): void
    {
        $theme = ThemeDefinition::query()->where('key', 'dark')->firstOrFail();
        $themeImage = ThemeImage::create([
            'theme_definition_uuid_v7' => $theme->uuid_v7,
            'variant_key' => ThemeImage::VARIANT_ICON_256,
            'filename' => 'dark-256.png',
            'mime_type' => 'image/png',
            'width' => 256,
            'height' => 256,
            'filesize_bytes' => 128,
            'binary_blob' => 'cached-theme-logo',
            'is_active' => true,
        ]);

        $url = app(\App\Services\ThemeService::class)->headerLogoUrlFor('dark');

        $response = $this->get($url);

        $response->assertOk();
        $this->assertSame('immutable, max-age=31536000, public', $response->headers->get('Cache-Control'));
        $this->assertNotNull($response->headers->get('ETag'));

        $this->withHeaders([
            'If-None-Match' => (string) $response->headers->get('ETag'),
        ])->get($url)->assertStatus(304);
    }

    public function test_theme_background_image_response_uses_versioned_private_cache_headers(): void
    {
        $user = User::factory()->create();
        $theme = ThemeDefinition::query()->where('key', 'dark')->firstOrFail();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'owner_user_uuid_v7' => $user->uuid_v7,
            'original_filename' => 'romulus-bg.png',
            'stored_filename' => 'romulus-bg.png',
            'mime_type' => 'image/png',
            'width' => 1600,
            'height' => 900,
            'filesize_bytes' => 120000,
            'checksum' => str_repeat('a', 64),
            'original_blob' => 'theme-background-binary',
            'metadata_json' => [],
        ]);
        $asset = ThemeBackgroundAsset::create([
            'asset_key' => 'romulus-bg',
            'label' => 'Romulus Background',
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

        $url = route('theme.background-image', [
            'asset' => $asset,
            'v' => $asset->updated_at?->timestamp.'-'.$image->updated_at?->timestamp.'-'.$image->id,
        ]);

        $response = $this->actingAs($user)->get($url);

        $response->assertOk();
        $this->assertSame('immutable, max-age=31536000, private', $response->headers->get('Cache-Control'));
        $this->assertNotNull($response->headers->get('ETag'));
    }

    public function test_account_settings_page_shows_disabled_apply_button(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('account.edit'));

        $response->assertOk();
        $response->assertSee('>Apply</button>', false);
        $response->assertSee('data-account-save-button', false);
        $response->assertSee('disabled', false);
        $response->assertDontSee('Save Settings');
    }

    public function test_account_settings_page_shows_archive_stats_bar(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('account.edit'));

        $response->assertOk();
        $response->assertSee('Last Login');
        $response->assertSee('Archives');
        $response->assertSee('Images');
        $response->assertSee('>Apply</button>', false);
        $response->assertSee('Logout');
    }

    public function test_account_settings_page_shows_inactivity_timeout_field(): void
    {
        $user = User::factory()->create([
            'inactivity_timeout_minutes' => 45,
        ]);

        $response = $this->actingAs($user)->get(route('account.edit'));

        $response->assertOk();
        $response->assertSee('Automatic Logout After Inactivity (Minutes)');
        $response->assertSee('name="inactivity_timeout_minutes"', false);
        $response->assertSee('value="45"', false);
    }

    public function test_user_can_update_inactivity_timeout_minutes(): void
    {
        $user = User::factory()->create([
            'first_name' => 'User',
            'last_name' => 'Example',
            'display_name' => 'User Example',
            'inactivity_timeout_minutes' => 120,
        ]);

        $response = $this->actingAs($user)->put(route('account.update'), [
            'title' => null,
            'first_name' => 'User',
            'last_name' => 'Example',
            'email' => $user->email,
            'inactivity_timeout_minutes' => 25,
            'theme_preference' => 'light',
            'avatar_source' => 'none',
            'background_source' => 'none',
        ]);

        $response->assertRedirect(route('account.edit'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'inactivity_timeout_minutes' => 25,
        ]);
        $this->assertSame(25, session('auth.inactivity_timeout_minutes'));
    }

    public function test_account_settings_page_lists_database_backed_themes_including_qonos_and_romulus(): void
    {
        $user = User::factory()->create([
            'theme_preference' => 'qonos',
        ]);

        $response = $this->actingAs($user)->get(route('account.edit'));

        $response->assertOk();
        $response->assertSee("Qo'noS");
        $response->assertSee('Federation Slate');
        $response->assertSee('Romulus');
        $this->assertDatabaseHas('theme_definitions', [
            'key' => 'qonos',
            'label' => "Qo'noS",
        ]);
        $this->assertDatabaseHas('theme_definitions', [
            'key' => 'romulus',
            'label' => 'Romulus',
        ]);
    }

    public function test_account_settings_theme_dropdown_is_sorted_alphabetically_by_label(): void
    {
        $user = User::factory()->create([
            'theme_preference' => 'qonos',
        ]);

        $response = $this->actingAs($user)->get(route('account.edit'));

        $response->assertOk();

        preg_match('/<select[^>]*name="theme_preference"[^>]*>(.*?)<\\/select>/s', $response->getContent(), $selectMatch);
        $this->assertNotEmpty($selectMatch[1] ?? null);

        preg_match_all('/<option\\b[^>]*>(.*?)<\\/option>/s', $selectMatch[1], $optionMatches);
        $optionLabels = array_map(
            fn (string $label): string => trim(html_entity_decode(strip_tags($label), ENT_QUOTES | ENT_HTML5)),
            $optionMatches[1] ?? []
        );

        $expectedOrder = $optionLabels;
        usort($expectedOrder, fn (string $left, string $right): int => strcasecmp($left, $right));

        $this->assertSame($expectedOrder, $optionLabels);
    }

    public function test_user_can_select_a_gravatar_avatar_from_account_settings(): void
    {
        $user = User::factory()->create([
            'email' => 'person@example.com',
            'avatar_source' => 'none',
        ]);

        $hash = md5('person@example.com');
        Http::fake([
            "https://www.gravatar.com/{$hash}.json" => Http::response([
                'entry' => [[
                    'thumbnailUrl' => 'https://secure.gravatar.com/avatar/profile-thumb.jpg',
                    'photos' => [
                        ['value' => 'https://secure.gravatar.com/avatar/photo-1.jpg', 'type' => 'thumbnail'],
                        ['value' => 'https://secure.gravatar.com/avatar/photo-2.jpg', 'type' => 'thumbnail'],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($user)->put(route('account.update'), [
            'title' => 'Dr.',
            'first_name' => 'Person',
            'last_name' => 'Example',
            'email' => 'person@example.com',
            'theme_preference' => 'dark',
            'avatar_source' => 'gravatar',
            'gravatar_email' => 'person@example.com',
            'gravatar_url' => 'https://secure.gravatar.com/avatar/photo-2.jpg',
            'background_source' => 'none',
        ]);

        $response->assertRedirect(route('account.edit'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'display_name' => 'Person Example',
            'title' => 'Dr.',
            'first_name' => 'Person',
            'last_name' => 'Example',
            'email' => 'person@example.com',
            'theme_preference' => 'dark',
            'avatar_source' => 'gravatar',
            'gravatar_email' => 'person@example.com',
            'gravatar_url' => 'https://secure.gravatar.com/avatar/photo-2.jpg',
        ]);
    }

    public function test_user_can_upload_an_avatar_image(): void
    {
        Storage::fake('local');

        $user = User::factory()->create([
            'avatar_source' => 'none',
        ]);

        $response = $this->actingAs($user)->put(route('account.update'), [
            'title' => null,
            'first_name' => (string) ($user->first_name ?: 'User'),
            'last_name' => (string) ($user->last_name ?: 'Example'),
            'email' => $user->email,
            'theme_preference' => 'light',
            'avatar_source' => 'upload',
            'avatar_upload' => UploadedFile::fake()->image('avatar.jpg', 320, 320),
            'background_source' => 'none',
        ]);

        $response->assertRedirect(route('account.edit'));

        $user->refresh();
        $this->assertSame('upload', $user->avatar_source);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('local')->assertExists($user->avatar_path);

        $avatarResponse = $this->get(route('users.avatar', ['user' => $user]));
        $avatarResponse->assertOk();
    }

    public function test_changing_email_logs_user_out_and_requires_new_login(): void
    {
        $user = User::factory()->create([
            'email' => 'old@example.com',
            'first_name' => 'Old',
            'last_name' => 'Name',
            'display_name' => 'Old Name',
        ]);

        $response = $this->actingAs($user)->put(route('account.update'), [
            'title' => 'Mr.',
            'first_name' => 'Old',
            'last_name' => 'Name',
            'email' => 'new@example.com',
            'theme_preference' => 'light',
            'avatar_source' => 'none',
            'background_source' => 'none',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'new@example.com',
        ]);
    }

    public function test_user_can_select_an_accessible_site_image_as_background(): void
    {
        $user = User::factory()->create([
            'avatar_source' => 'none',
        ]);
        $gallery = Gallery::create([
            'title' => 'Background Choices',
            'slug' => 'background-choices',
            'description' => 'Background image selector test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'background.jpg',
            'stored_filename' => 'background-original.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1600,
            'height' => 900,
            'filesize_bytes' => 120000,
            'checksum' => str_repeat('a', 64),
            'original_blob' => 'background-original-bytes',
            'metadata_json' => [],
        ]);
        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'thumb',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'background-thumb.jpg',
            'width' => 400,
            'height' => 300,
            'filesize_bytes' => 12345,
            'binary_blob' => 'background-thumb-bytes',
        ]);
        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'display',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'background-display.jpg',
            'width' => 1400,
            'height' => 900,
            'filesize_bytes' => 45678,
            'binary_blob' => 'background-display-bytes',
        ]);
        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($user)->put(route('account.update'), [
            'title' => null,
            'first_name' => (string) ($user->first_name ?: 'User'),
            'last_name' => (string) ($user->last_name ?: 'Example'),
            'email' => $user->email,
            'theme_preference' => 'light',
            'avatar_source' => 'none',
            'background_source' => 'image',
            'background_image_id' => $image->id,
        ]);

        $response->assertRedirect(route('account.edit'));

        $user->refresh();
        $this->assertSame($image->id, $user->background_image_id);
        $this->assertNull($user->background_texture_slug);
        $this->assertNull($user->background_image_path);

        $backgroundResponse = $this->actingAs($user)->get(route('account.background-image'));
        $backgroundResponse->assertOk();
        $backgroundResponse->assertContent('background-display-bytes');
    }

    public function test_user_can_select_background_texture_and_clear_uploaded_background_image(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('backgrounds/existing-bg.jpg', 'background-bytes');

        $user = User::factory()->create([
            'avatar_source' => 'none',
            'background_image_path' => 'backgrounds/existing-bg.jpg',
        ]);

        $response = $this->actingAs($user)->put(route('account.update'), [
            'title' => null,
            'first_name' => (string) ($user->first_name ?: 'User'),
            'last_name' => (string) ($user->last_name ?: 'Example'),
            'email' => $user->email,
            'theme_preference' => 'light',
            'avatar_source' => 'none',
            'background_source' => 'texture',
            'background_texture_slug' => 'star-chart-grid',
        ]);

        $response->assertRedirect(route('account.edit'));

        $user->refresh();
        $this->assertSame('star-chart-grid', $user->background_texture_slug);
        $this->assertNull($user->background_image_path);
        Storage::disk('local')->assertMissing('backgrounds/existing-bg.jpg');
    }

    public function test_png_background_image_uses_original_blob_to_preserve_transparency(): void
    {
        $user = User::factory()->create([
            'avatar_source' => 'none',
        ]);
        $gallery = Gallery::create([
            'title' => 'Transparent Background Choices',
            'slug' => 'transparent-background-choices',
            'description' => 'Transparent background image selector test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'background.png',
            'stored_filename' => 'background-original.png',
            'mime_type' => 'image/png',
            'width' => 1600,
            'height' => 900,
            'filesize_bytes' => 120000,
            'checksum' => str_repeat('b', 64),
            'original_blob' => 'background-original-png-bytes',
            'metadata_json' => [],
        ]);
        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'display',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'background-display.jpg',
            'width' => 1400,
            'height' => 900,
            'filesize_bytes' => 45678,
            'binary_blob' => 'background-flattened-display-bytes',
        ]);
        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $this->actingAs($user)->put(route('account.update'), [
            'title' => null,
            'first_name' => (string) ($user->first_name ?: 'User'),
            'last_name' => (string) ($user->last_name ?: 'Example'),
            'email' => $user->email,
            'theme_preference' => 'light',
            'avatar_source' => 'none',
            'background_source' => 'image',
            'background_image_id' => $image->id,
        ])->assertRedirect(route('account.edit'));

        $backgroundResponse = $this->actingAs($user)->get(route('account.background-image'));
        $backgroundResponse->assertOk();
        $backgroundResponse->assertHeader('Content-Type', 'image/png');
        $backgroundResponse->assertContent('background-original-png-bytes');
    }

    public function test_theme_background_image_uses_original_png_blob_to_preserve_transparency(): void
    {
        $user = User::factory()->create();
        $theme = ThemeDefinition::query()->where('key', 'qonos')->firstOrFail();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'theme-background.png',
            'stored_filename' => 'theme-background-original.png',
            'mime_type' => 'image/png',
            'width' => 1600,
            'height' => 900,
            'filesize_bytes' => 140000,
            'checksum' => str_repeat('c', 64),
            'original_blob' => 'theme-background-original-png-bytes',
            'metadata_json' => [],
        ]);
        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'display',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'theme-background-display.jpg',
            'width' => 1400,
            'height' => 900,
            'filesize_bytes' => 55678,
            'binary_blob' => 'theme-background-flattened-display-bytes',
        ]);
        $asset = ThemeBackgroundAsset::create([
            'asset_key' => 'transparent-theme-background',
            'label' => 'Transparent Theme Background',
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

        $response = $this->actingAs($user)->get(route('theme.background-image', $asset));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $response->assertContent('theme-background-original-png-bytes');
    }

    public function test_background_texture_can_be_updated_live_without_full_form_submit(): void
    {
        $user = User::factory()->create([
            'theme_preference' => 'the-final-frontier',
            'background_image_id' => null,
            'background_image_path' => null,
            'background_texture_slug' => null,
        ]);

        $response = $this->actingAs($user)->putJson(route('account.background.preference'), [
            'background_source' => 'texture',
            'background_texture_slug' => 'star-chart-grid',
        ]);

        $response->assertOk();
        $response->assertJson([
            'saved' => true,
            'background_source' => 'texture',
            'background_texture' => 'star-chart-grid',
            'theme_background_texture' => 'ion-mesh',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'background_texture_slug' => 'star-chart-grid',
            'background_image_id' => null,
        ]);
    }

    public function test_background_gallery_images_endpoint_returns_only_selected_archive_images(): void
    {
        $user = User::factory()->create();
        $galleryA = Gallery::create([
            'title' => 'Archive A',
            'slug' => 'archive-a',
            'description' => 'First archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $galleryB = Gallery::create([
            'title' => 'Archive B',
            'slug' => 'archive-b',
            'description' => 'Second archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $imageA = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'archive-a.jpg',
            'stored_filename' => 'archive-a-original.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1600,
            'height' => 900,
            'filesize_bytes' => 120000,
            'checksum' => str_repeat('b', 64),
            'original_blob' => 'archive-a-original',
            'metadata_json' => [],
        ]);
        $imageB = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'archive-b.jpg',
            'stored_filename' => 'archive-b-original.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1600,
            'height' => 900,
            'filesize_bytes' => 120000,
            'checksum' => str_repeat('c', 64),
            'original_blob' => 'archive-b-original',
            'metadata_json' => [],
        ]);

        foreach ([[$imageA, 'a'], [$imageB, 'b']] as [$image, $suffix]) {
            ImageVariant::create([
                'image_id' => $image->id,
                'variant_type' => 'thumb',
                'mime_type' => 'image/jpeg',
                'stored_filename' => 'background-'.$suffix.'-thumb.jpg',
                'width' => 400,
                'height' => 300,
                'filesize_bytes' => 12345,
                'binary_blob' => 'background-'.$suffix.'-thumb',
            ]);
        }

        GalleryImage::create([
            'gallery_id' => $galleryA->id,
            'image_id' => $imageA->id,
            'sort_order' => 1,
        ]);
        GalleryImage::create([
            'gallery_id' => $galleryB->id,
            'image_id' => $imageB->id,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($user)->getJson(route('account.background.gallery-images', [
            'gallery_id' => $galleryA->id,
        ]));

        $response->assertOk();
        $response->assertJson([
            'gallery_id' => $galleryA->id,
            'image_count' => 1,
        ]);
        $response->assertSee('archive-a.jpg', false);
        $response->assertDontSee('archive-b.jpg', false);
    }
}
