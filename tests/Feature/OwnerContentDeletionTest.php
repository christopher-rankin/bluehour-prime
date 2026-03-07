<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerContentDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_their_uploaded_image_and_files(): void
    {
        Storage::fake('local');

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
            'metadata_json' => [],
        ]);

        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'thumb',
            'stored_filename' => 'test-image-thumb.jpg',
            'width' => 420,
            'height' => 315,
            'filesize_bytes' => 4567,
        ]);
        ImageVariant::create([
            'image_id' => $image->id,
            'variant_type' => 'display',
            'stored_filename' => 'test-image-display.jpg',
            'width' => 1600,
            'height' => 1200,
            'filesize_bytes' => 8901,
        ]);

        Storage::disk('local')->put('original/test-image-original.jpg', 'original-bytes');
        Storage::disk('local')->put('thumb/test-image-thumb.jpg', 'thumb-bytes');
        Storage::disk('local')->put('display/test-image-display.jpg', 'display-bytes');

        $response = $this->actingAs($owner)
            ->delete(route('library.images.destroy', $image));

        $response->assertRedirect(route('library.index'));
        $this->assertDatabaseMissing('images', ['id' => $image->id]);
        $this->assertDatabaseMissing('image_variants', ['image_id' => $image->id]);
        Storage::disk('local')->assertMissing('original/test-image-original.jpg');
        Storage::disk('local')->assertMissing('thumb/test-image-thumb.jpg');
        Storage::disk('local')->assertMissing('display/test-image-display.jpg');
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
}
