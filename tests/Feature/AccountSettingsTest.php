<?php

namespace Tests\Feature;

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
        $user = User::factory()->create([
            'theme_preference' => 'light',
        ]);

        $response = $this->actingAs($user)
            ->from(route('home'))
            ->put(route('account.theme'), [
                'theme_preference' => 'dark',
            ]);

        $response->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'theme_preference' => 'dark',
        ]);
    }

    public function test_logged_in_user_can_update_theme_from_account_page_without_redirect(): void
    {
        $user = User::factory()->create([
            'theme_preference' => 'light',
        ]);

        $response = $this->actingAs($user)
            ->putJson(route('account.theme'), [
                'theme_preference' => 'the-federation-blue',
            ]);

        $response->assertOk();
        $response->assertJson([
            'saved' => true,
            'theme_preference' => 'the-federation-blue',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'theme_preference' => 'the-federation-blue',
        ]);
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

    public function test_user_can_upload_a_background_image(): void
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
            'avatar_source' => 'none',
            'background_source' => 'image',
            'background_image_upload' => UploadedFile::fake()->image('background.jpg', 1600, 900),
        ]);

        $response->assertRedirect(route('account.edit'));

        $user->refresh();
        $this->assertNotNull($user->background_image_path);
        $this->assertNull($user->background_texture_slug);
        Storage::disk('local')->assertExists($user->background_image_path);

        $backgroundResponse = $this->actingAs($user)->get(route('account.background-image'));
        $backgroundResponse->assertOk();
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
}
