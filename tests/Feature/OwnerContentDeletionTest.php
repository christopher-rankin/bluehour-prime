<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerContentDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_their_uploaded_image_and_files(): void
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
        $this->assertDatabaseMissing('images', ['id' => $image->id]);
        $this->assertDatabaseMissing('image_variants', ['image_id' => $image->id]);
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
        $homeResponse->assertSee('data-recent-upload-delete', false);

        $deleteResponse = $this->actingAs($owner)
            ->deleteJson(route('library.images.destroy', $image));

        $deleteResponse->assertOk();
        $deleteResponse->assertJson([
            'deleted' => true,
            'image_id' => $image->id,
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

    public function test_owner_can_delete_their_gallery(): void
    {
        $owner = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Owner Gallery',
            'slug' => 'owner-gallery',
            'description' => 'Owner test gallery',
            'visibility' => 'public',
            'owner_user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)
            ->delete(route('galleries.destroy', $gallery));

        $response->assertRedirect(route('galleries.index'));
        $this->assertDatabaseMissing('galleries', ['id' => $gallery->id]);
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
}
