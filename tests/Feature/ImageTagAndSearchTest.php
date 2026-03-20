<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImageTagAndSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_and_attach_custom_tag_from_image_viewer(): void
    {
        [$user, $gallery, $image] = $this->seedImage();

        $response = $this->actingAs($user)->post(route('images.tags.store', [$gallery, $image]), [
            'tag_name' => 'Favorite Shot',
        ]);

        $response->assertRedirect(route('images.show', [$gallery, $image]));

        $tag = Tag::query()->where('user_uuid_v7', $user->uuid_v7)->where('normalized_name', 'favorite shot')->firstOrFail();

        $this->assertDatabaseHas('image_tag_assignments', [
            'image_uuid_v7' => $image->uuid_v7,
            'tag_uuid_v7' => $tag->uuid_v7,
        ]);

        $pageResponse = $this->actingAs($user)->get(route('images.show', [$gallery, $image]));
        $pageResponse->assertOk();
        $pageResponse->assertSee('Favorite Shot');
    }

    public function test_owner_can_remove_attached_tag_from_image_viewer(): void
    {
        [$user, $gallery, $image] = $this->seedImage();

        $tag = Tag::query()->create([
            'user_uuid_v7' => $user->uuid_v7,
            'name' => 'Portfolio',
            'normalized_name' => 'portfolio',
        ]);
        $image->tags()->attach($tag->uuid_v7);

        $response = $this->actingAs($user)->delete(route('images.tags.destroy', [$gallery, $image, $tag]));

        $response->assertRedirect(route('images.show', [$gallery, $image]));

        $this->assertDatabaseMissing('image_tag_assignments', [
            'image_uuid_v7' => $image->uuid_v7,
            'tag_uuid_v7' => $tag->uuid_v7,
        ]);
    }

    public function test_image_search_widget_filters_results_by_archive_and_title(): void
    {
        $user = User::factory()->create();

        $galleryA = Gallery::create([
            'title' => 'Alpha Archive',
            'slug' => 'alpha-archive',
            'description' => 'Alpha archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $galleryB = Gallery::create([
            'title' => 'Beta Archive',
            'slug' => 'beta-archive',
            'description' => 'Beta archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $matchingImage = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'Alpha-Sunrise.jpg',
            'stored_filename' => 'alpha-sunrise.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 800,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('a', 64),
            'original_blob' => 'alpha-binary',
            'metadata_json' => [],
        ]);

        $nonMatchingImage = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'Winter-Evening.jpg',
            'stored_filename' => 'winter-evening.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 800,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('b', 64),
            'original_blob' => 'winter-binary',
            'metadata_json' => [],
        ]);

        GalleryImage::create([
            'gallery_id' => $galleryA->id,
            'image_id' => $matchingImage->id,
            'sort_order' => 1,
        ]);

        GalleryImage::create([
            'gallery_id' => $galleryB->id,
            'image_id' => $nonMatchingImage->id,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($user)->getJson(
            route('library.widget', ['type' => 'image_search']).'?search_title=Alpha&search_gallery_id='.$galleryA->id
        );

        $response->assertOk();
        $response->assertJsonPath('type', 'image_search');
        $html = (string) $response->json('html');
        $this->assertStringContainsString('Alpha-Sunrise.jpg', $html);
        $this->assertStringNotContainsString('Winter-Evening.jpg', $html);
        $this->assertStringContainsString('1 result', $html);
    }

    /**
     * @return array{0:User,1:Gallery,2:Image}
     */
    private function seedImage(): array
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Tagged Archive',
            'slug' => 'tagged-archive',
            'description' => 'Tagging test archive',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'tagged-image.jpg',
            'stored_filename' => 'tagged-image.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 800,
            'filesize_bytes' => 123456,
            'checksum' => str_repeat('c', 64),
            'original_blob' => 'tagged-binary',
            'metadata_json' => [],
        ]);

        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_id' => $image->id,
            'sort_order' => 1,
        ]);

        return [$user, $gallery, $image];
    }
}
