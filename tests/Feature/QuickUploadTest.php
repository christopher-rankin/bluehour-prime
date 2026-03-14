<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\Image;
use App\Models\QuickUploadDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class QuickUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_upload_stages_image_without_creating_archive_until_apply(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('upload.quick'), [
                'image' => UploadedFile::fake()->image('enterprise.jpg', 1200, 800),
            ]);

        $response->assertOk();
        $response->assertJson([
            'staged' => true,
        ]);

        $this->assertDatabaseCount('quick_upload_drafts', 1);
        $this->assertDatabaseCount('quick_upload_draft_variants', 2);
        $this->assertDatabaseCount('images', 0);
        $this->assertDatabaseCount('gallery_images', 0);
    }

    public function test_quick_upload_apply_reuses_archive_and_saves_staged_images(): void
    {
        $user = User::factory()->create();

        $gallery = Gallery::create([
            'title' => 'Quick Upload',
            'slug' => 'quick-upload',
            'description' => 'Existing archive',
            'visibility' => 'public',
            'owner_user_id' => $user->id,
        ]);

        $this->actingAs($user)->post(route('upload.quick'), [
            'image' => UploadedFile::fake()->image('corridor.jpg', 900, 600),
        ]);

        $response = $this->actingAs($user)->post(route('upload.quick.apply'));
        $response->assertOk();
        $response->assertJson([
            'saved' => true,
            'saved_count' => 1,
        ]);

        $this->assertSame(1, Gallery::where('owner_user_id', $user->id)->where('title', 'Quick Upload')->count());
        $gallery->refresh();
        $this->assertSame('restricted', $gallery->visibility);
        $this->assertDatabaseCount('gallery_images', 1);
        $this->assertDatabaseHas('images', [
            'owner_user_id' => $user->id,
            'original_filename' => 'corridor.jpg',
        ]);
        $this->assertDatabaseCount('quick_upload_drafts', 0);

        $statsResponse = $this->actingAs($user)->getJson(route('home.stats'));
        $statsResponse->assertOk();
        $statsResponse->assertJson([
            'accessible_image_count_text' => '1',
        ]);
    }

    public function test_quick_upload_apply_can_target_a_selected_archive(): void
    {
        $user = User::factory()->create();

        $selectedGallery = Gallery::create([
            'title' => 'Ready Room',
            'slug' => 'ready-room',
            'description' => 'Direct destination',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $this->actingAs($user)->post(route('upload.quick'), [
            'image' => UploadedFile::fake()->image('corridor.jpg', 900, 600),
        ]);

        $response = $this->actingAs($user)->post(route('upload.quick.apply'), [
            'gallery_id' => $selectedGallery->id,
        ]);

        $response->assertOk();
        $response->assertJson([
            'saved' => true,
            'saved_count' => 1,
            'gallery' => [
                'id' => $selectedGallery->id,
                'title' => 'Ready Room',
            ],
        ]);

        $this->assertDatabaseHas('gallery_images', [
            'gallery_id' => $selectedGallery->id,
        ]);
        $this->assertSame(0, Gallery::where('owner_user_id', $user->id)->where('title', 'Quick Upload')->count());
    }

    public function test_quick_upload_cancel_discards_staged_images(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('upload.quick'), [
            'image' => UploadedFile::fake()->image('corridor.jpg', 900, 600),
        ]);

        $response = $this->actingAs($user)->post(route('upload.quick.cancel'));

        $response->assertOk();
        $response->assertJson([
            'cancelled' => true,
            'cancelled_count' => 1,
        ]);

        $this->assertDatabaseCount('quick_upload_drafts', 0);
        $this->assertDatabaseCount('quick_upload_draft_variants', 0);
        $this->assertDatabaseCount('images', 0);
        $this->assertDatabaseCount('gallery_images', 0);
    }

    public function test_quick_upload_can_discard_one_staged_image_without_clearing_the_rest(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('upload.quick'), [
            'image' => UploadedFile::fake()->image('one.jpg', 900, 600),
        ]);
        $this->actingAs($user)->post(route('upload.quick'), [
            'image' => UploadedFile::fake()->image('two.jpg', 900, 600),
        ]);

        $draftToDiscard = QuickUploadDraft::where('owner_user_id', $user->id)
            ->orderBy('id')
            ->first();

        $response = $this->actingAs($user)->post(route('upload.quick.draft.discard', $draftToDiscard));

        $response->assertOk();
        $response->assertJson([
            'discarded' => true,
            'draft_id' => $draftToDiscard->id,
            'draft_count' => 1,
        ]);

        $this->assertDatabaseMissing('quick_upload_drafts', [
            'id' => $draftToDiscard->id,
        ]);
        $this->assertDatabaseCount('quick_upload_drafts', 1);
        $this->assertDatabaseCount('quick_upload_draft_variants', 2);
    }

    public function test_quick_upload_rejects_staging_more_than_ten_images(): void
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

        $response = $this->actingAs($user)->post(route('upload.quick'), [
            'image' => UploadedFile::fake()->image('eleven.jpg', 900, 600),
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'message' => '10 staged uploads ready to apply. Apply or Cancel before uploading more.',
        ]);

        $this->assertDatabaseCount('quick_upload_drafts', 10);
    }
}
