<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\QuickUploadDraft;
use App\Models\QuickUploadDraftVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UuidV7StepThreeTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_edit_route_accepts_uuid_v7_identifier(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'UUID Archive',
            'slug' => 'uuid-archive',
            'description' => 'Route binding test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get('/archives/'.$gallery->uuid_v7_text.'/edit');

        $response->assertOk();
        $response->assertSee('Edit Archive Entry');
    }

    public function test_admin_user_edit_route_accepts_uuid_v7_identifier(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $response = $this->actingAs($admin)->get('/admin/users/'.$user->uuid_v7_text.'/edit');

        $response->assertOk();
        $response->assertSee((string) $user->email);
    }

    public function test_library_image_thumb_route_accepts_uuid_v7_identifier(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'thumb-route.jpg',
            'stored_filename' => 'thumb-route.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('1', 64),
            'original_blob' => 'original-image-binary',
            'metadata_json' => [],
        ]);

        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'thumb',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'thumb-route-thumb.jpg',
            'width' => 320,
            'height' => 240,
            'filesize_bytes' => 4567,
            'binary_blob' => 'thumb-binary',
        ]);

        $response = $this->actingAs($user)->get('/library/images/'.$image->uuid_v7_text.'/thumb');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame('thumb-binary', $response->getContent());
    }

    public function test_quick_upload_draft_routes_accept_uuid_v7_identifier(): void
    {
        $user = User::factory()->create();
        $draft = QuickUploadDraft::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'draft-route.jpg',
            'stored_filename' => 'draft-route.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('2', 64),
            'original_blob' => 'draft-image-binary',
            'metadata_json' => [],
        ]);

        QuickUploadDraftVariant::create([
            'quick_upload_draft_id' => $draft->id,
            'variant_type' => 'thumb',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'draft-route-thumb.jpg',
            'width' => 320,
            'height' => 240,
            'filesize_bytes' => 4567,
            'binary_blob' => 'draft-thumb-binary',
        ]);

        $thumbResponse = $this->actingAs($user)->get('/upload/quick/drafts/'.$draft->uuid_v7_text.'/thumb');
        $thumbResponse->assertOk();
        $this->assertSame('draft-thumb-binary', $thumbResponse->getContent());

        $discardResponse = $this->actingAs($user)->post('/upload/quick/drafts/'.$draft->uuid_v7_text.'/discard');
        $discardResponse->assertOk();
        $discardResponse->assertJsonPath('draft_uuid_v7', $draft->uuid_v7_text);
        $this->assertDatabaseMissing('quick_upload_drafts', ['id' => $draft->id]);
    }

    public function test_home_widget_settings_accept_gallery_uuid_v7_only(): void
    {
        $user = User::factory()->create([
            'homepage_widget_layout' => [
                ['id' => 'archive_viewer-1', 'type' => 'archive_viewer', 'x' => 0, 'y' => 0, 'w' => 12, 'h' => 12],
            ],
        ]);

        $gallery = Gallery::create([
            'title' => 'UUID Widget Archive',
            'slug' => 'uuid-widget-archive',
            'description' => 'Widget UUID test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->putJson(route('home.widget.settings', ['widgetId' => 'archive_viewer-1']), [
            'settings' => [
                'gallery_uuid_v7' => $gallery->uuid_v7_text,
                'title_mode' => 'gallery',
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('preference.settings.gallery_id', $gallery->id);
        $response->assertJsonPath('preference.settings.gallery_uuid_v7', $gallery->uuid_v7_text);
    }

    public function test_quick_upload_apply_accepts_gallery_uuid_v7_only(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'UUID Apply Archive',
            'slug' => 'uuid-apply-archive',
            'description' => 'Quick upload UUID target',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        QuickUploadDraft::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'draft-apply.jpg',
            'stored_filename' => 'draft-apply.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('3', 64),
            'original_blob' => $this->tinyJpegBinary(),
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($user)->postJson(route('upload.quick.apply'), [
            'gallery_uuid_v7' => $gallery->uuid_v7_text,
        ]);

        $response->assertOk();
        $response->assertJsonPath('gallery.id', $gallery->id);
        $response->assertJsonPath('gallery.uuid_v7', $gallery->uuid_v7_text);
        $this->assertDatabaseHas('gallery_images', [
            'gallery_id' => $gallery->id,
        ]);
    }

    public function test_upload_store_accepts_gallery_uuid_v7s_only(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'UUID Bulk Upload Archive',
            'slug' => 'uuid-bulk-upload-archive',
            'description' => 'Bulk upload UUID target',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->post(route('upload.store'), [
            'images' => [UploadedFile::fake()->image('uuid-store.jpg', 800, 600)],
            'gallery_uuid_v7s' => [$gallery->uuid_v7_text],
        ]);

        $response->assertRedirect(route('library.index'));

        $image = Image::query()->latest('id')->firstOrFail();
        $this->assertDatabaseHas('gallery_images', [
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
        ]);
    }

    public function test_upload_store_requires_at_least_one_archive_selection(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from(route('upload.create'))->post(route('upload.store'), [
            'images' => [UploadedFile::fake()->image('orphaned.jpg', 800, 600)],
            'gallery_ids' => [],
        ]);

        $response->assertRedirect(route('upload.create'));
        $response->assertSessionHasErrors([
            'gallery_ids' => 'Select at least one archive for this upload.',
        ]);
        $this->assertDatabaseCount('images', 0);
    }

    public function test_upload_store_returns_json_payload_for_ajax_uploads(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'AJAX Upload Archive',
            'slug' => 'ajax-upload-archive',
            'description' => 'AJAX upload archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->withHeaders([
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->post(route('upload.store'), [
                'images' => [UploadedFile::fake()->image('ajax-upload.jpg', 800, 600)],
                'gallery_uuid_v7s' => [$gallery->uuid_v7_text],
            ]);

        $response->assertOk();
        $response->assertJsonPath('uploaded', true);
        $response->assertJsonPath('created_count', 1);
        $response->assertJsonPath('redirect_url', route('library.index'));
    }

    public function test_library_gallery_assignment_accepts_gallery_uuid_v7_with_image_uuid_route(): void
    {
        $user = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'library-uuid.jpg',
            'stored_filename' => 'library-uuid.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('4', 64),
            'original_blob' => 'library-image-binary',
            'metadata_json' => [],
        ]);
        $gallery = Gallery::create([
            'title' => 'Library UUID Archive',
            'slug' => 'library-uuid-archive',
            'description' => 'Library relationship UUID test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->post('/library/images/'.$image->uuid_v7_text.'/galleries', [
            'gallery_uuid_v7s' => [$gallery->uuid_v7_text],
        ]);

        $response->assertRedirect(route('library.index'));
        $this->assertDatabaseHas('gallery_images', [
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
        ]);
    }

    public function test_account_background_gallery_images_accept_uuid_query_identifiers(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Background UUID Archive',
            'slug' => 'background-uuid-archive',
            'description' => 'Background UUID test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'background-uuid.jpg',
            'stored_filename' => 'background-uuid.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('5', 64),
            'original_blob' => 'background-image-binary',
            'metadata_json' => [],
        ]);

        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'thumb',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'background-thumb.jpg',
            'width' => 320,
            'height' => 240,
            'filesize_bytes' => 4567,
            'binary_blob' => 'background-thumb-binary',
        ]);

        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($user)->getJson(route('account.background.gallery-images', [
            'gallery_uuid_v7' => $gallery->uuid_v7_text,
            'selected_image_uuid_v7' => $image->uuid_v7_text,
        ]));

        $response->assertOk();
        $response->assertJsonPath('gallery_id', $gallery->id);
        $this->assertStringContainsString('background-uuid.jpg', (string) $response->json('html'));
    }

    public function test_account_update_accepts_background_image_uuid_v7_only(): void
    {
        $user = User::factory()->create([
            'title' => 'Mr.',
            'first_name' => 'Chris',
            'last_name' => 'Tester',
            'display_name' => 'Chris Tester',
            'theme_preference' => 'bluehour-atlas',
        ]);
        $gallery = Gallery::create([
            'title' => 'Account UUID Archive',
            'slug' => 'account-uuid-archive',
            'description' => 'Account UUID background test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'account-uuid.jpg',
            'stored_filename' => 'account-uuid.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('6', 64),
            'original_blob' => 'account-image-binary',
            'metadata_json' => [],
        ]);

        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($user)->put(route('account.update'), [
            'title' => 'Mr.',
            'first_name' => 'Chris',
            'last_name' => 'Tester',
            'email' => $user->email,
            'theme_preference' => 'bluehour-atlas',
            'avatar_source' => 'none',
            'background_source' => 'image',
            'background_gallery_uuid_v7' => $gallery->uuid_v7_text,
            'background_image_uuid_v7' => $image->uuid_v7_text,
        ]);

        $response->assertRedirect(route('account.edit'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'background_image_id' => $image->id,
        ]);
    }

    public function test_gallery_store_accepts_uuid_v7_permission_and_preview_identifiers(): void
    {
        $owner = User::factory()->create();
        $permitted = User::factory()->create();
        $sourceGallery = Gallery::create([
            'title' => 'Preview Source Archive',
            'slug' => 'preview-source-archive',
            'description' => 'Source archive for preview upload',
            'visibility' => 'restricted',
            'owner_user_id' => $owner->id,
        ]);

        $uploadResponse = $this->actingAs($owner)->post(route('upload.store'), [
            'images' => [UploadedFile::fake()->image('preview-source.jpg', 800, 600)],
            'gallery_uuid_v7s' => [$sourceGallery->uuid_v7_text],
        ]);

        $uploadResponse->assertRedirect(route('library.index'));

        $image = Image::query()->latest('id')->firstOrFail();

        $response = $this->actingAs($owner)->post(route('galleries.store'), [
            'title' => 'UUID Form Archive',
            'slug' => 'uuid-form-archive',
            'description' => 'Form UUID test',
            'visibility' => 'restricted',
            'permitted_user_uuid_v7s' => [$permitted->uuid_v7_text],
            'preview_mode' => 'library',
            'preview_image_uuid_v7' => $image->uuid_v7_text,
        ]);

        $response->assertRedirect();

        $gallery = Gallery::query()->where('slug', 'uuid-form-archive')->firstOrFail();

        $this->assertDatabaseHas('gallery_permissions', [
            'gallery_id' => $gallery->id,
            'user_id' => $permitted->id,
        ]);
        $this->assertSame($image->id, $gallery->preview_image_source_image_id);
    }

    public function test_gallery_update_accepts_uuid_v7_permission_and_preview_identifiers(): void
    {
        $owner = User::factory()->create();
        $permitted = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'UUID Editable Archive',
            'slug' => 'uuid-editable-archive',
            'description' => 'Initial description',
            'visibility' => 'restricted',
            'owner_user_id' => $owner->id,
        ]);

        $uploadResponse = $this->actingAs($owner)->post(route('upload.store'), [
            'images' => [UploadedFile::fake()->image('updated-preview-source.jpg', 800, 600)],
            'gallery_uuid_v7s' => [$gallery->uuid_v7_text],
        ]);

        $uploadResponse->assertRedirect(route('library.index'));
        $image = Image::query()->latest('id')->firstOrFail();

        $response = $this->actingAs($owner)->put(route('galleries.update', $gallery->uuid_v7_text), [
            'title' => 'UUID Editable Archive Updated',
            'slug' => 'uuid-editable-archive-updated',
            'description' => 'Updated description',
            'visibility' => 'restricted',
            'permitted_user_uuid_v7s' => [$permitted->uuid_v7_text],
            'preview_mode' => 'library',
            'preview_image_uuid_v7' => $image->uuid_v7_text,
        ]);

        $response->assertRedirect(route('galleries.show', $gallery->fresh()));
        $gallery->refresh();

        $this->assertSame($image->id, $gallery->preview_image_source_image_id);
        $this->assertDatabaseHas('gallery_permissions', [
            'gallery_id' => $gallery->id,
            'user_id' => $permitted->id,
        ]);
    }

    private function tinyJpegBinary(): string
    {
        $canvas = imagecreatetruecolor(16, 16);
        $color = imagecolorallocate($canvas, 80, 120, 180);
        imagefill($canvas, 0, 0, $color);

        ob_start();
        imagejpeg($canvas, null, 75);
        $binary = (string) ob_get_clean();
        imagedestroy($canvas);

        return $binary;
    }
}
