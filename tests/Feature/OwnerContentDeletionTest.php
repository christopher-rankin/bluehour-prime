<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OwnerContentDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_move_their_uploaded_image_to_the_recycle_bin(): void
    {
        $owner = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'test-image.jpg',
            'stored_filename' => 'test-image-original.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('a', 64),
            'original_blob' => 'original-bytes',
            'metadata_json' => [],
        ]);

        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'thumb',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'test-image-thumb.jpg',
            'width' => 420,
            'height' => 315,
            'filesize_bytes' => 4567,
            'binary_blob' => 'thumb-bytes',
        ]);
        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'display',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'test-image-display.jpg',
            'width' => 1600,
            'height' => 1200,
            'filesize_bytes' => 8901,
            'binary_blob' => 'display-bytes',
        ]);

        $response = $this->actingAs($owner)
            ->delete(route('library.images.destroy', $image));

        $response->assertRedirect(route('library.index'));
        $this->assertSoftDeleted('images', ['id' => $image->id]);
        $this->assertDatabaseHas('image_variants', ['image_id' => $image->id]);
    }

    public function test_owner_can_delete_a_recent_upload_via_json_and_stats_update(): void
    {
        $owner = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Recent Uploads Gallery',
            'slug' => 'recent-uploads-gallery',
            'description' => 'Recent uploads test gallery',
            'visibility' => 'restricted',
            'owner_user_id' => $owner->id,
        ]);

        $image = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'recent-delete.jpg',
            'stored_filename' => 'recent-delete-original.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('d', 64),
            'original_blob' => 'original-delete-bytes',
            'metadata_json' => [],
        ]);

        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'thumb',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'recent-delete-thumb.jpg',
            'width' => 420,
            'height' => 315,
            'filesize_bytes' => 4567,
            'binary_blob' => 'thumb-delete-bytes',
        ]);
        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'display',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'recent-delete-display.jpg',
            'width' => 1600,
            'height' => 1200,
            'filesize_bytes' => 8901,
            'binary_blob' => 'display-delete-bytes',
        ]);
        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $homeResponse = $this->actingAs($owner)->get(route('home'));
        $homeResponse->assertOk();
        $widgetResponse = $this->actingAs($owner)->getJson(route('home.widget', ['type' => 'recent_uploads']));
        $widgetResponse->assertOk();
        $this->assertStringContainsString('data-image-delete', (string) $widgetResponse->json('html'));

        $deleteResponse = $this->actingAs($owner)
            ->deleteJson(route('library.images.destroy', $image));

        $deleteResponse->assertOk();
        $deleteResponse->assertJson([
            'deleted' => true,
            'recycled' => true,
            'image_id' => $image->id,
            'accessible_image_count_text' => '0',
        ]);

        $statsResponse = $this->actingAs($owner)->getJson(route('home.stats'));
        $statsResponse->assertOk();
        $statsResponse->assertJson([
            'accessible_image_count_text' => '0',
        ]);
    }

    public function test_non_owner_cannot_delete_someone_elses_image(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $image = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'locked-image.jpg',
            'stored_filename' => 'locked-image-original.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('b', 64),
            'original_blob' => 'locked-original-bytes',
            'metadata_json' => [],
        ]);

        $response = $this->actingAs($other)
            ->delete(route('library.images.destroy', $image));

        $response->assertForbidden();
        $this->assertDatabaseHas('images', ['id' => $image->id]);
    }

    public function test_owner_can_move_their_gallery_to_the_recycle_bin_and_recycle_orphaned_images(): void
    {
        $owner = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Owner Gallery',
            'slug' => 'owner-gallery',
            'description' => 'Owner test gallery',
            'visibility' => 'public',
            'owner_user_id' => $owner->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'gallery-owned.jpg',
            'stored_filename' => 'gallery-owned.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('f', 64),
            'original_blob' => 'gallery-owned-bytes',
            'metadata_json' => [],
        ]);
        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($owner)
            ->delete(route('galleries.destroy', $gallery));

        $response->assertRedirect(route('galleries.index'));
        $this->assertSoftDeleted('galleries', ['id' => $gallery->id]);
        $this->assertSoftDeleted('images', ['id' => $image->id]);
    }

    public function test_non_owner_cannot_delete_someone_elses_gallery(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Protected Gallery',
            'slug' => 'protected-gallery',
            'description' => 'Protected',
            'visibility' => 'public',
            'owner_user_id' => $owner->id,
        ]);

        $response = $this->actingAs($other)
            ->delete(route('galleries.destroy', $gallery));

        $response->assertForbidden();
        $this->assertDatabaseHas('galleries', ['id' => $gallery->id]);
    }

    public function test_gallery_delete_keeps_images_that_still_belong_to_other_live_archives(): void
    {
        $owner = User::factory()->create();
        $primaryGallery = Gallery::create([
            'title' => 'Primary Gallery',
            'slug' => 'primary-gallery',
            'description' => 'Primary',
            'visibility' => 'restricted',
            'owner_user_id' => $owner->id,
        ]);
        $secondaryGallery = Gallery::create([
            'title' => 'Secondary Gallery',
            'slug' => 'secondary-gallery',
            'description' => 'Secondary',
            'visibility' => 'restricted',
            'owner_user_id' => $owner->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'shared-image.jpg',
            'stored_filename' => 'shared-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('9', 64),
            'original_blob' => 'shared-image-bytes',
            'metadata_json' => [],
        ]);

        GalleryImage::create([
            'gallery_id' => $primaryGallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);
        GalleryImage::create([
            'gallery_id' => $secondaryGallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($owner)
            ->delete(route('galleries.destroy', $primaryGallery));

        $response->assertRedirect(route('galleries.index'));
        $this->assertSoftDeleted('galleries', ['id' => $primaryGallery->id]);
        $this->assertDatabaseHas('images', [
            'id' => $image->id,
            'deleted_at' => null,
        ]);
    }

    public function test_image_variants_and_downloads_are_served_from_database_blobs(): void
    {
        $owner = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Blob Gallery',
            'slug' => 'blob-gallery',
            'description' => 'Blob-backed image test',
            'visibility' => 'public',
            'owner_user_id' => $owner->id,
        ]);

        $image = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'blob-test.jpg',
            'stored_filename' => 'blob-test-original.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 16,
            'checksum' => str_repeat('c', 64),
            'original_blob' => 'original-blob-data',
            'metadata_json' => [],
        ]);

        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'thumb',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'blob-test-thumb.jpg',
            'width' => 420,
            'height' => 315,
            'filesize_bytes' => 12,
            'binary_blob' => 'thumb-blob',
        ]);

        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $variantResponse = $this->actingAs($owner)
            ->get(route('images.variant', [$gallery, $image, 'thumb']));
        $variantResponse->assertOk();
        $variantResponse->assertHeader('Content-Type', 'image/jpeg');
        $variantResponse->assertContent('thumb-blob');

        $downloadResponse = $this->actingAs($owner)
            ->get(route('images.download', [$gallery, $image]));
        $downloadResponse->assertOk();
        $downloadResponse->assertDownload('blob-test.jpg');
    }

    public function test_recycle_bin_page_lists_images_by_most_recent_recycled_time(): void
    {
        $owner = User::factory()->create();
        $older = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'older-recycled.jpg',
            'stored_filename' => 'older-recycled.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('7', 64),
            'original_blob' => 'older-recycled-bytes',
            'metadata_json' => [],
        ]);
        $newer = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'newer-recycled.jpg',
            'stored_filename' => 'newer-recycled.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('8', 64),
            'original_blob' => 'newer-recycled-bytes',
            'metadata_json' => [],
        ]);
        $live = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'still-live.jpg',
            'stored_filename' => 'still-live.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('6', 64),
            'original_blob' => 'still-live-bytes',
            'metadata_json' => [],
        ]);

        $older->delete();
        $newer->delete();

        Image::withTrashed()->where('id', $older->id)->update([
            'deleted_at' => Carbon::now()->subMinutes(15),
        ]);
        Image::withTrashed()->where('id', $newer->id)->update([
            'deleted_at' => Carbon::now()->subMinutes(2),
        ]);

        $response = $this->actingAs($owner)->get(route('library.recycle-bin'));

        $response->assertOk();
        $response->assertSee('Image Recycle Bin');
        $response->assertSeeInOrder([
            'newer-recycled.jpg',
            'older-recycled.jpg',
        ]);
        $response->assertDontSee('still-live.jpg');
    }

    public function test_owner_can_empty_their_image_recycle_bin(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownedTrashed = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'owned-trashed.jpg',
            'stored_filename' => 'owned-trashed.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('1', 64),
            'original_blob' => 'owned-trashed-bytes',
            'metadata_json' => [],
        ]);
        $otherTrashed = Image::create([
            'owner_user_id' => $other->id,
            'original_filename' => 'other-trashed.jpg',
            'stored_filename' => 'other-trashed.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('2', 64),
            'original_blob' => 'other-trashed-bytes',
            'metadata_json' => [],
        ]);
        $live = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'owned-live.jpg',
            'stored_filename' => 'owned-live.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('3', 64),
            'original_blob' => 'owned-live-bytes',
            'metadata_json' => [],
        ]);

        $ownedTrashed->delete();
        $otherTrashed->delete();

        $response = $this->actingAs($owner)
            ->from(route('library.recycle-bin'))
            ->post(route('library.recycle-bin.empty'));

        $response->assertRedirect(route('library.recycle-bin'));
        $this->assertDatabaseMissing('images', ['id' => $ownedTrashed->id]);
        $this->assertSoftDeleted('images', ['id' => $otherTrashed->id]);
        $this->assertDatabaseHas('images', ['id' => $live->id]);
    }

    public function test_owner_can_restore_a_recycled_image_to_its_previous_archive_membership(): void
    {
        $owner = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Restore Gallery',
            'slug' => 'restore-gallery',
            'description' => 'Restore test gallery',
            'visibility' => 'restricted',
            'owner_user_id' => $owner->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'restore-me.jpg',
            'stored_filename' => 'restore-me.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('4', 64),
            'original_blob' => 'restore-me-bytes',
            'metadata_json' => [],
        ]);

        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        $this->actingAs($owner)->delete(route('library.images.destroy', $image));
        $this->assertSoftDeleted('images', ['id' => $image->id]);

        $response = $this->actingAs($owner)
            ->post(route('library.images.restore', $image));

        $response->assertRedirect(route('library.recycle-bin'));
        $this->assertDatabaseHas('images', [
            'id' => $image->id,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('gallery_images', [
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
        ]);

        $galleryResponse = $this->actingAs($owner)->get(route('galleries.show', $gallery));
        $galleryResponse->assertOk();
        $galleryResponse->assertSee('restore-me.jpg');
    }

    public function test_recycle_bin_page_shows_restore_glyph_for_recycled_images(): void
    {
        $owner = User::factory()->create();
        $image = Image::create([
            'owner_user_id' => $owner->id,
            'original_filename' => 'restore-icon.jpg',
            'stored_filename' => 'restore-icon.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 900,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('5', 64),
            'original_blob' => 'restore-icon-bytes',
            'metadata_json' => [],
        ]);

        $image->delete();

        $response = $this->actingAs($owner)->get(route('library.recycle-bin'));

        $response->assertOk();
        $response->assertSee('data-image-restore', false);
        $response->assertSee(route('library.images.restore', $image), false);
    }
}
