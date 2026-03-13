<?php

namespace Tests\Feature;

use App\Models\QuickUploadDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_sections(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Sign in to your account');
        $response->assertSee('Register for an account');
        $response->assertSee('Bluehour Atlas');
        $response->assertDontSee('Archive Updates');
        $response->assertDontSee('Recent Image Uploads');
        $response->assertDontSee('Quick Upload');
        $response->assertSee('Sign in to Bluehour Atlas');
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertDontSee('aria-label="Breadcrumb"', false);
        $response->assertDontSee('>The Archive<', false);
        $response->assertDontSee('>Images<', false);
    }

    public function test_authenticated_home_page_renders_dashboard_widgets(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('Archive Updates');
        $response->assertSee('Quick Upload');
        $response->assertSee('Recent Image Uploads');
        $response->assertSee('Open Archive Updates widget settings', false);
        $response->assertSee('Open Quick Upload widget settings', false);
        $response->assertSee('Open Recent Image Uploads widget settings', false);
        $response->assertSee('id="dashboard-cancel-toggle" hidden', false);
        $response->assertSee('data-quick-upload-apply disabled', false);
        $response->assertSee('data-quick-upload-cancel disabled', false);
        $response->assertDontSee('No image selected');
    }

    public function test_quick_upload_actions_are_enabled_when_staged_uploads_exist(): void
    {
        $user = User::factory()->create();

        QuickUploadDraft::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'staged.jpg',
            'stored_filename' => 'staged.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('a', 64),
            'original_blob' => 'draft-binary',
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertDontSee('data-quick-upload-apply disabled', false);
        $response->assertDontSee('data-quick-upload-cancel disabled', false);
    }

    public function test_quick_upload_browse_is_disabled_when_staged_queue_is_full(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 10) as $index) {
            QuickUploadDraft::create([
                'owner_user_id' => $user->id,
                'original_filename' => 'staged-'.$index.'.jpg',
                'stored_filename' => 'staged-'.$index.'.jpg',
                'mime_type' => 'image/jpeg',
                'width' => 800,
                'height' => 600,
                'filesize_bytes' => 12345 + $index,
                'checksum' => str_pad(dechex($index), 64, 'a'),
                'original_blob' => 'draft-binary-'.$index,
                'metadata_json' => [],
            ]);
        }

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('data-quick-upload-browse disabled', false);
        $response->assertSee('Apply or Cancel before uploading more.');
    }

    public function test_galleries_index_is_a_separate_page(): void
    {
        $response = $this->get(route('galleries.index'));

        $response->assertOk();
        $response->assertSee('The Archive');
        $response->assertSee('Last Login');
        $response->assertSee('Not signed in');
    }

    public function test_library_page_shows_archive_stats_bar_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('library.index'));

        $response->assertOk();
        $response->assertSee('Last Login');
        $response->assertSee('Archives');
        $response->assertSee('Images');
    }

    public function test_authenticated_user_can_save_homepage_widget_layout(): void
    {
        $user = User::factory()->create();

        $payload = [
            'layout' => [
                ['id' => 'archive_stats-1', 'type' => 'archive_stats', 'x' => 0, 'y' => 0, 'w' => 4, 'h' => 3],
                ['id' => 'gallery_updates-1', 'type' => 'gallery_updates', 'x' => 4, 'y' => 0, 'w' => 8, 'h' => 6],
                ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 0, 'y' => 6, 'w' => 4, 'h' => 4],
            ],
        ];

        $response = $this->actingAs($user)
            ->putJson(route('home.layout.update'), $payload);

        $response->assertOk();
        $response->assertJson(['saved' => true]);

        $user->refresh();
        $this->assertSame($payload['layout'], $user->homepage_widget_layout);
    }

    public function test_authenticated_user_can_fetch_dashboard_widget_markup(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->getJson(route('home.widget', ['type' => 'recent_uploads']));

        $response->assertOk();
        $response->assertJsonPath('type', 'recent_uploads');
        $this->assertIsString($response->json('html'));
    }
}
