<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class QuickUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_upload_creates_private_archive_and_adds_image(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('upload.quick'), [
                'image' => UploadedFile::fake()->image('enterprise.jpg', 1200, 800),
            ]);

        $response->assertOk();
        $response->assertJson([
            'uploaded' => true,
            'created_gallery' => true,
        ]);

        $gallery = Gallery::where('owner_user_id', $user->id)
            ->where('title', 'Quick Upload')
            ->first();

        $this->assertNotNull($gallery);
        $this->assertSame('restricted', $gallery->visibility);

        $image = Image::where('owner_user_id', $user->id)
            ->where('original_filename', 'enterprise.jpg')
            ->first();

        $this->assertNotNull($image);
        $this->assertDatabaseHas('gallery_images', [
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);
    }

    public function test_quick_upload_reuses_existing_quick_upload_archive(): void
    {
        $user = User::factory()->create();

        $gallery = Gallery::create([
            'title' => 'Quick Upload',
            'slug' => 'quick-upload',
            'description' => 'Existing archive',
            'visibility' => 'public',
            'owner_user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->post(route('upload.quick'), [
                'image' => UploadedFile::fake()->image('corridor.jpg', 900, 600),
            ]);

        $response->assertOk();
        $response->assertJson([
            'uploaded' => true,
            'created_gallery' => false,
        ]);

        $this->assertSame(1, Gallery::where('owner_user_id', $user->id)->where('title', 'Quick Upload')->count());
        $gallery->refresh();
        $this->assertSame('restricted', $gallery->visibility);
        $this->assertDatabaseCount('gallery_images', 1);
    }
}
