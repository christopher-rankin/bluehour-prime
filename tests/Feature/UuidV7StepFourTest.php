<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\GalleryPermission;
use App\Models\HomeWidgetPreference;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\QuickUploadDraft;
use App\Models\QuickUploadDraftVariant;
use App\Models\ThemeBackgroundAsset;
use App\Models\ThemeDefinition;
use App\Models\User;
use App\Models\WidgetCardStyle;
use App\Services\ArchiveStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UuidV7StepFourTest extends TestCase
{
    use RefreshDatabase;

    public function test_uuid_route_keys_are_used_for_user_image_and_quick_upload_routes(): void
    {
        $user = User::factory()->create();

        $image = Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'route-key.jpg',
            'stored_filename' => 'route-key.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('1', 64),
            'original_blob' => 'binary-image',
            'metadata_json' => [],
        ]);

        $draft = QuickUploadDraft::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'draft-route.jpg',
            'stored_filename' => 'draft-route.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('2', 64),
            'original_blob' => 'draft-binary',
            'metadata_json' => [],
        ]);

        $this->assertStringContainsString($user->uuid_v7_text, route('users.avatar', $user, false));
        $this->assertStringContainsString($image->uuid_v7_text, route('library.images.thumb', $image, false));
        $this->assertStringContainsString($draft->uuid_v7_text, route('upload.quick.draft.thumb', $draft, false));
    }

    public function test_uuid_relationships_are_the_runtime_foreign_keys(): void
    {
        $gallery = new Gallery();
        $image = new Image();
        $permission = new GalleryPermission();
        $galleryImage = new GalleryImage();
        $variant = new ImageVariant();
        $draft = new QuickUploadDraft();
        $draftVariant = new QuickUploadDraftVariant();
        $preference = new HomeWidgetPreference();
        $themeAsset = new ThemeBackgroundAsset();
        $theme = new ThemeDefinition();

        $this->assertSame('owner_user_uuid_v7', $gallery->owner()->getForeignKeyName());
        $this->assertSame('uuid_v7', $gallery->owner()->getOwnerKeyName());
        $this->assertSame('gallery_uuid_v7', $galleryImage->gallery()->getForeignKeyName());
        $this->assertSame('uuid_v7', $galleryImage->gallery()->getOwnerKeyName());
        $this->assertSame('image_uuid_v7', $galleryImage->image()->getForeignKeyName());
        $this->assertSame('uuid_v7', $galleryImage->image()->getOwnerKeyName());
        $this->assertSame('user_uuid_v7', $permission->user()->getForeignKeyName());
        $this->assertSame('uuid_v7', $permission->user()->getOwnerKeyName());
        $this->assertSame('image_uuid_v7', $variant->image()->getForeignKeyName());
        $this->assertSame('uuid_v7', $variant->image()->getOwnerKeyName());
        $this->assertSame('owner_user_uuid_v7', $image->owner()->getForeignKeyName());
        $this->assertSame('quick_upload_draft_uuid_v7', $draftVariant->draft()->getForeignKeyName());
        $this->assertSame('user_uuid_v7', $preference->user()->getForeignKeyName());
        $this->assertSame('widget_card_style_uuid_v7', $preference->cardStyle()->getForeignKeyName());
        $this->assertSame('image_uuid_v7', $themeAsset->image()->getForeignKeyName());
        $this->assertSame('theme_background_asset_uuid_v7', $theme->backgroundAsset()->getForeignKeyName());
    }

    public function test_bidirectional_uuid_sync_populates_bigint_foreign_keys_from_uuid_inputs(): void
    {
        $user = User::factory()->create();

        $image = new Image([
            'original_filename' => 'uuid-owned.jpg',
            'stored_filename' => 'uuid-owned.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('3', 64),
            'original_blob' => 'binary-image',
            'metadata_json' => [],
        ]);
        $image->forceFill([
            'owner_user_uuid_v7' => $user->uuid_v7,
        ])->save();

        $gallery = new Gallery([
            'title' => 'UUID Primary Archive',
            'slug' => 'uuid-primary-archive',
            'description' => 'UUID-only ownership',
            'visibility' => 'restricted',
        ]);
        $gallery->forceFill([
            'owner_user_uuid_v7' => $user->uuid_v7,
            'preview_image_source_image_uuid_v7' => $image->uuid_v7,
        ])->save();

        $permission = new GalleryPermission([
            'permission' => 'view',
        ]);
        $permission->forceFill([
            'gallery_uuid_v7' => $gallery->uuid_v7,
            'user_uuid_v7' => $user->uuid_v7,
        ])->save();

        $galleryImage = new GalleryImage([
            'sort_order' => 1,
        ]);
        $galleryImage->forceFill([
            'gallery_uuid_v7' => $gallery->uuid_v7,
            'image_uuid_v7' => $image->uuid_v7,
        ])->save();

        $variant = new ImageVariant([
            'variant_type' => 'thumb',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'uuid-owned-thumb.jpg',
            'width' => 320,
            'height' => 240,
            'filesize_bytes' => 4567,
            'binary_blob' => 'thumb-binary',
        ]);
        $variant->forceFill([
            'image_uuid_v7' => $image->uuid_v7,
        ])->save();

        $draft = new QuickUploadDraft([
            'original_filename' => 'uuid-draft.jpg',
            'stored_filename' => 'uuid-draft.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('4', 64),
            'original_blob' => 'draft-binary',
            'metadata_json' => [],
        ]);
        $draft->forceFill([
            'owner_user_uuid_v7' => $user->uuid_v7,
        ])->save();

        $draftVariant = new QuickUploadDraftVariant([
            'variant_type' => 'thumb',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'uuid-draft-thumb.jpg',
            'width' => 320,
            'height' => 240,
            'filesize_bytes' => 4567,
            'binary_blob' => 'draft-thumb-binary',
        ]);
        $draftVariant->forceFill([
            'quick_upload_draft_uuid_v7' => $draft->uuid_v7,
        ])->save();

        $style = WidgetCardStyle::create([
            'widget_type' => 'archive_viewer',
            'slug' => 'uuid-step-four',
            'label' => 'UUID Step Four',
            'description' => 'UUID-backed style',
            'is_default' => false,
        ]);

        $preference = new HomeWidgetPreference([
            'widget_id' => 'archive_viewer-1',
            'widget_type' => 'archive_viewer',
            'settings_json' => ['gallery_id' => $gallery->id],
        ]);
        $preference->forceFill([
            'user_uuid_v7' => $user->uuid_v7,
            'widget_card_style_uuid_v7' => $style->uuid_v7,
        ])->save();

        $themeAsset = new ThemeBackgroundAsset([
            'asset_key' => 'uuid-step-four',
            'label' => 'UUID Asset',
            'fit' => 'cover',
            'opacity' => '0.250',
            'blend_mode' => 'normal',
            'repeat_mode' => 'no-repeat',
            'header_enabled' => true,
            'content_enabled' => true,
            'is_active' => true,
        ]);
        $themeAsset->forceFill([
            'image_uuid_v7' => $image->uuid_v7,
        ])->save();

        $theme = new ThemeDefinition([
            'key' => 'uuid-step-four',
            'label' => 'UUID Step Four',
            'tokens' => ['bg' => '#000000'],
            'sort_order' => 99,
            'is_active' => true,
        ]);
        $theme->forceFill([
            'theme_background_asset_uuid_v7' => $themeAsset->uuid_v7,
        ])->save();

        $this->assertSame($user->id, $image->owner_user_id);
        $this->assertSame($user->id, $gallery->owner_user_id);
        $this->assertSame($image->id, $gallery->preview_image_source_image_id);
        $this->assertSame($gallery->id, $permission->gallery_id);
        $this->assertSame($user->id, $permission->user_id);
        $this->assertSame($gallery->id, $galleryImage->gallery_id);
        $this->assertSame($image->id, $galleryImage->image_id);
        $this->assertSame($image->id, $variant->image_id);
        $this->assertSame($user->id, $draft->owner_user_id);
        $this->assertSame($draft->id, $draftVariant->quick_upload_draft_id);
        $this->assertSame($user->id, $preference->user_id);
        $this->assertSame($style->id, $preference->widget_card_style_id);
        $this->assertSame($image->id, $themeAsset->image_id);
        $this->assertSame($themeAsset->id, $theme->theme_background_asset_id);
    }

    public function test_uuid_foreign_keys_can_be_mass_assigned_without_legacy_bigint_ids(): void
    {
        $user = User::factory()->create();

        $gallery = Gallery::create([
            'title' => 'Mass Assigned UUID Archive',
            'slug' => 'mass-assigned-uuid-archive',
            'description' => 'Created with UUID-only ownership',
            'visibility' => 'restricted',
            'owner_user_uuid_v7' => $user->uuid_v7,
        ]);

        $image = Image::create([
            'owner_user_uuid_v7' => $user->uuid_v7,
            'original_filename' => 'mass-assigned.jpg',
            'stored_filename' => 'mass-assigned.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('5', 64),
            'original_blob' => 'mass-assigned-binary',
            'metadata_json' => [],
        ]);

        $this->assertSame($user->id, $gallery->owner_user_id);
        $this->assertSame($user->uuid_v7, $gallery->owner_user_uuid_v7);
        $this->assertSame($user->id, $image->owner_user_id);
        $this->assertSame($user->uuid_v7, $image->owner_user_uuid_v7);
    }

    public function test_archive_stats_service_uses_uuid_backed_visibility_logic(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();

        $publicGallery = Gallery::create([
            'title' => 'Public UUID Archive',
            'slug' => 'public-uuid-archive',
            'description' => 'Public archive',
            'visibility' => 'public',
            'owner_user_id' => $owner->id,
        ]);

        $sharedGallery = Gallery::create([
            'title' => 'Shared UUID Archive',
            'slug' => 'shared-uuid-archive',
            'description' => 'Shared archive',
            'visibility' => 'restricted',
            'owner_user_id' => $owner->id,
        ]);

        GalleryPermission::create([
            'gallery_id' => $sharedGallery->id,
            'user_id' => $viewer->id,
            'permission' => 'view',
        ]);

        $ownedGallery = Gallery::create([
            'title' => 'Owned UUID Archive',
            'slug' => 'owned-uuid-archive',
            'description' => 'Owned archive',
            'visibility' => 'restricted',
            'owner_user_id' => $viewer->id,
        ]);

        foreach ([$publicGallery, $sharedGallery, $ownedGallery] as $index => $gallery) {
            $image = Image::create([
                'owner_user_id' => $gallery->owner_user_id,
                'original_filename' => "archive-{$index}.jpg",
                'stored_filename' => "archive-{$index}.jpg",
                'mime_type' => 'image/jpeg',
                'width' => 800,
                'height' => 600,
                'filesize_bytes' => 12345,
                'checksum' => str_repeat((string) ($index + 5), 64),
                'original_blob' => "binary-{$index}",
                'metadata_json' => [],
            ]);

            GalleryImage::create([
                'gallery_id' => $gallery->id,
                'image_id' => $image->id,
                'sort_order' => 1,
            ]);
        }

        $stats = app(ArchiveStatsService::class)->forUser($viewer);

        $this->assertSame(3, $stats['accessible_gallery_count']);
        $this->assertSame(3, $stats['accessible_image_count']);
    }
}
