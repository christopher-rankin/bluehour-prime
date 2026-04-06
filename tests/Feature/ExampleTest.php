<?php

namespace Tests\Feature;

use App\Models\DashboardLayout;
use App\Models\DashboardWorkspace;
use App\Models\HomeWidgetPreference;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\QuickUploadDraft;
use App\Models\ThemeBackgroundAsset;
use App\Models\User;
use App\Models\WidgetCardStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        $response->assertDontSee('My Recent Archive Updates');
        $response->assertDontSee('My Recent Image Uploads');
        $response->assertDontSee('Quick Upload');
        $response->assertSee('Sign in to Bluehour Atlas');
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertDontSee('aria-label="Breadcrumb"', false);
        $response->assertDontSee('>My Archives<', false);
        $response->assertDontSee('>Images<', false);
        $response->assertSee('<title>Home | Bluehour Atlas</title>', false);
    }

    public function test_guest_login_page_includes_csrf_refresh_login_form(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('data-refresh-csrf-on-submit="true"', false);
        $response->assertSee('data-csrf-refresh-url="'.route('csrf.token').'"', false);
        $response->assertSee(asset('js/guest-auth.js'), false);
    }

    public function test_guest_can_request_fresh_csrf_token(): void
    {
        $response = $this->getJson(route('csrf.token'));

        $response->assertOk();
        $response->assertJsonStructure(['csrf_token']);
        $this->assertSame(session()->token(), $response->json('csrf_token'));
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
    }

    public function test_authenticated_home_page_renders_dashboard_widgets(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('My Recent Archive Updates');
        $response->assertSee('Quick Upload');
        $response->assertSee('My Recent Image Uploads');
        $response->assertSee('Archive Viewer');
        $response->assertSee('My Archives');
        $response->assertSee('Edit Layout');
        $response->assertDontSee('Edit Page');
        $response->assertDontSee('Edit Homepage');
        $response->assertSee('Open My Recent Archive Updates widget settings', false);
        $response->assertDontSee('Open Quick Upload widget settings', false);
        $response->assertSee('Open My Recent Image Uploads widget settings', false);
        $response->assertSee('id="dashboard-cancel-toggle" hidden', false);
        $response->assertSee('data-widget-loading', false);
        $response->assertSee('<title>Home | Bluehour Atlas</title>', false);
    }

    public function test_authenticated_pages_include_session_timeout_configuration(): void
    {
        $user = User::factory()->create([
            'inactivity_timeout_minutes' => 33,
        ]);

        $response = $this->actingAs($user)->get(route('library.index'));

        $response->assertOk();
        $response->assertSee(asset('js/auth-session.js'), false);
        $response->assertSee('"timeoutMinutes":33', false);
        $response->assertSee(route('session.activity'), false);
        $response->assertSee(route('session.expired'), false);
    }

    public function test_authenticated_user_can_refresh_session_activity_timestamp(): void
    {
        $user = User::factory()->create([
            'inactivity_timeout_minutes' => 27,
        ]);

        $response = $this->actingAs($user)->postJson(route('session.activity'));

        $response->assertOk();
        $response->assertJson([
            'ok' => true,
            'timeout_minutes' => 27,
        ]);
        $this->assertIsInt(session('auth.last_activity_at'));
        $this->assertSame(27, session('auth.inactivity_timeout_minutes'));
    }

    public function test_expired_authenticated_session_redirects_to_login(): void
    {
        $user = User::factory()->create([
            'inactivity_timeout_minutes' => 1,
        ]);

        $response = $this->actingAs($user)
            ->withSession([
                'auth.last_activity_at' => now()->subMinutes(2)->timestamp,
            ])
            ->get(route('library.index'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_navigation_includes_dashboard_widgets_link_for_admins_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $adminResponse = $this->actingAs($admin)->get(route('home'));
        $adminResponse->assertOk();
        $adminResponse->assertSee('Dashboard Widgets');
        $adminResponse->assertSee(route('admin.widgets'), false);

        $userResponse = $this->actingAs($user)->get(route('home'));
        $userResponse->assertOk();
        $userResponse->assertDontSee('Dashboard Widgets');
        $userResponse->assertDontSee(route('admin.widgets'), false);
    }

    public function test_my_archives_page_title_appends_bluehour_atlas(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('galleries.index'));

        $response->assertOk();
        $response->assertSee('<title>My Archives | Bluehour Atlas</title>', false);
    }

    public function test_authenticated_my_archives_page_renders_dashboard_widgets(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('galleries.index'));

        $response->assertOk();
        $response->assertSee('Edit Layout');
        $response->assertSee('id="dashboard-grid"', false);
        $response->assertSee('data-page-id="my-archives"', false);
        $response->assertSee('data-widget-type="archive_browser"', false);
        $response->assertSee('value="archive_browser"', false);
        $response->assertSee('New Archive');
        $response->assertSee('Archive Browser');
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

        $pageResponse = $this->actingAs($user)->get('/');
        $widgetResponse = $this->actingAs($user)->getJson(route('home.widget', ['type' => 'quick_upload']));

        $pageResponse->assertOk();
        $pageResponse->assertSee('data-widget-loading', false);
        $widgetResponse->assertOk();
        $this->assertStringNotContainsString('data-quick-upload-apply disabled', (string) $widgetResponse->json('html'));
        $this->assertStringNotContainsString('data-quick-upload-cancel disabled', (string) $widgetResponse->json('html'));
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

        $pageResponse = $this->actingAs($user)->get('/');
        $widgetResponse = $this->actingAs($user)->getJson(route('home.widget', ['type' => 'quick_upload']));

        $pageResponse->assertOk();
        $pageResponse->assertSee('data-widget-loading', false);
        $widgetResponse->assertOk();
        $this->assertStringContainsString('data-quick-upload-browse disabled', (string) $widgetResponse->json('html'));
        $this->assertStringContainsString('Apply or Cancel before uploading more.', (string) $widgetResponse->json('html'));
    }

    public function test_galleries_index_is_a_separate_page(): void
    {
        $response = $this->get(route('galleries.index'));

        $response->assertOk();
        $response->assertSee('Public Archives');
        $response->assertSee('Last Login');
        $response->assertSee('Not signed in');
    }

    public function test_archives_index_groups_owned_shared_and_public_archives(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create();

        $ownedGallery = Gallery::create([
            'title' => 'Owned Archive',
            'slug' => 'owned-archive',
            'description' => 'Owned archive',
            'visibility' => 'restricted',
            'owner_user_id' => $viewer->id,
        ]);

        $sharedGallery = Gallery::create([
            'title' => 'Shared Archive',
            'slug' => 'shared-archive',
            'description' => 'Shared archive',
            'visibility' => 'restricted',
            'owner_user_id' => $owner->id,
        ]);

        $publicGallery = Gallery::create([
            'title' => 'Public Archive',
            'slug' => 'public-archive',
            'description' => 'Public archive',
            'visibility' => 'public',
            'owner_user_id' => $owner->id,
        ]);

        \App\Models\GalleryPermission::create([
            'gallery_id' => $sharedGallery->id,
            'user_id' => $viewer->id,
            'permission' => 'view',
        ]);

        $response = $this->actingAs($viewer)->get(route('galleries.index'));
        $widgetResponse = $this->actingAs($viewer)->getJson(route('galleries.widget', ['type' => 'archive_browser']));

        $response->assertOk();
        $response->assertSee('My Archives');
        $response->assertSee('data-widget-loading', false);
        $widgetResponse->assertOk();
        $this->assertStringContainsString('Shared Archives', (string) $widgetResponse->json('html'));
        $this->assertStringContainsString('Public Archives', (string) $widgetResponse->json('html'));
        $this->assertStringContainsString($ownedGallery->title, (string) $widgetResponse->json('html'));
        $this->assertStringContainsString($sharedGallery->title, (string) $widgetResponse->json('html'));
        $this->assertStringContainsString($publicGallery->title, (string) $widgetResponse->json('html'));
        $this->assertStringContainsString('By '.$owner->display_name, (string) $widgetResponse->json('html'));
    }

    public function test_library_page_shows_archive_stats_bar_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('library.index'));

        $response->assertOk();
        $response->assertSee('My Images');
        $response->assertSee('Last Login');
        $response->assertSee('Archives');
        $response->assertSee('Images');
        $response->assertSee('Empty Recycle Bin');
    }

    public function test_my_images_page_loads_with_active_workspace_when_database_cache_is_enabled(): void
    {
        config()->set('cache.default', 'database');

        $user = User::factory()->create();

        DashboardLayout::create([
            'user_uuid_v7' => $user->uuid_v7,
            'page_key' => 'my_images',
            'layout_json' => [],
        ]);

        DashboardWorkspace::create([
            'user_uuid_v7' => $user->uuid_v7,
            'page_key' => 'my_images',
            'name' => 'Saved View',
            'is_active' => true,
            'layout_json' => [
                ['id' => 'archive_selector-poc', 'type' => 'archive_selector', 'x' => 0, 'y' => 0, 'w' => 10, 'h' => 20],
                ['id' => 'my_images_grid-poc', 'type' => 'my_images_grid', 'x' => 10, 'y' => 0, 'w' => 20, 'h' => 20],
                ['id' => 'image_inspector-poc', 'type' => 'image_inspector', 'x' => 30, 'y' => 0, 'w' => 18, 'h' => 20],
            ],
            'widget_preferences_json' => [],
            'context_json' => [],
        ]);

        $response = $this->actingAs($user)->get(route('library.index'));

        $response->assertOk();
        $response->assertSee('My Images');
    }

    public function test_my_images_page_renders_dashboard_canvas_and_widgets(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('library.index'));

        $response->assertOk();
        $response->assertSee('Edit Layout');
        $response->assertSee('id="dashboard-grid"', false);
        $response->assertSee('data-page-id="my-images"', false);
        $response->assertSee('data-widget-type="my_images_grid"', false);
        $response->assertSee('data-widget-type="archive_selector"', false);
        $response->assertSee('data-widget-type="image_inspector"', false);
        $response->assertSee('data-widget-type="debug_shared_context"', false);
        $response->assertSee('data-widget-type="debug_recent_events"', false);
        $response->assertSee('data-widget-type="debug_registered_widgets"', false);
        $response->assertSee('value="archive_selector"', false);
        $response->assertSee('value="image_inspector"', false);
        $response->assertSee('value="my_images_grid"', false);
        $response->assertSee('data-archive-selector-search-clear', false);
        $response->assertSee('title="Clear current search"', false);
        $response->assertSee('data-archive-selector-search-open', false);
        $response->assertSee('data-archive-selector-maximize-toggle', false);
        $response->assertSee('data-image-grid-maximize-toggle', false);
        $response->assertSee('title="Maximize widget"', false);
        $response->assertSee('aria-label="Filter listed archives"', false);
        $response->assertSee('title="Filter listed archives"', false);
        $response->assertSee('title="Adjust widget settings"', false);
        $response->assertDontSee('>Search Archives<', false);
        $response->assertSee('Open Archive Selector widget settings', false);
        $response->assertSee('Open Image Selector widget settings', false);
        $response->assertSeeInOrder([
            'data-widget-type="archive_selector"',
            'data-archive-selector-search-open',
            'data-widget-settings-button',
        ], false);
        $response->assertSee('data-widget-loading', false);
        $response->assertSee('value="debug_shared_context"', false);
        $response->assertSee('value="debug_recent_events"', false);
        $response->assertSee('value="debug_registered_widgets"', false);
        $response->assertSee('Quick Upload');
        $response->assertSee('Recent Uploads');
        $response->assertDontSee('My Recent Image Uploads');
        $response->assertSee('dashboard-workspace-select', false);
        $response->assertSee('dashboard-workspace-save" data-workspace-edit-only hidden', false);
        $response->assertSee('dashboard-workspace-save-as" data-workspace-edit-only hidden', false);
        $response->assertSee('dashboard-workspace-reset" class="dashboard-reset-btn" data-workspace-edit-only hidden', false);
        $response->assertSee('data-workspace-view-mode-accessible="true"', false);
        $response->assertSee('dashboard-workspace-save-as-modal', false);
        $response->assertSee('dashboard-workspace-save-as-name', false);
    }

    public function test_user_can_save_my_images_workspace_snapshot(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('library.workspaces.store'), [
            'name' => 'Curation Workspace',
            'authored_width_px' => 1728,
            'layout' => [
                [
                    'id' => 'archive_selector-1',
                    'type' => 'archive_selector',
                    'x' => 0,
                    'y' => 0,
                    'w' => 16,
                    'h' => 20,
                    'grid_version' => 3,
                ],
                [
                    'id' => 'my_images_grid-1',
                    'type' => 'my_images_grid',
                    'x' => 16,
                    'y' => 0,
                    'w' => 32,
                    'h' => 40,
                    'grid_version' => 3,
                ],
                [
                    'id' => 'image_inspector-1',
                    'type' => 'image_inspector',
                    'x' => 0,
                    'y' => 20,
                    'w' => 16,
                    'h' => 20,
                    'grid_version' => 3,
                ],
            ],
            'widget_preferences' => [
                'my_images_grid-1' => [
                    'widget_id' => 'my_images_grid-1',
                    'widget_type' => 'my_images_grid',
                    'style_slug' => null,
                    'settings' => [
                        'show_shadow' => true,
                    ],
                ],
            ],
            'context' => [
                'selection' => [
                    'archiveId' => 42,
                    'imageId' => 84,
                    'imageIds' => [84],
                ],
                'search' => [
                    'text' => 'winter',
                    'archiveId' => 42,
                    'filters' => [
                        'filenameContains' => 'winter',
                        'tags' => ['favorite'],
                    ],
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('workspace.name', 'Curation Workspace');
        $response->assertJsonPath('workspace.is_active', true);
        $response->assertJsonPath('workspace.authored_width_px', 1728);
        $response->assertJsonPath('authored_width_px', 1728);
        $response->assertJsonPath('context.selection.archiveId', 42);
        $response->assertJsonPath('context.selection.imageId', 84);
        $response->assertJsonPath('context.search.text', 'winter');
        $response->assertJsonPath('context.search.filters.tags.0', 'favorite');

        $this->assertDatabaseHas('dashboard_workspaces', [
            'page_key' => 'my_images',
            'name' => 'Curation Workspace',
            'is_active' => true,
            'authored_width_px' => 1728,
        ]);
    }

    public function test_user_can_update_existing_my_images_workspace_snapshot(): void
    {
        $user = User::factory()->create();

        $workspace = DashboardWorkspace::create([
            'user_uuid_v7' => $user->uuid_v7,
            'page_key' => 'my_images',
            'name' => 'Review Desk',
            'is_active' => true,
            'layout_json' => [
                [
                    'id' => 'archive_selector-1',
                    'type' => 'archive_selector',
                    'x' => 0,
                    'y' => 0,
                    'w' => 16,
                    'h' => 20,
                    'grid_version' => 3,
                ],
            ],
            'widget_preferences_json' => [],
            'context_json' => [],
        ]);

        $response = $this->actingAs($user)->postJson(route('library.workspaces.store'), [
            'workspace_id' => $workspace->id,
            'name' => 'Ignored Name',
            'authored_width_px' => 1540,
            'layout' => [
                [
                    'id' => 'archive_selector-1',
                    'type' => 'archive_selector',
                    'x' => 0,
                    'y' => 0,
                    'w' => 16,
                    'h' => 20,
                    'grid_version' => 3,
                ],
                [
                    'id' => 'my_images_grid-1',
                    'type' => 'my_images_grid',
                    'x' => 16,
                    'y' => 0,
                    'w' => 32,
                    'h' => 58,
                    'grid_version' => 3,
                ],
            ],
            'widget_preferences' => [
                'my_images_grid-1' => [
                    'widget_id' => 'my_images_grid-1',
                    'widget_type' => 'my_images_grid',
                    'style_slug' => null,
                    'settings' => [
                        'show_shadow' => true,
                    ],
                ],
            ],
            'context' => [
                'selection' => [
                    'archiveId' => 7,
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('workspace.id', $workspace->id);
        $response->assertJsonPath('workspace.name', 'Review Desk');
        $response->assertJsonPath('workspace.authored_width_px', 1540);
        $response->assertJsonPath('authored_width_px', 1540);
        $response->assertJsonPath('context.selection.archiveId', 7);

        $this->assertDatabaseHas('dashboard_workspaces', [
            'id' => $workspace->id,
            'name' => 'Review Desk',
            'is_active' => true,
            'authored_width_px' => 1540,
        ]);
    }

    public function test_user_can_activate_saved_my_images_workspace(): void
    {
        $user = User::factory()->create();

        $workspace = DashboardWorkspace::create([
            'user_uuid_v7' => $user->uuid_v7,
            'page_key' => 'my_images',
            'name' => 'Review Desk',
            'is_active' => false,
            'authored_width_px' => 1664,
            'layout_json' => [
                [
                    'id' => 'archive_selector-1',
                    'type' => 'archive_selector',
                    'x' => 0,
                    'y' => 0,
                    'w' => 16,
                    'h' => 20,
                    'grid_version' => 3,
                ],
                [
                    'id' => 'my_images_grid-1',
                    'type' => 'my_images_grid',
                    'x' => 16,
                    'y' => 0,
                    'w' => 32,
                    'h' => 58,
                    'grid_version' => 3,
                ],
                [
                    'id' => 'image_inspector-1',
                    'type' => 'image_inspector',
                    'x' => 0,
                    'y' => 20,
                    'w' => 16,
                    'h' => 24,
                    'grid_version' => 3,
                ],
            ],
            'widget_preferences_json' => [
                'my_images_grid-1' => [
                    'widget_id' => 'my_images_grid-1',
                    'widget_type' => 'my_images_grid',
                    'style_slug' => null,
                    'settings' => [
                        'show_shadow' => true,
                    ],
                ],
            ],
            'context_json' => [
                'selection' => [
                    'archiveId' => 7,
                    'imageId' => 9,
                    'imageIds' => [9],
                ],
            ],
        ]);

        $response = $this->actingAs($user)->postJson(route('library.workspaces.activate', $workspace->id));

        $response->assertOk();
        $response->assertJsonPath('workspace.id', $workspace->id);
        $response->assertJsonPath('workspace.authored_width_px', 1664);
        $response->assertJsonPath('authored_width_px', 1664);
        $response->assertJsonPath('context.selection.archiveId', 7);
        $response->assertJsonPath('context.selection.imageId', 9);

        $this->assertDatabaseHas('dashboard_workspaces', [
            'id' => $workspace->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('dashboard_layouts', [
            'user_uuid_v7' => $user->uuid_v7,
            'page_key' => 'my_images',
            'authored_width_px' => 1664,
        ]);
        $this->assertDatabaseHas('home_widget_preferences', [
            'user_id' => $user->id,
            'page_key' => 'my_images',
            'widget_id' => 'my_images_grid-1',
        ]);
    }

    public function test_library_page_shows_recycle_bin_action_and_hover_recycle_control(): void
    {
        $user = User::factory()->create();
        Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'hover-delete.jpg',
            'stored_filename' => 'hover-delete.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('b', 64),
            'original_blob' => 'hover-delete-binary',
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->get(route('library.index'));

        $response->assertOk();
        $response->assertSee(route('library.recycle-bin'), false);
        $response->assertSee('button-with-glyph-icon', false);
        $response->assertSee('library-thumb-delete', false);
        $response->assertDontSee('Move this image to the Recycle Bin?', false);
    }

    public function test_recycle_bin_page_shows_empty_action_in_header(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('library.recycle-bin'));

        $response->assertOk();
        $response->assertSee('Image Recycle Bin');
        $response->assertSee('My Images');
        $response->assertSee('Empty');
    }

    public function test_system_images_are_hidden_from_my_images_and_shown_on_admin_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $regularImage = Image::create([
            'owner_user_id' => $admin->id,
            'original_filename' => 'regular-library-image.jpg',
            'stored_filename' => 'regular-library-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('4', 64),
            'original_blob' => 'regular-library-image-bytes',
            'metadata_json' => [],
        ]);

        $systemImage = Image::create([
            'owner_user_id' => $admin->id,
            'original_filename' => 'theme-background-image.png',
            'stored_filename' => 'theme-background-image.png',
            'mime_type' => 'image/png',
            'width' => 1600,
            'height' => 900,
            'filesize_bytes' => 23456,
            'checksum' => str_repeat('5', 64),
            'original_blob' => 'theme-background-image-bytes',
            'metadata_json' => [],
        ]);

        ThemeBackgroundAsset::create([
            'asset_key' => 'system-images-test-background',
            'label' => 'System Images Test Background',
            'image_id' => $systemImage->id,
            'image_uuid_v7' => $systemImage->uuid_v7,
        ]);

        $libraryResponse = $this->actingAs($admin)->get(route('library.index'));
        $libraryWidgetResponse = $this->actingAs($admin)->getJson(route('library.widget', ['type' => 'my_images_grid']));

        $libraryResponse->assertOk();
        $libraryResponse->assertSee('data-widget-loading', false);
        $libraryWidgetResponse->assertOk();
        $this->assertStringContainsString('regular-library-image.jpg', (string) $libraryWidgetResponse->json('html'));
        $this->assertStringNotContainsString('theme-background-image.png', (string) $libraryWidgetResponse->json('html'));
        $libraryResponse->assertDontSee('<button type="submit">System Images</button>', false);

        $systemImagesResponse = $this->actingAs($admin)->get(route('library.system-images'));

        $systemImagesResponse->assertOk();
        $systemImagesResponse->assertSee('System Images');
        $systemImagesResponse->assertSee('theme-background-image.png');
        $systemImagesResponse->assertDontSee('regular-library-image.jpg');
        $systemImagesResponse->assertSee('Used by 1 theme background preset');
        $systemImagesResponse->assertDontSee('<button type="submit">My Images</button>', false);
    }

    public function test_non_admin_cannot_access_system_images_page_and_button_is_hidden(): void
    {
        $user = User::factory()->create();

        $libraryResponse = $this->actingAs($user)->get(route('library.index'));

        $libraryResponse->assertOk();
        $libraryResponse->assertDontSee('System Images');

        $systemImagesResponse = $this->actingAs($user)->get(route('library.system-images'));

        $systemImagesResponse->assertForbidden();
    }

    public function test_admin_widget_page_uses_header_save_button_with_dirty_state_hooks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.widgets'));

        $response->assertOk();
        $response->assertSee('>Save</button>', false);
        $response->assertSee('id="admin-widget-availability-save"', false);
        $response->assertSee('form="admin-widget-availability-form"', false);
        $response->assertSee('Widget Settings');
        $response->assertSee('Page Availability');
        $response->assertSee('name="custom_titles[archive_updates]"', false);
        $response->assertSee('disabled', false);
        $response->assertDontSee('Save Widget Availability');
    }

    public function test_admin_can_save_custom_widget_title_and_it_is_used_site_wide(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $response = $this->actingAs($admin)->put(route('admin.widgets.update'), [
            'custom_titles' => [
                'archive_updates' => 'Archive Updates',
            ],
            'enabled_widgets' => [
                'home' => ['archive_updates', 'quick_upload', 'recent_uploads', 'archive_viewer', 'image_of_day', 'my_archives'],
                'my_archives' => ['archive_browser', 'archive_updates', 'quick_upload', 'recent_uploads', 'archive_viewer', 'image_of_day', 'my_archives'],
                'my_images' => ['archive_selector', 'my_images_grid', 'image_inspector', 'image_search', 'quick_upload', 'recent_uploads', 'archive_updates', 'archive_viewer', 'image_of_day', 'my_archives'],
            ],
        ]);

        $response->assertRedirect(route('admin.widgets'));
        $this->assertDatabaseHas('dashboard_widget_settings', [
            'widget_type' => 'archive_updates',
            'custom_title' => 'Archive Updates',
        ]);

        $homeResponse = $this->actingAs($user)->get(route('home'));

        $homeResponse->assertOk();
        $homeResponse->assertSee('Archive Updates');
        $homeResponse->assertDontSee('My Recent Archive Updates');
    }

    public function test_library_page_does_not_query_image_or_variant_blobs(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Bulk Folder Archive',
            'slug' => 'bulk-folder-archive',
            'description' => 'Bulk folder archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'bulk-folder-test.jpg',
            'stored_filename' => 'bulk-folder-test.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1600,
            'height' => 1200,
            'filesize_bytes' => 123456,
            'checksum' => str_repeat('a', 64),
            'original_blob' => str_repeat('image-binary', 512),
            'metadata_json' => [],
        ]);

        ImageVariant::create([
            'image_id' => $image->id,
            'image_uuid_v7' => $image->uuid_v7,
            'variant_type' => 'thumb',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'bulk-folder-test_thumb.jpg',
            'width' => 420,
            'height' => 315,
            'filesize_bytes' => 12345,
            'binary_blob' => str_repeat('thumb-binary', 256),
        ]);

        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $pageResponse = $this->actingAs($user)->get(route('library.index'));
        $widgetResponse = $this->actingAs($user)->getJson(route('library.widget', ['type' => 'my_images_grid']).'?archive_id='.$gallery->id);

        DB::disableQueryLog();

        $pageResponse->assertOk();
        $pageResponse->assertSee('data-widget-loading', false);
        $widgetResponse->assertOk();
        $this->assertStringContainsString('bulk-folder-test.jpg', (string) $widgetResponse->json('html'));

        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");

        $this->assertStringNotContainsString('original_blob', $queries);
        $this->assertStringNotContainsString('binary_blob', $queries);
    }

    public function test_my_images_grid_widget_prompts_for_archive_before_loading_images(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson(route('library.widget', ['type' => 'my_images_grid']));

        $response->assertOk();
        $response->assertJsonPath('type', 'my_images_grid');
        $html = (string) $response->json('html');

        $this->assertSame(0, substr_count($html, 'data-managed-image-card'));
        $this->assertStringContainsString('Select an archive in the Archive Selector to view images.', $html);
        $this->assertStringNotContainsString('Load More', $html);
    }

    public function test_my_images_grid_widget_loads_selected_archive_images(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Selected Archive',
            'slug' => 'selected-archive-grid',
            'description' => 'Selected archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $otherGallery = Gallery::create([
            'title' => 'Other Archive',
            'slug' => 'other-archive-grid',
            'description' => 'Other archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        foreach (range(1, 3) as $index) {
            $image = Image::create([
                'owner_user_id' => $user->id,
                'original_filename' => 'selected-image-'.$index.'.jpg',
                'stored_filename' => 'selected-image-'.$index.'.jpg',
                'mime_type' => 'image/jpeg',
                'width' => 1600,
                'height' => 1200,
                'filesize_bytes' => 123456,
                'checksum' => str_pad(dechex($index + 200), 64, 'c'),
                'original_blob' => 'image-binary-'.$index,
                'metadata_json' => [],
            ]);

            GalleryImage::create([
                'gallery_id' => $gallery->id,
                'image_id' => $image->id,
                'sort_order' => $index,
            ]);
        }

        $otherImage = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'other-image.jpg',
            'stored_filename' => 'other-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1600,
            'height' => 1200,
            'filesize_bytes' => 123456,
            'checksum' => str_pad(dechex(999), 64, 'd'),
            'original_blob' => 'image-binary-other',
            'metadata_json' => [],
        ]);

        GalleryImage::create([
            'gallery_id' => $otherGallery->id,
            'image_id' => $otherImage->id,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($user)->getJson(
            route('library.widget', ['type' => 'my_images_grid']).'?archive_id='.$gallery->id
        );

        $response->assertOk();
        $response->assertJsonPath('type', 'my_images_grid');
        $html = (string) $response->json('html');

        $this->assertSame(3, substr_count($html, 'data-managed-image-card'));
        $this->assertStringContainsString('selected-image-1.jpg', $html);
        $this->assertStringContainsString('selected-image-2.jpg', $html);
        $this->assertStringContainsString('selected-image-3.jpg', $html);
        $this->assertStringNotContainsString('other-image.jpg', $html);
        $this->assertStringContainsString('data-grid-has-more="false"', $html);
        $this->assertStringContainsString('managed-image-card-glyphs', $html);
        $this->assertStringContainsString('Convert image', $html);
        $this->assertStringContainsString('Copy to other archives', $html);
        $this->assertStringContainsString('Download image', $html);
        $this->assertStringContainsString('data-image-rename', $html);
        $this->assertStringContainsString('Edit image metadata', $html);
        $this->assertStringNotContainsString('Manage Archive Entries', $html);
    }

    public function test_owner_can_download_library_image(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'download-me.jpg',
            'stored_filename' => 'download-me.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1600,
            'height' => 1200,
            'filesize_bytes' => 123456,
            'checksum' => str_pad(dechex(411), 64, 'f'),
            'original_blob' => 'download-image-binary',
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->get(route('library.images.download', $image));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/jpeg');
        $response->assertHeader('Content-Disposition');
        $this->assertSame('download-image-binary', $response->streamedContent());
    }

    public function test_owner_can_download_library_image_with_temporary_custom_filename(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'stored-name.jpg',
            'stored_filename' => 'stored-name.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1600,
            'height' => 1200,
            'filesize_bytes' => 123456,
            'checksum' => str_pad(dechex(412), 64, 'f'),
            'original_blob' => 'download-image-binary',
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->get(route('library.images.download', [
            'image' => $image,
            'name' => 'temporary-download-name',
            'format' => 'jpg',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/jpeg');
        $response->assertHeader('Content-Disposition', 'attachment; filename=temporary-download-name.jpg');
        $this->assertSame('download-image-binary', $response->streamedContent());

        $image->refresh();
        $this->assertSame('stored-name.jpg', $image->original_filename);
    }

    public function test_owner_can_download_library_image_with_temporary_format_conversion(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'stored-name.jpg',
            'stored_filename' => 'stored-name.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 4,
            'height' => 4,
            'filesize_bytes' => 123,
            'checksum' => str_repeat('1', 64),
            'original_blob' => $this->testJpegBinary(),
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->get(route('library.images.download', [
            'image' => $image,
            'name' => 'temporary-download-name',
            'format' => 'png',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $response->assertHeader('Content-Disposition', 'attachment; filename=temporary-download-name.png');

        $binary = $response->streamedContent();
        $this->assertNotSame('', $binary);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($binary, 0, 8));

        $image->refresh();
        $this->assertSame('stored-name.jpg', $image->original_filename);
        $this->assertSame('image/jpeg', $image->mime_type);
    }

    public function test_owner_can_convert_library_image_to_png(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'convert-me.jpg',
            'stored_filename' => 'convert-me.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 4,
            'height' => 4,
            'filesize_bytes' => 123,
            'checksum' => str_repeat('a', 64),
            'original_blob' => $this->testJpegBinary(),
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->get(route('library.images.convert', [
            'image' => $image,
            'format' => 'png',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $response->assertHeader('Content-Disposition', 'attachment; filename=convert-me.png');

        $binary = $response->streamedContent();
        $this->assertNotSame('', $binary);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($binary, 0, 8));
    }

    public function test_owner_can_convert_library_image_to_gif(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'convert-me.jpg',
            'stored_filename' => 'convert-me.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 4,
            'height' => 4,
            'filesize_bytes' => 123,
            'checksum' => str_repeat('b', 64),
            'original_blob' => $this->testJpegBinary(),
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->get(route('library.images.convert', [
            'image' => $image,
            'format' => 'gif',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/gif');
        $response->assertHeader('Content-Disposition', 'attachment; filename=convert-me.gif');

        $binary = $response->streamedContent();
        $this->assertNotSame('', $binary);
        $this->assertTrue(str_starts_with($binary, 'GIF87a') || str_starts_with($binary, 'GIF89a'));
    }

    public function test_owner_can_convert_library_image_to_bmp(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'convert-me.jpg',
            'stored_filename' => 'convert-me.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 4,
            'height' => 4,
            'filesize_bytes' => 123,
            'checksum' => str_repeat('c', 64),
            'original_blob' => $this->testJpegBinary(),
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->get(route('library.images.convert', [
            'image' => $image,
            'format' => 'bmp',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/bmp');
        $response->assertHeader('Content-Disposition', 'attachment; filename=convert-me.bmp');

        $binary = $response->streamedContent();
        $this->assertNotSame('', $binary);
        $this->assertSame('BM', substr($binary, 0, 2));
    }

    public function test_owner_can_convert_library_image_to_tiff(): void
    {
        if (! class_exists(\Imagick::class) && ! is_executable('/opt/homebrew/bin/magick') && ! is_executable('/usr/local/bin/magick') && ! is_executable('/usr/bin/magick') && ! is_executable('/opt/homebrew/bin/convert') && ! is_executable('/usr/local/bin/convert') && ! is_executable('/usr/bin/convert')) {
            $this->markTestSkipped('ImageMagick is not available in this environment.');
        }

        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'convert-me.jpg',
            'stored_filename' => 'convert-me.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 4,
            'height' => 4,
            'filesize_bytes' => 123,
            'checksum' => str_repeat('d', 64),
            'original_blob' => $this->testJpegBinary(),
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->get(route('library.images.convert', [
            'image' => $image,
            'format' => 'tiff',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/tiff');
        $response->assertHeader('Content-Disposition', 'attachment; filename=convert-me.tiff');

        $binary = $response->streamedContent();
        $this->assertNotSame('', $binary);
        $this->assertTrue(
            str_starts_with($binary, "II*\x00")
                || str_starts_with($binary, "MM\x00*")
                || str_starts_with($binary, "II+\x00")
                || str_starts_with($binary, "MM\x00+")
        );
    }

    public function test_owner_can_rename_library_image_via_json(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'before-rename.jpg',
            'stored_filename' => 'before-rename.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1600,
            'height' => 1200,
            'filesize_bytes' => 123456,
            'checksum' => str_pad(dechex(321), 64, 'e'),
            'original_blob' => 'rename-image-binary',
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->putJson(route('library.images.rename', $image), [
            'name' => 'after-rename.jpg',
        ]);

        $response->assertOk();
        $response->assertJson([
            'saved' => true,
            'dirty' => true,
            'image_id' => $image->id,
            'filename' => 'after-rename.jpg',
        ]);

        $this->assertDatabaseHas('images', [
            'id' => $image->id,
            'original_filename' => 'after-rename.jpg',
        ]);
    }

    public function test_owner_can_fetch_library_image_metadata_as_json(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'metadata-source.jpg',
            'stored_filename' => 'metadata-source.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1600,
            'height' => 1200,
            'filesize_bytes' => 123456,
            'checksum' => str_repeat('d', 64),
            'original_blob' => 'metadata-binary',
            'metadata_json' => [
                'CameraModel' => 'SLR-X',
                'ISO' => 200,
                '_bluehour' => [
                    'view_count' => 3,
                ],
            ],
        ]);

        $response = $this->actingAs($user)->getJson(route('library.images.metadata.show', $image));

        $response->assertOk();
        $response->assertJsonPath('filename', 'metadata-source.jpg');
        $response->assertJsonPath('basename', 'metadata-source');
        $response->assertJsonPath('extension', '.jpg');
        $response->assertJsonFragment([
            'key' => 'CameraModel',
            'value' => 'SLR-X',
        ]);
        $response->assertJsonFragment([
            'key' => 'ISO',
            'value' => '200',
        ]);
        $this->assertStringNotContainsString('_bluehour', (string) $response->getContent());
    }

    public function test_owner_can_update_library_image_metadata_and_preserve_internal_tracking_fields(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'before-edit.jpg',
            'stored_filename' => 'before-edit.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1600,
            'height' => 1200,
            'filesize_bytes' => 123456,
            'checksum' => str_repeat('e', 64),
            'original_blob' => 'metadata-binary',
            'metadata_json' => [
                'CameraModel' => 'Old Camera',
                '_bluehour' => [
                    'view_count' => 7,
                    'last_viewed_at' => '2026-04-03T12:00:00Z',
                ],
            ],
        ]);

        $response = $this->actingAs($user)->putJson(route('library.images.metadata.update', $image), [
            'name' => 'after-edit',
            'metadata' => [
                ['key' => 'CameraModel', 'value' => 'New Camera'],
                ['key' => 'ISO', 'value' => '400'],
                ['key' => '_bluehour', 'value' => 'do-not-save'],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('saved', true);
        $response->assertJsonPath('dirty', true);
        $response->assertJsonPath('filename', 'after-edit.jpg');
        $response->assertJsonFragment([
            'key' => 'CameraModel',
            'value' => 'New Camera',
        ]);
        $response->assertJsonFragment([
            'key' => 'ISO',
            'value' => '400',
        ]);

        $image->refresh();
        $this->assertSame('after-edit.jpg', $image->original_filename);
        $this->assertSame('New Camera', $image->metadata_json['CameraModel'] ?? null);
        $this->assertSame(400, $image->metadata_json['ISO'] ?? null);
        $this->assertSame(7, data_get($image->metadata_json, '_bluehour.view_count'));
        $this->assertSame('2026-04-03T12:00:00Z', data_get($image->metadata_json, '_bluehour.last_viewed_at'));
    }

    public function test_my_images_page_restores_temporary_context_from_session_cache(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Restored Archive',
            'slug' => 'restored-archive',
            'description' => 'Restored archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->withSession([
                'library.my-images.temporary-context' => [
                    'expires_at' => now()->addMinutes(5)->toIso8601String(),
                    'context' => [
                        'selection' => [
                            'archiveId' => $gallery->id,
                            'imageId' => 12,
                            'imageIds' => [12],
                        ],
                        'archiveSearch' => [
                            'titleFilters' => [
                                ['joiner' => 'and', 'value' => 'test'],
                            ],
                            'scope' => 'private',
                        ],
                    ],
                ],
            ])
            ->get(route('library.index'));

        $response->assertOk();
        $response->assertSee('"archiveId":'.$gallery->id, false);
        $response->assertSee('"imageId":12', false);
        $response->assertSee('"titleFilters":[{"joiner":"and","value":"test"}]', false);
        $response->assertSee('"scope":"private"', false);
    }

    public function test_my_images_context_update_endpoint_saves_temporary_context_without_active_workspace(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->putJson(route('library.workspaces.context'), [
            'context' => [
                'selection' => [
                    'archiveId' => 9,
                    'imageId' => 13,
                    'imageIds' => [13],
                ],
                'archiveSearch' => [
                    'titleFilters' => [
                        ['joiner' => 'and', 'value' => 'geneva'],
                    ],
                    'scope' => 'public',
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('saved', true);
        $response->assertJsonPath('workspace_saved', false);
        $this->assertSame(9, session('library.my-images.temporary-context.context.selection.archiveId'));
        $this->assertSame('geneva', session('library.my-images.temporary-context.context.archiveSearch.titleFilters.0.value'));
    }

    public function test_archive_selector_widget_uses_search_modal_instead_of_inline_filter(): void
    {
        $user = User::factory()->create();
        Gallery::create([
            'title' => 'Searchable Archive',
            'slug' => 'searchable-archive',
            'description' => 'Searchable archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->getJson(route('library.widget', ['type' => 'archive_selector']));

        $response->assertOk();
        $response->assertJsonPath('type', 'archive_selector');
        $html = (string) $response->json('html');

        $this->assertStringContainsString('Search Archives...', $html);
        $this->assertStringContainsString('name="title"', $html);
        $this->assertStringContainsString('data-archive-visibility=', $html);
        $this->assertStringContainsString('data-archive-active-searches', $html);
        $this->assertStringContainsString('data-archive-search-clear="title"', $html);
        $this->assertStringContainsString('data-archive-search-pill-label', $html);
        $this->assertStringContainsString('data-archive-search-title-rows', $html);
        $this->assertStringContainsString('data-archive-search-title-row-template', $html);
        $this->assertStringContainsString('data-archive-search-add-row', $html);
        $this->assertStringContainsString('data-archive-search-close', $html);
        $this->assertStringContainsString('data-archive-search-joiner', $html);
        $this->assertStringContainsString('Archive Title', $html);
        $this->assertStringContainsString('Search Scope', $html);
        $this->assertStringContainsString('data-archive-search-scope', $html);
        $this->assertStringContainsString('>All<', $html);
        $this->assertStringContainsString('>Public<', $html);
        $this->assertStringContainsString('>Private<', $html);
        $this->assertStringContainsString('Remove title filter', $html);
        $this->assertStringContainsString('Add title filter', $html);
        $this->assertStringNotContainsString('Add title filter</button>', $html);
        $this->assertStringNotContainsString('>Search Archives<', $html);
        $this->assertStringNotContainsString('Filter Archives', $html);
        $this->assertStringNotContainsString('All Images', $html);
    }

    public function test_my_images_grid_widget_instance_uses_dynamic_image_selector_title(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Selected Archive',
            'slug' => 'selected-archive-title',
            'description' => 'Selected archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        foreach (range(1, 3) as $index) {
            $image = Image::create([
                'owner_user_id' => $user->id,
                'original_filename' => 'selector-title-'.$index.'.jpg',
                'stored_filename' => 'selector-title-'.$index.'.jpg',
                'mime_type' => 'image/jpeg',
                'width' => 1600,
                'height' => 1200,
                'filesize_bytes' => 123456,
                'checksum' => str_pad(dechex($index + 700), 64, 'e'),
                'original_blob' => 'selector-title-binary-'.$index,
                'metadata_json' => [],
            ]);

            GalleryImage::create([
                'gallery_id' => $gallery->id,
                'image_id' => $image->id,
                'sort_order' => $index,
            ]);
        }

        $response = $this->actingAs($user)->getJson(
            route('library.widget.instance', ['widgetId' => 'my_images_grid-1']).'?archive_id='.$gallery->id
        );

        $response->assertOk();
        $response->assertJsonPath('type', 'my_images_grid');
        $response->assertJsonPath('title', 'Image Selector [Selected Archive] - 3 Images');
    }

    public function test_my_images_grid_widget_instance_can_render_second_page_for_selected_archive(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Paged Archive',
            'slug' => 'paged-archive-grid',
            'description' => 'Paged archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        foreach (range(1, 75) as $index) {
            $image = Image::create([
                'owner_user_id' => $user->id,
                'original_filename' => 'widget-page-'.$index.'.jpg',
                'stored_filename' => 'widget-page-'.$index.'.jpg',
                'mime_type' => 'image/jpeg',
                'width' => 1600,
                'height' => 1200,
                'filesize_bytes' => 123456,
                'checksum' => str_pad(dechex($index + 100), 64, 'b'),
                'original_blob' => 'image-binary-'.$index,
                'metadata_json' => [],
                'created_at' => now()->subMinutes(76 - $index),
                'updated_at' => now()->subMinutes(76 - $index),
            ]);

            GalleryImage::create([
                'gallery_id' => $gallery->id,
                'image_id' => $image->id,
                'sort_order' => $index,
            ]);
        }

        $response = $this->actingAs($user)->getJson(
            route('library.widget.instance', ['widgetId' => 'my_images_grid-1']).'?archive_id='.$gallery->id.'&page=2&per_page=60'
        );

        $response->assertOk();
        $response->assertJsonPath('type', 'my_images_grid');
        $html = (string) $response->json('html');

        $this->assertSame(15, substr_count($html, 'data-managed-image-card'));
        $this->assertStringContainsString('data-grid-page="2"', $html);
        $this->assertStringContainsString('data-grid-has-more="false"', $html);
        $this->assertStringContainsString('data-grid-next-page=""', $html);
    }

    public function test_my_images_grid_widget_instance_can_include_selected_image_outside_current_slice(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Pinned Selection Archive',
            'slug' => 'pinned-selection-archive',
            'description' => 'Pinned selection archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $selectedImage = null;

        foreach (range(1, 3) as $index) {
            $image = Image::create([
                'owner_user_id' => $user->id,
                'original_filename' => 'pinned-image-'.$index.'.jpg',
                'stored_filename' => 'pinned-image-'.$index.'.jpg',
                'mime_type' => 'image/jpeg',
                'width' => 1600,
                'height' => 1200,
                'filesize_bytes' => 123456,
                'checksum' => str_pad(dechex($index + 950), 64, 'a'),
                'original_blob' => 'pinned-image-binary-'.$index,
                'metadata_json' => [],
                'created_at' => now()->subMinutes(4 - $index),
                'updated_at' => now()->subMinutes(4 - $index),
            ]);

            GalleryImage::create([
                'gallery_id' => $gallery->id,
                'image_id' => $image->id,
                'sort_order' => $index,
            ]);

            if ($index === 1) {
                $selectedImage = $image;
            }
        }

        $response = $this->actingAs($user)->getJson(
            route('library.widget.instance', ['widgetId' => 'my_images_grid-1'])
                .'?archive_id='.$gallery->id
                .'&page=1&per_page=1'
                .'&selected_image_id='.$selectedImage->id
        );

        $response->assertOk();
        $response->assertJsonPath('type', 'my_images_grid');
        $html = (string) $response->json('html');

        $this->assertStringContainsString('pinned-image-1.jpg', $html);
    }

    public function test_archives_index_shows_new_archive_action_in_header(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('galleries.index'));

        $response->assertOk();
        $response->assertSee('New Archive');
        $response->assertSee('Logout');
    }

    public function test_upload_page_shows_upload_action_in_header(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('upload.create'));

        $response->assertOk();
        $response->assertSee('Upload');
        $response->assertSee('Logout');
        $response->assertSee('Folder Upload');
        $response->assertSee('All files (*.*)');
        $response->assertSee('Only selected image types');
        $response->assertSee('Files within a date range');
        $response->assertSee('Preparing upload…');
        $response->assertSee('Select at least one archive. Uploads now require a destination archive.');
        $response->assertSee('webkitdirectory', false);
    }

    public function test_new_archive_page_shows_save_and_cancel_actions_in_header(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('galleries.create'));

        $response->assertOk();
        $response->assertSee('Create Archive Entry');
        $response->assertSee('>Save</button>', false);
        $response->assertSee('>Cancel</button>', false);
        $response->assertDontSee('Save Archive Entry');
        $response->assertSee('data-gallery-save-button', false);
        $response->assertSee('data-gallery-cancel-button', false);
    }

    public function test_authenticated_user_can_save_homepage_widget_layout(): void
    {
        $user = User::factory()->create();

        $payload = [
            'authored_width_px' => 1440,
            'layout' => [
                ['id' => 'archive_stats-1', 'type' => 'archive_stats', 'x' => 0, 'y' => 0, 'w' => 4, 'h' => 3],
                ['id' => 'archive_updates-1', 'type' => 'archive_updates', 'x' => 4, 'y' => 0, 'w' => 8, 'h' => 6],
                ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 0, 'y' => 6, 'w' => 4, 'h' => 4],
            ],
        ];

        $response = $this->actingAs($user)
            ->putJson(route('home.layout.update'), $payload);

        $response->assertOk();
        $response->assertJson(['saved' => true]);
        $response->assertJsonPath('authored_width_px', 1440);

        $layout = DashboardLayout::query()
            ->where('user_uuid_v7', $user->uuid_v7)
            ->where('page_key', 'home')
            ->firstOrFail();

        $this->assertSame($payload['layout'], $layout->layout_json);
        $this->assertSame(1440, $layout->authored_width_px);
    }

    public function test_authenticated_user_can_save_my_images_widget_layout(): void
    {
        $user = User::factory()->create();

        $payload = [
            'authored_width_px' => 1680,
            'layout' => [
                ['id' => 'my_images_grid-1', 'type' => 'my_images_grid', 'x' => 0, 'y' => 0, 'w' => 32, 'h' => 30],
                ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 32, 'y' => 0, 'w' => 16, 'h' => 16],
            ],
        ];

        $response = $this->actingAs($user)
            ->putJson(route('library.layout.update'), $payload);

        $response->assertOk();
        $response->assertJson(['saved' => true]);
        $response->assertJsonPath('authored_width_px', 1680);

        $layout = DashboardLayout::query()
            ->where('user_uuid_v7', $user->uuid_v7)
            ->where('page_key', 'my_images')
            ->firstOrFail();

        $this->assertSame($payload['layout'], $layout->layout_json);
        $this->assertSame(1680, $layout->authored_width_px);
    }

    public function test_authenticated_user_can_save_my_archives_widget_layout(): void
    {
        $user = User::factory()->create();

        $payload = [
            'authored_width_px' => 1536,
            'layout' => [
                ['id' => 'archive_browser-1', 'type' => 'archive_browser', 'x' => 0, 'y' => 0, 'w' => 48, 'h' => 40],
                ['id' => 'archive_updates-1', 'type' => 'archive_updates', 'x' => 0, 'y' => 40, 'w' => 24, 'h' => 16],
            ],
        ];

        $response = $this->actingAs($user)
            ->putJson(route('galleries.layout.update'), $payload);

        $response->assertOk();
        $response->assertJson(['saved' => true]);
        $response->assertJsonPath('authored_width_px', 1536);

        $layout = DashboardLayout::query()
            ->where('user_uuid_v7', $user->uuid_v7)
            ->where('page_key', 'my_archives')
            ->firstOrFail();

        $this->assertSame($payload['layout'], $layout->layout_json);
        $this->assertSame(1536, $layout->authored_width_px);
    }

    public function test_homepage_layout_rejects_duplicate_archive_updates_widgets(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->putJson(route('home.layout.update'), [
            'layout' => [
                ['id' => 'archive_updates-1', 'type' => 'archive_updates', 'x' => 0, 'y' => 0, 'w' => 6, 'h' => 4],
                ['id' => 'archive_updates-2', 'type' => 'archive_updates', 'x' => 6, 'y' => 0, 'w' => 6, 'h' => 4],
                ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 0, 'y' => 4, 'w' => 6, 'h' => 4],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'message' => 'Only one My Recent Archive Updates widget can be added to the home page.',
        ]);
    }

    public function test_homepage_layout_rejects_duplicate_recent_uploads_widgets(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->putJson(route('home.layout.update'), [
            'layout' => [
                ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 0, 'y' => 0, 'w' => 6, 'h' => 4],
                ['id' => 'recent_uploads-1', 'type' => 'recent_uploads', 'x' => 0, 'y' => 4, 'w' => 12, 'h' => 5],
                ['id' => 'recent_uploads-2', 'type' => 'recent_uploads', 'x' => 0, 'y' => 9, 'w' => 12, 'h' => 5],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'message' => 'Only one My Recent Image Uploads widget can be added to the home page.',
        ]);
    }

    public function test_user_can_save_widget_style_preference_in_database(): void
    {
        $user = User::factory()->create();

        $style = WidgetCardStyle::where('widget_type', 'archive_updates')
            ->where('slug', 'archive-panel')
            ->firstOrFail();

        $response = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'archive_updates-1']), [
            'style_slug' => 'archive-panel',
            'settings' => [
                'card_size' => 'l',
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.style_slug', 'archive-panel');
        $response->assertJsonPath('preference.settings.card_size', 'l');

        $this->assertDatabaseHas('home_widget_preferences', [
            'user_id' => $user->id,
            'widget_id' => 'archive_updates-1',
            'widget_type' => 'archive_updates',
            'widget_card_style_id' => $style->id,
        ]);
    }

    public function test_user_can_save_archive_selector_widget_settings_for_my_images_page(): void
    {
        $user = User::factory()->create();

        $style = WidgetCardStyle::where('widget_type', 'archive_selector')
            ->where('slug', 'archive-contact-sheet')
            ->firstOrFail();

        $response = $this->actingAs($user)->putJson(route('library.widget.settings', ['widgetId' => 'archive_selector-1']), [
            'style_slug' => 'archive-contact-sheet',
            'settings' => [
                'card_size' => 'l',
                'transparent_background' => true,
                'show_shadow' => true,
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.style_slug', 'archive-contact-sheet');
        $response->assertJsonPath('preference.settings.card_size', 'l');
        $response->assertJsonPath('preference.settings.transparent_background', true);
        $response->assertJsonPath('preference.settings.show_shadow', true);

        $this->assertDatabaseHas('home_widget_preferences', [
            'user_id' => $user->id,
            'page_key' => 'my_images',
            'widget_id' => 'archive_selector-1',
            'widget_type' => 'archive_selector',
            'widget_card_style_id' => $style->id,
        ]);
    }

    public function test_user_can_save_image_selector_widget_settings_for_my_images_page(): void
    {
        $user = User::factory()->create();

        $style = WidgetCardStyle::where('widget_type', 'my_images_grid')
            ->where('slug', 'landscape-4x3')
            ->firstOrFail();

        $response = $this->actingAs($user)->putJson(route('library.widget.settings', ['widgetId' => 'my_images_grid-1']), [
            'style_slug' => 'landscape-4x3',
            'settings' => [
                'card_size' => 's',
                'transparent_background' => true,
                'show_shadow' => false,
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.style_slug', 'landscape-4x3');
        $response->assertJsonPath('preference.settings.card_size', 's');
        $response->assertJsonPath('preference.settings.transparent_background', true);
        $response->assertJsonPath('preference.settings.show_shadow', false);

        $this->assertDatabaseHas('home_widget_preferences', [
            'user_id' => $user->id,
            'page_key' => 'my_images',
            'widget_id' => 'my_images_grid-1',
            'widget_type' => 'my_images_grid',
            'widget_card_style_id' => $style->id,
        ]);
    }

    public function test_widget_preferences_are_scoped_by_page(): void
    {
        $user = User::factory()->create();

        DashboardLayout::query()->create([
            'user_uuid_v7' => $user->uuid_v7,
            'page_key' => 'my_images',
            'layout_json' => [
                ['id' => 'archive_updates-1', 'type' => 'archive_updates', 'x' => 0, 'y' => 0, 'w' => 24, 'h' => 16],
                ['id' => 'my_images_grid-1', 'type' => 'my_images_grid', 'x' => 0, 'y' => 16, 'w' => 48, 'h' => 24],
            ],
        ]);

        $responseHome = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'archive_updates-1']), [
            'settings' => [
                'recent_days' => 1,
            ],
        ]);

        $responseLibrary = $this->actingAs($user)->putJson(route('library.widget.settings', ['widgetId' => 'archive_updates-1']), [
            'settings' => [
                'recent_days' => 14,
            ],
        ]);

        $responseHome->assertOk();
        $responseLibrary->assertOk();

        $this->assertDatabaseHas('home_widget_preferences', [
            'user_id' => $user->id,
            'page_key' => 'home',
            'widget_id' => 'archive_updates-1',
        ]);
        $this->assertDatabaseHas('home_widget_preferences', [
            'user_id' => $user->id,
            'page_key' => 'my_images',
            'widget_id' => 'archive_updates-1',
        ]);

        $homePreference = HomeWidgetPreference::query()
            ->where('user_id', $user->id)
            ->where('page_key', 'home')
            ->where('widget_id', 'archive_updates-1')
            ->firstOrFail();

        $libraryPreference = HomeWidgetPreference::query()
            ->where('user_id', $user->id)
            ->where('page_key', 'my_images')
            ->where('widget_id', 'archive_updates-1')
            ->firstOrFail();

        $this->assertSame(1, $homePreference->settings_json['recent_days'] ?? null);
        $this->assertSame(14, $libraryPreference->settings_json['recent_days'] ?? null);
    }

    public function test_admin_can_control_widget_availability_by_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $response = $this->actingAs($admin)->put(route('admin.widgets.update'), [
            'enabled_widgets' => [
                'home' => ['archive_updates', 'quick_upload', 'recent_uploads', 'archive_viewer', 'image_of_day', 'my_archives'],
                'my_archives' => ['archive_browser', 'archive_updates'],
                'my_images' => ['my_images_grid', 'quick_upload'],
            ],
        ]);

        $response->assertRedirect(route('admin.widgets'));

        $pageResponse = $this->actingAs($user)->get(route('library.index'));

        $pageResponse->assertOk();
        $pageResponse->assertSee('value="my_images_grid"', false);
        $pageResponse->assertSee('value="quick_upload"', false);
        $pageResponse->assertDontSee('value="recent_uploads"', false);

        $widgetResponse = $this->actingAs($user)
            ->getJson(route('library.widget', ['type' => 'recent_uploads']));

        $widgetResponse->assertNotFound();
        $this->assertDatabaseMissing('widget_page_assignments', [
            'page_key' => 'my_images',
            'widget_type' => 'recent_uploads',
        ]);
        $this->assertDatabaseHas('widget_page_assignments', [
            'page_key' => 'my_archives',
            'widget_type' => 'archive_browser',
        ]);
    }

    public function test_widget_card_styles_are_seeded_for_dashboard_widgets(): void
    {
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_updates',
            'slug' => 'archive-strip',
            'label' => '4:3 Preview - Horizontal',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_updates',
            'slug' => 'archive-panel',
            'label' => '4:3 Preview - Vertical',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_updates',
            'slug' => 'archive-preview',
            'label' => 'Archive Preview',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_updates',
            'slug' => 'landscape-4x3',
            'label' => '4:3 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_updates',
            'slug' => 'landscape-9x16',
            'label' => '16:9 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_updates',
            'slug' => 'portrait-3x4',
            'label' => '3:4 Portrait',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'recent_uploads',
            'slug' => 'image-poster',
            'label' => 'Image Poster',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_selector',
            'slug' => 'archive-strip',
            'label' => 'Archive Strip',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_selector',
            'slug' => 'archive-panel',
            'label' => 'Archive Panel',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_selector',
            'slug' => 'archive-contact-sheet',
            'label' => 'Archive Contact Sheet',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_selector',
            'slug' => 'landscape-4x3',
            'label' => '4:3 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_selector',
            'slug' => 'landscape-9x16',
            'label' => '16:9 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_selector',
            'slug' => 'portrait-3x4',
            'label' => '3:4 Portrait',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'recent_uploads',
            'slug' => 'image-only',
            'label' => 'Image only',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'recent_uploads',
            'slug' => 'landscape-4x3',
            'label' => '4:3 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'recent_uploads',
            'slug' => 'landscape-9x16',
            'label' => '16:9 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'recent_uploads',
            'slug' => 'portrait-3x4',
            'label' => '3:4 Portrait',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'quick_upload',
            'slug' => 'thumb-tray',
            'label' => 'Thumb Tray',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_viewer',
            'slug' => 'archive-window',
            'label' => 'Archive Window',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_viewer',
            'slug' => 'image-only',
            'label' => 'Image only',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_viewer',
            'slug' => 'landscape-4x3',
            'label' => '4:3 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_viewer',
            'slug' => 'landscape-9x16',
            'label' => '16:9 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'archive_viewer',
            'slug' => 'portrait-3x4',
            'label' => '3:4 Portrait',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'image_of_day',
            'slug' => 'image-poster',
            'label' => 'Image Poster',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'image_of_day',
            'slug' => 'image-frame',
            'label' => 'Image Frame',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'image_of_day',
            'slug' => 'image-only',
            'label' => 'Image only',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'image_of_day',
            'slug' => 'landscape-4x3',
            'label' => '4:3 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'image_of_day',
            'slug' => 'landscape-9x16',
            'label' => '16:9 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'image_of_day',
            'slug' => 'portrait-3x4',
            'label' => '3:4 Portrait',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'my_images_grid',
            'slug' => 'image-grid',
            'label' => 'Image Grid',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'my_images_grid',
            'slug' => 'landscape-4x3',
            'label' => '4:3 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'my_images_grid',
            'slug' => 'landscape-9x16',
            'label' => '16:9 Landscape',
        ]);
        $this->assertDatabaseHas('widget_card_styles', [
            'widget_type' => 'my_images_grid',
            'slug' => 'portrait-3x4',
            'label' => '3:4 Portrait',
        ]);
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

    public function test_authenticated_user_can_fetch_my_archives_widget_markup(): void
    {
        $user = User::factory()->create();

        Gallery::create([
            'title' => 'Private Archive',
            'slug' => 'private-archive',
            'description' => 'Private archive widget test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('home.widget', ['type' => 'my_archives']));

        $response->assertOk();
        $response->assertJsonPath('type', 'my_archives');
        $this->assertStringContainsString('Private Archive', (string) $response->json('html'));
    }

    public function test_authenticated_user_can_fetch_archive_browser_widget_markup(): void
    {
        $user = User::factory()->create();

        Gallery::create([
            'title' => 'Widget Browser Archive',
            'slug' => 'widget-browser-archive',
            'description' => 'Archive browser widget test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('galleries.widget', ['type' => 'archive_browser']));

        $response->assertOk();
        $response->assertJsonPath('type', 'archive_browser');
        $this->assertStringContainsString('Widget Browser Archive', (string) $response->json('html'));
    }

    public function test_archive_browser_widget_groups_only_viewable_archives_without_loading_hidden_results(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownedGallery = Gallery::create([
            'title' => 'Owned Archive',
            'slug' => 'owned-archive-widget',
            'description' => 'Owned archive',
            'visibility' => 'restricted',
            'owner_user_id' => $viewer->id,
        ]);

        $sharedGallery = Gallery::create([
            'title' => 'Shared Archive',
            'slug' => 'shared-archive-widget',
            'description' => 'Shared archive',
            'visibility' => 'restricted',
            'owner_user_id' => $owner->id,
        ]);

        $publicGallery = Gallery::create([
            'title' => 'Public Archive',
            'slug' => 'public-archive-widget',
            'description' => 'Public archive',
            'visibility' => 'public',
            'owner_user_id' => $owner->id,
        ]);

        $hiddenGallery = Gallery::create([
            'title' => 'Hidden Archive',
            'slug' => 'hidden-archive-widget',
            'description' => 'Hidden archive',
            'visibility' => 'restricted',
            'owner_user_id' => $other->id,
        ]);

        \App\Models\GalleryPermission::create([
            'gallery_id' => $sharedGallery->id,
            'user_id' => $viewer->id,
            'permission' => 'view',
        ]);

        $response = $this->actingAs($viewer)
            ->getJson(route('galleries.widget', ['type' => 'archive_browser']));

        $response->assertOk();
        $response->assertJsonPath('type', 'archive_browser');
        $html = (string) $response->json('html');

        $this->assertStringContainsString('My Archives', $html);
        $this->assertStringContainsString('Shared Archives', $html);
        $this->assertStringContainsString('Public Archives', $html);
        $this->assertStringContainsString($ownedGallery->title, $html);
        $this->assertStringContainsString($sharedGallery->title, $html);
        $this->assertStringContainsString($publicGallery->title, $html);
        $this->assertStringNotContainsString($hiddenGallery->title, $html);
    }

    public function test_user_can_save_archive_viewer_widget_settings_for_accessible_archive(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Nebula Survey',
            'slug' => 'nebula-survey',
            'description' => 'Archive viewer test gallery',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'nebula.jpg',
            'stored_filename' => 'nebula.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 2048,
            'checksum' => str_repeat('b', 64),
            'original_blob' => 'image-binary',
            'metadata_json' => [],
        ]);
        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $user->homepage_widget_layout = [
            ['id' => 'archive_viewer-1', 'type' => 'archive_viewer', 'x' => 0, 'y' => 0, 'w' => 6, 'h' => 5],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 6, 'y' => 0, 'w' => 6, 'h' => 4],
        ];
        $user->save();

        $response = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'archive_viewer-1']), [
            'style_slug' => 'archive-window',
            'settings' => [
                'gallery_id' => $gallery->id,
                'title_mode' => 'gallery',
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.widget_type', 'archive_viewer');
        $response->assertJsonPath('preference.settings.gallery_id', $gallery->id);
        $response->assertJsonPath('preference.settings.title_mode', 'gallery');
        $response->assertJsonPath('title', 'Nebula Survey');
        $this->assertStringContainsString('Nebula Survey', (string) $response->json('html'));
    }

    public function test_archive_viewer_widget_can_use_a_custom_title(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Orion Survey',
            'slug' => 'orion-survey',
            'description' => 'Custom archive viewer title test gallery',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $user->homepage_widget_layout = [
            ['id' => 'archive_viewer-1', 'type' => 'archive_viewer', 'x' => 0, 'y' => 0, 'w' => 6, 'h' => 5],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 6, 'y' => 0, 'w' => 6, 'h' => 4],
        ];
        $user->save();

        $response = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'archive_viewer-1']), [
            'style_slug' => 'archive-window',
            'settings' => [
                'gallery_id' => $gallery->id,
                'title_mode' => 'custom',
                'custom_title' => 'Session Log <Orion>',
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.settings.gallery_id', $gallery->id);
        $response->assertJsonPath('preference.settings.title_mode', 'custom');
        $response->assertJsonPath('preference.settings.custom_title', 'Session Log <Orion>');
        $response->assertJsonPath('title', 'Session Log <Orion>');

        $preference = HomeWidgetPreference::query()
            ->where('user_id', $user->id)
            ->where('widget_id', 'archive_viewer-1')
            ->firstOrFail();

        $this->assertSame('custom', $preference->settings_json['title_mode'] ?? null);
        $this->assertSame('Session Log <Orion>', $preference->settings_json['custom_title'] ?? null);
    }

    public function test_archive_viewer_widget_can_use_archive_gallery_title_mode(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Delta Collection',
            'slug' => 'delta-collection',
            'description' => 'Archive label title test gallery',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'delta-image.jpg',
            'stored_filename' => 'delta-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 2048,
            'checksum' => str_repeat('c', 64),
            'original_blob' => 'delta-image-binary',
            'metadata_json' => [],
        ]);
        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $user->homepage_widget_layout = [
            ['id' => 'archive_viewer-1', 'type' => 'archive_viewer', 'x' => 0, 'y' => 0, 'w' => 6, 'h' => 5],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 6, 'y' => 0, 'w' => 6, 'h' => 4],
        ];
        $user->save();

        $response = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'archive_viewer-1']), [
            'style_slug' => 'archive-window',
            'settings' => [
                'gallery_id' => $gallery->id,
                'title_mode' => 'archive_gallery',
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.settings.gallery_id', $gallery->id);
        $response->assertJsonPath('preference.settings.title_mode', 'archive_gallery');
        $response->assertJsonPath('title', 'Archive [Delta Collection]');
        $this->assertStringNotContainsString('Showing images from', (string) $response->json('html'));
        $this->assertStringContainsString('data-widget-header-meta-text="1 photo"', (string) $response->json('html'));
    }

    public function test_archive_viewer_widget_defaults_to_no_archive_when_saved_archive_is_deleted(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Vanishing Archive',
            'slug' => 'vanishing-archive',
            'description' => 'Deleted archive test gallery',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $style = WidgetCardStyle::where('widget_type', 'archive_viewer')
            ->where('slug', 'archive-window')
            ->firstOrFail();

        $user->homepage_widget_layout = [
            ['id' => 'archive_viewer-1', 'type' => 'archive_viewer', 'x' => 0, 'y' => 0, 'w' => 6, 'h' => 5],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 6, 'y' => 0, 'w' => 6, 'h' => 4],
        ];
        $user->save();

        HomeWidgetPreference::create([
            'user_id' => $user->id,
            'widget_id' => 'archive_viewer-1',
            'widget_type' => 'archive_viewer',
            'widget_card_style_id' => $style->id,
            'settings_json' => ['gallery_id' => $gallery->id],
        ]);

        $gallery->delete();

        $response = $this->actingAs($user)
            ->getJson(route('home.widget.instance', ['widgetId' => 'archive_viewer-1']));

        $response->assertOk();
        $this->assertStringContainsString(
            'Select an archive in widget settings to display images here.',
            (string) $response->json('html')
        );
    }

    public function test_recent_uploads_widget_can_filter_by_recent_days(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Recent Uploads Test',
            'slug' => 'recent-uploads-test',
            'description' => 'Recent uploads widget test gallery',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $newImage = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'new-image.jpg',
            'stored_filename' => 'new-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 2048,
            'checksum' => str_repeat('d', 64),
            'original_blob' => 'new-image-binary',
            'metadata_json' => [],
        ]);
        $newImage->forceFill(['created_at' => now()->subHours(6), 'updated_at' => now()->subHours(6)])->save();

        $oldImage = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'old-image.jpg',
            'stored_filename' => 'old-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 2048,
            'checksum' => str_repeat('e', 64),
            'original_blob' => 'old-image-binary',
            'metadata_json' => [],
        ]);
        $oldImage->forceFill(['created_at' => now()->subDays(10), 'updated_at' => now()->subDays(10)])->save();

        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $newImage->id,
            'sort_order' => 1,
        ]);
        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $oldImage->id,
            'sort_order' => 2,
        ]);

        $user->homepage_widget_layout = [
            ['id' => 'recent_uploads-1', 'type' => 'recent_uploads', 'x' => 0, 'y' => 0, 'w' => 12, 'h' => 8],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 12, 'y' => 0, 'w' => 6, 'h' => 4],
        ];
        $user->save();

        $response = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'recent_uploads-1']), [
            'style_slug' => 'image-frame',
            'settings' => [
                'recent_days' => 1,
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.settings.recent_days', 1);
        $this->assertStringContainsString('new-image.jpg', (string) $response->json('html'));
        $this->assertStringNotContainsString('old-image.jpg', (string) $response->json('html'));
        $this->assertStringContainsString('loading="lazy"', (string) $response->json('html'));
    }

    public function test_widget_settings_can_toggle_drop_shadow(): void
    {
        $user = User::factory()->create();

        $user->homepage_widget_layout = [
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 0, 'y' => 0, 'w' => 12, 'h' => 8],
        ];
        $user->save();

        $response = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'quick_upload-1']), [
            'settings' => [
                'transparent_background' => true,
                'show_shadow' => true,
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.settings.transparent_background', true);
        $response->assertJsonPath('preference.settings.show_shadow', true);

        $preference = HomeWidgetPreference::query()
            ->where('user_id', $user->id)
            ->where('widget_id', 'quick_upload-1')
            ->firstOrFail();

        $this->assertTrue((bool) ($preference->settings_json['transparent_background'] ?? false));
        $this->assertTrue((bool) ($preference->settings_json['show_shadow'] ?? false));
    }

    public function test_archive_updates_widget_can_filter_by_recent_days(): void
    {
        $user = User::factory()->create();

        $recentGallery = Gallery::create([
            'title' => 'Fresh Archive',
            'slug' => 'fresh-archive',
            'description' => 'Fresh archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $recentGallery->forceFill([
            'created_at' => now()->subHours(8),
            'updated_at' => now()->subHours(8),
        ])->save();

        $oldGallery = Gallery::create([
            'title' => 'Old Archive',
            'slug' => 'old-archive',
            'description' => 'Old archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $oldGallery->forceFill([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ])->save();

        $user->homepage_widget_layout = [
            ['id' => 'archive_updates-1', 'type' => 'archive_updates', 'x' => 0, 'y' => 0, 'w' => 12, 'h' => 8],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 12, 'y' => 0, 'w' => 6, 'h' => 4],
        ];
        $user->save();

        $response = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'archive_updates-1']), [
            'style_slug' => 'archive-preview',
            'settings' => [
                'recent_days' => 1,
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.settings.recent_days', 1);
        $this->assertStringContainsString('Fresh Archive', (string) $response->json('html'));
        $this->assertStringNotContainsString('Old Archive', (string) $response->json('html'));
        $this->assertStringContainsString('Archive:', (string) $response->json('html'));
    }

    public function test_image_of_day_widget_can_use_shared_image_source_scope(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create();

        $ownedGallery = Gallery::create([
            'title' => 'Owned Image Pool',
            'slug' => 'owned-image-pool',
            'description' => 'Owned images',
            'visibility' => 'restricted',
            'owner_user_id' => $viewer->id,
        ]);
        $sharedGallery = Gallery::create([
            'title' => 'Shared Image Pool',
            'slug' => 'shared-image-pool',
            'description' => 'Shared images',
            'visibility' => 'restricted',
            'owner_user_id' => $owner->id,
        ]);

        \App\Models\GalleryPermission::create([
            'gallery_id' => $sharedGallery->id,
            'user_id' => $viewer->id,
            'permission' => 'view',
        ]);

        $ownedImage = Image::create([
            'owner_user_id' => $viewer->id,
            'original_filename' => 'owned-image.jpg',
            'stored_filename' => 'owned-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 2048,
            'checksum' => str_repeat('f', 64),
            'original_blob' => 'owned-image-binary',
            'metadata_json' => [],
        ]);
        $sharedImage = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'shared-image.jpg',
            'stored_filename' => 'shared-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 2048,
            'checksum' => str_repeat('1', 64),
            'original_blob' => 'shared-image-binary',
            'metadata_json' => [],
        ]);

        GalleryImage::create([
            'gallery_id' => $ownedGallery->id,
            'image_id' => $ownedImage->id,
            'sort_order' => 1,
        ]);
        GalleryImage::create([
            'gallery_id' => $sharedGallery->id,
            'image_id' => $sharedImage->id,
            'sort_order' => 1,
        ]);

        $viewer->homepage_widget_layout = [
            ['id' => 'image_of_day-1', 'type' => 'image_of_day', 'x' => 0, 'y' => 0, 'w' => 12, 'h' => 8],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 12, 'y' => 0, 'w' => 6, 'h' => 4],
        ];
        $viewer->save();

        $response = $this->actingAs($viewer)->putJson(route('home.widget.settings', ['widgetId' => 'image_of_day-1']), [
            'settings' => [
                'image_scope' => 'shared',
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.settings.image_scope', 'shared');
        $this->assertStringContainsString('shared-image.jpg', (string) $response->json('html'));
        $this->assertStringNotContainsString('owned-image.jpg', (string) $response->json('html'));
    }

    public function test_my_archives_widget_can_filter_by_archive_source(): void
    {
        $user = User::factory()->create();

        Gallery::create([
            'title' => 'Private Archive',
            'slug' => 'private-archive-filter',
            'description' => 'Private archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        Gallery::create([
            'title' => 'Public Archive',
            'slug' => 'public-archive-filter',
            'description' => 'Public archive',
            'visibility' => 'public',
            'owner_user_id' => $user->id,
        ]);

        $user->homepage_widget_layout = [
            ['id' => 'my_archives-1', 'type' => 'my_archives', 'x' => 0, 'y' => 0, 'w' => 12, 'h' => 10],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 12, 'y' => 0, 'w' => 6, 'h' => 4],
        ];
        $user->save();

        $response = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'my_archives-1']), [
            'settings' => [
                'archive_source' => 'public',
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.settings.archive_source', 'public');
        $this->assertStringContainsString('Public Archive', (string) $response->json('html'));
        $this->assertStringNotContainsString('Private Archive', (string) $response->json('html'));
    }

    public function test_random_image_widget_can_save_image_only_card_style(): void
    {
        $user = User::factory()->create();

        $user->homepage_widget_layout = [
            ['id' => 'image_of_day-1', 'type' => 'image_of_day', 'x' => 0, 'y' => 0, 'w' => 12, 'h' => 8],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 12, 'y' => 0, 'w' => 6, 'h' => 4],
        ];
        $user->save();

        $style = WidgetCardStyle::where('widget_type', 'image_of_day')
            ->where('slug', 'image-only')
            ->firstOrFail();

        $response = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'image_of_day-1']), [
            'style_slug' => 'image-only',
            'settings' => [
                'image_scope' => 'owned',
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.style_slug', 'image-only');
        $response->assertJsonPath('preference.settings.image_scope', 'owned');

        $this->assertDatabaseHas('home_widget_preferences', [
            'user_id' => $user->id,
            'widget_id' => 'image_of_day-1',
            'widget_type' => 'image_of_day',
            'widget_card_style_id' => $style->id,
        ]);
    }

    public function test_random_imagery_widget_can_use_owned_image_source_scope(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create();

        $ownedGallery = Gallery::create([
            'title' => 'Owned Image Pool',
            'slug' => 'owned-image-pool',
            'description' => 'Owned images',
            'visibility' => 'restricted',
            'owner_user_id' => $viewer->id,
        ]);
        $otherGallery = Gallery::create([
            'title' => 'Other Image Pool',
            'slug' => 'other-image-pool',
            'description' => 'Other images',
            'visibility' => 'public',
            'owner_user_id' => $owner->id,
        ]);

        $ownedImage = Image::create([
            'owner_user_id' => $viewer->id,
            'original_filename' => 'owned-image.jpg',
            'stored_filename' => 'owned-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 2048,
            'checksum' => str_repeat('e', 64),
            'original_blob' => 'owned-image-binary',
            'metadata_json' => [],
        ]);
        $otherImage = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'other-image.jpg',
            'stored_filename' => 'other-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 2048,
            'checksum' => str_repeat('d', 64),
            'original_blob' => 'other-image-binary',
            'metadata_json' => [],
        ]);

        GalleryImage::create([
            'gallery_id' => $ownedGallery->id,
            'image_id' => $ownedImage->id,
            'sort_order' => 1,
        ]);
        GalleryImage::create([
            'gallery_id' => $otherGallery->id,
            'image_id' => $otherImage->id,
            'sort_order' => 1,
        ]);

        $viewer->homepage_widget_layout = [
            ['id' => 'image_of_day-1', 'type' => 'image_of_day', 'x' => 0, 'y' => 0, 'w' => 12, 'h' => 8],
            ['id' => 'quick_upload-1', 'type' => 'quick_upload', 'x' => 12, 'y' => 0, 'w' => 6, 'h' => 4],
        ];
        $viewer->save();

        $response = $this->actingAs($viewer)->putJson(route('home.widget.settings', ['widgetId' => 'image_of_day-1']), [
            'settings' => [
                'image_scope' => 'owned',
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.settings.image_scope', 'owned');
        $this->assertStringContainsString('owned-image.jpg', (string) $response->json('html'));
        $this->assertStringNotContainsString('other-image.jpg', (string) $response->json('html'));
    }

    private function testJpegBinary(): string
    {
        $image = imagecreatetruecolor(4, 4);
        $fill = imagecolorallocate($image, 44, 180, 150);
        imagefilledrectangle($image, 0, 0, 3, 3, $fill);

        ob_start();
        imagejpeg($image, null, 85);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        return $binary;
    }
}
