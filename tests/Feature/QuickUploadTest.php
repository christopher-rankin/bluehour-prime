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
}
