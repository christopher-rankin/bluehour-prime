<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NestedArchivesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_nested_archives_eight_levels_deep(): void
    {
        $user = User::factory()->create();
        $parentGallery = null;
        $createdGalleries = collect();

        foreach (range(1, 8) as $level) {
            $response = $this->actingAs($user)->post(route('galleries.store'), [
                'title' => 'Nested Archive Level '.$level,
                'slug' => 'nested-archive-level-'.$level,
                'description' => 'Nested archive level '.$level,
                'visibility' => 'restricted',
                'parent_gallery_uuid_v7' => $parentGallery?->uuid_v7_text,
            ]);

            $gallery = Gallery::query()->where('slug', 'nested-archive-level-'.$level)->firstOrFail();

            $response->assertRedirect(route('galleries.show', $gallery));
            $this->assertSame($parentGallery?->uuid_v7_text, $gallery->parentGallery?->uuid_v7_text);

            $createdGalleries->push($gallery);
            $parentGallery = $gallery;
        }

        $deepestGallery = $createdGalleries->last();
        $this->assertCount(7, $deepestGallery->ancestorChain());

        $indexResponse = $this->actingAs($user)->get(route('galleries.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Nested Archive Level 1');
        $indexResponse->assertSee('Nested Archive Level 8');
        $widgetResponse = $this->actingAs($user)->getJson(route('galleries.widget', ['type' => 'archive_browser']));
        $widgetResponse->assertOk();
        $this->assertStringContainsString('Nested archive', (string) $widgetResponse->json('html'));

        $showResponse = $this->actingAs($user)->get(route('galleries.show', $createdGalleries->first()));
        $showResponse->assertOk();
        $showResponse->assertSee('Nested Archives');
        $showResponse->assertSee('New Nested Archive');
    }

    public function test_archive_cannot_be_moved_inside_its_own_descendant(): void
    {
        $user = User::factory()->create();
        $root = Gallery::create([
            'title' => 'Root Archive',
            'slug' => 'root-archive',
            'description' => 'Root',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);
        $child = Gallery::create([
            'title' => 'Child Archive',
            'slug' => 'child-archive',
            'description' => 'Child',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
            'parent_gallery_uuid_v7' => $root->uuid_v7,
        ]);
        Gallery::create([
            'title' => 'Grandchild Archive',
            'slug' => 'grandchild-archive',
            'description' => 'Grandchild',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
            'parent_gallery_uuid_v7' => $child->uuid_v7,
        ]);

        $response = $this->actingAs($user)
            ->from(route('galleries.edit', $root))
            ->put(route('galleries.update', $root), [
                'title' => $root->title,
                'slug' => $root->slug,
                'description' => $root->description,
                'visibility' => $root->visibility,
                'parent_gallery_uuid_v7' => $child->uuid_v7_text,
            ]);

        $response->assertRedirect(route('galleries.edit', $root));
        $response->assertSessionHasErrors([
            'parent_gallery_uuid_v7' => 'An archive cannot be moved inside one of its own nested archives.',
        ]);
        $this->assertNull($root->fresh()->parent_gallery_uuid_v7);
    }

    public function test_recycling_parent_archive_recycles_nested_descendants(): void
    {
        $user = User::factory()->create();
        $parentGallery = null;
        $createdGalleries = collect();

        foreach (range(1, 8) as $level) {
            $gallery = Gallery::create([
                'title' => 'Recycle Nested Level '.$level,
                'slug' => 'recycle-nested-level-'.$level,
                'description' => 'Recycle nested level '.$level,
                'visibility' => 'restricted',
                'owner_user_id' => $user->id,
                'parent_gallery_uuid_v7' => $parentGallery?->uuid_v7,
            ]);

            $createdGalleries->push($gallery);
            $parentGallery = $gallery;
        }

        $response = $this->actingAs($user)->delete(route('galleries.destroy', $createdGalleries->first()));

        $response->assertRedirect(route('galleries.index'));
        $response->assertSessionHas('status', 'Archive moved to the Recycle Bin. 7 nested archive(s) were moved with it.');

        foreach ($createdGalleries as $gallery) {
            $this->assertSoftDeleted('galleries', ['id' => $gallery->id]);
        }
    }
}
