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
            'display_name' => 'Person',
            'theme_preference' => 'dark',
            'avatar_source' => 'gravatar',
            'gravatar_email' => 'person@example.com',
            'gravatar_url' => 'https://secure.gravatar.com/avatar/photo-2.jpg',
        ]);

        $response->assertRedirect(route('account.edit'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'display_name' => 'Person',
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
            'display_name' => $user->display_name,
            'theme_preference' => 'light',
            'avatar_source' => 'upload',
            'avatar_upload' => UploadedFile::fake()->image('avatar.jpg', 320, 320),
        ]);

        $response->assertRedirect(route('account.edit'));

        $user->refresh();
        $this->assertSame('upload', $user->avatar_source);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('local')->assertExists($user->avatar_path);

        $avatarResponse = $this->get(route('users.avatar', ['user' => $user]));
        $avatarResponse->assertOk();
    }
}
