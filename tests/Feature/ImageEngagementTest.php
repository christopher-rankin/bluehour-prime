<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Image;
use App\Models\StarRating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImageEngagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_image_show_increments_tracked_view_count_in_metadata(): void
    {
        [$user, $gallery, $image] = $this->seedViewableImage();

        $response = $this->actingAs($user)->get(route('images.show', [$gallery, $image]));

        $response->assertOk();

        $image->refresh();
        $this->assertSame(1, data_get($image->metadata_json, '_bluehour.view_count'));
        $this->assertNotNull(data_get($image->metadata_json, '_bluehour.last_viewed_at'));
    }

    public function test_random_image_widget_renders_tooltip_and_tracks_display_views(): void
    {
        [$user, $gallery, $image] = $this->seedViewableImage();

        StarRating::create([
            'image_id' => $image->id,
            'image_uuid_v7' => $image->uuid_v7,
            'user_id' => $user->id,
            'user_uuid_v7' => $user->uuid_v7,
            'rating' => 4,
        ]);

        $user->homepage_widget_layout = [
            ['id' => 'image_of_day-1', 'type' => 'image_of_day', 'x' => 0, 'y' => 0, 'w' => 24, 'h' => 24, 'grid_version' => 3],
        ];
        $user->save();

        $response = $this->actingAs($user)->getJson(route('home.widget.instance', ['widgetId' => 'image_of_day-1']));

        $response->assertOk();
        $response->assertJsonPath('type', 'image_of_day');
        $html = (string) $response->json('html');
        $this->assertStringContainsString('Image: '.$image->original_filename, $html);
        $this->assertStringContainsString('Owner: '.$user->display_name, $html);
        $this->assertStringContainsString('Archive: '.$gallery->title, $html);
        $this->assertStringContainsString('Dimensions: 1200x800', $html);
        $this->assertStringContainsString('Average rating: ★★★★☆', html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $this->assertStringNotContainsString(' | Archive: '.$gallery->title, $html);

        $image->refresh();
        $this->assertSame(1, data_get($image->metadata_json, '_bluehour.view_count'));
    }

    public function test_authenticated_user_can_favorite_and_unfavorite_an_image(): void
    {
        [$user, $gallery, $image] = $this->seedViewableImage();

        $favoriteResponse = $this->actingAs($user)->post(route('images.favorite', [$gallery, $image]));
        $favoriteResponse->assertRedirect(route('images.show', [$gallery, $image]));

        $this->assertDatabaseHas('image_favorites', [
            'user_uuid_v7' => $user->uuid_v7,
            'image_uuid_v7' => $image->uuid_v7,
        ]);

        $unfavoriteResponse = $this->actingAs($user)->delete(route('images.unfavorite', [$gallery, $image]));
        $unfavoriteResponse->assertRedirect(route('images.show', [$gallery, $image]));

        $this->assertDatabaseMissing('image_favorites', [
            'user_uuid_v7' => $user->uuid_v7,
            'image_uuid_v7' => $image->uuid_v7,
        ]);
    }

    public function test_authenticated_user_can_favorite_and_unfavorite_a_gallery(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Nebula Survey',
            'slug' => 'nebula-survey',
            'description' => 'Shared observations.',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $favoriteResponse = $this->actingAs($user)->post(route('galleries.favorite', $gallery));
        $favoriteResponse->assertRedirect(route('galleries.show', $gallery));

        $this->assertDatabaseHas('gallery_favorites', [
            'user_uuid_v7' => $user->uuid_v7,
            'gallery_uuid_v7' => $gallery->uuid_v7,
        ]);

        $unfavoriteResponse = $this->actingAs($user)->delete(route('galleries.unfavorite', $gallery));
        $unfavoriteResponse->assertRedirect(route('galleries.show', $gallery));

        $this->assertDatabaseMissing('gallery_favorites', [
            'user_uuid_v7' => $user->uuid_v7,
            'gallery_uuid_v7' => $gallery->uuid_v7,
        ]);
    }

    public function test_recent_uploads_widget_markup_includes_detailed_tooltip(): void
    {
        [$user, $gallery, $image] = $this->seedViewableImage();

        StarRating::create([
            'image_id' => $image->id,
            'image_uuid_v7' => $image->uuid_v7,
            'user_id' => $user->id,
            'user_uuid_v7' => $user->uuid_v7,
            'rating' => 5,
        ]);

        $response = $this->actingAs($user)->getJson(route('home.widget', ['type' => 'recent_uploads']));

        $response->assertOk();
        $this->assertStringContainsString('Image: '.$image->original_filename, (string) $response->json('html'));
        $this->assertStringContainsString('Average rating: ★★★★★', (string) $response->json('html'));
        $this->assertStringContainsString('Archive: '.$gallery->title, (string) $response->json('html'));
        $this->assertStringContainsString('Owner: '.$user->display_name, (string) $response->json('html'));
        $this->assertStringContainsString('Dimensions: 1200x800', (string) $response->json('html'));
        $this->assertStringNotContainsString(' | Archive: '.$gallery->title, (string) $response->json('html'));
    }

    public function test_my_images_page_widgets_include_multiline_tooltips_with_dimensions(): void
    {
        [$user, $gallery, $image] = $this->seedViewableImage();

        $response = $this->actingAs($user)->getJson(
            route('library.widget', ['type' => 'image_search']).'?search_title=observation'
        );

        $response->assertOk();
        $this->assertStringContainsString('Image: '.$image->original_filename, (string) $response->json('html'));
        $this->assertStringContainsString('Archive: '.$gallery->title, (string) $response->json('html'));
        $this->assertStringContainsString('Owner: '.$user->display_name, (string) $response->json('html'));
        $this->assertStringContainsString('Dimensions: 1200x800', (string) $response->json('html'));
        $this->assertStringNotContainsString(' | Archive: '.$gallery->title, (string) $response->json('html'));
    }

    /**
     * @return array{0:User,1:Gallery,2:Image}
     */
    private function seedViewableImage(): array
    {
        $user = User::factory()->create();
        $gallery = Gallery::create([
            'title' => 'Public Test',
            'slug' => 'public-test',
            'description' => 'Visible archive.',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'observation.jpg',
            'stored_filename' => 'observation.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 800,
            'filesize_bytes' => 123456,
            'checksum' => str_repeat('a', 64),
            'original_blob' => 'binary-image',
            'metadata_json' => [],
        ]);

        GalleryImage::create([
            'gallery_id' => $gallery->id,
            'gallery_uuid_v7' => $gallery->uuid_v7,
            'image_id' => $image->id,
            'image_uuid_v7' => $image->uuid_v7,
            'sort_order' => 1,
            'caption' => null,
        ]);

        return [$user, $gallery, $image];
    }
}
