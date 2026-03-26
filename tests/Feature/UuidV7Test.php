<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\QuickUploadDraft;
use App\Models\ThemeDefinition;
use App\Models\User;
use App\Support\UuidV7;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UuidV7Test extends TestCase
{
    use RefreshDatabase;

    private const CORE_TABLES = [
        'users',
        'galleries',
        'gallery_permissions',
        'images',
        'image_variants',
        'gallery_images',
        'comments',
        'star_ratings',
        'anon_votes',
        'gallery_metadata_configs',
        'quick_upload_drafts',
        'quick_upload_draft_variants',
        'widget_card_styles',
        'home_widget_preferences',
        'theme_background_assets',
        'theme_definitions',
    ];

    private const FOREIGN_UUID_COLUMNS = [
        'users' => ['background_image_uuid_v7'],
        'galleries' => ['owner_user_uuid_v7', 'preview_image_source_image_uuid_v7'],
        'gallery_permissions' => ['gallery_uuid_v7', 'user_uuid_v7'],
        'images' => ['owner_user_uuid_v7'],
        'image_variants' => ['image_uuid_v7'],
        'gallery_images' => ['gallery_uuid_v7', 'image_uuid_v7'],
        'comments' => ['image_uuid_v7', 'user_uuid_v7'],
        'star_ratings' => ['image_uuid_v7', 'user_uuid_v7'],
        'anon_votes' => ['image_uuid_v7'],
        'gallery_metadata_configs' => ['gallery_uuid_v7'],
        'quick_upload_drafts' => ['owner_user_uuid_v7'],
        'quick_upload_draft_variants' => ['quick_upload_draft_uuid_v7'],
        'home_widget_preferences' => ['user_uuid_v7', 'widget_card_style_uuid_v7'],
        'theme_background_assets' => ['image_uuid_v7'],
        'theme_definitions' => ['theme_background_asset_uuid_v7'],
    ];

    public function test_migration_backfills_uuid_v7_for_existing_seeded_rows(): void
    {
        $themes = ThemeDefinition::query()->orderBy('id')->get();

        $this->assertNotEmpty($themes);

        foreach ($themes as $theme) {
            $this->assertSame(16, strlen((string) $theme->uuid_v7));
            $this->assertMatchesRegularExpression(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
                (string) UuidV7::binaryToString($theme->uuid_v7)
            );
        }
    }

    public function test_new_core_rows_receive_uuid_v7_values_on_create(): void
    {
        $user = User::factory()->create();

        $gallery = Gallery::create([
            'title' => 'UUID Ready Archive',
            'slug' => 'uuid-ready-archive',
            'description' => 'Core table UUID test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
        ]);

        $draft = QuickUploadDraft::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'uuid-draft.jpg',
            'stored_filename' => 'uuid-draft.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('a', 64),
            'original_blob' => 'draft-binary',
            'metadata_json' => [],
        ]);

        foreach ([$user, $gallery, $draft] as $record) {
            $this->assertSame(16, strlen((string) $record->uuid_v7));
            $this->assertMatchesRegularExpression(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
                (string) UuidV7::binaryToString($record->uuid_v7)
            );
        }
    }

    public function test_mysql_generated_uuid_v7_text_column_matches_binary_value(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('MySQL/MariaDB generated UUIDv7 text columns are not available on this driver.');
        }

        $user = User::factory()->create();

        $lookedUpId = DB::table('users')
            ->where('uuid_v7_text', $user->uuid_v7_text)
            ->value('id');

        $this->assertSame(UuidV7::binaryToString($user->uuid_v7), $user->uuid_v7_text);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            (string) $user->uuid_v7_text
        );
        $this->assertSame($user->id, $lookedUpId);
    }

    public function test_multiple_new_rows_receive_distinct_uuid_v7_values(): void
    {
        $users = User::factory()->count(12)->create();

        $binaryValues = $users->pluck('uuid_v7')->filter()->map(fn ($value) => bin2hex((string) $value));

        $this->assertCount(12, $binaryValues);
        $this->assertCount(12, $binaryValues->unique());

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $textValues = $users->pluck('uuid_v7_text')->filter();

            $this->assertCount(12, $textValues);
            $this->assertCount(12, $textValues->unique());
        }
    }

    public function test_all_core_tables_have_uuid_v7_columns_after_step_one(): void
    {
        foreach (self::CORE_TABLES as $tableName) {
            $this->assertTrue(
                Schema::hasColumn($tableName, 'uuid_v7'),
                "Expected {$tableName}.uuid_v7 to exist after step 1."
            );

            if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $this->assertTrue(
                    Schema::hasColumn($tableName, 'uuid_v7_text'),
                    "Expected {$tableName}.uuid_v7_text to exist on MySQL/MariaDB after step 1."
                );
            }
        }
    }

    public function test_all_uuid_foreign_key_columns_exist_after_step_two(): void
    {
        foreach (self::FOREIGN_UUID_COLUMNS as $tableName => $columns) {
            foreach ($columns as $column) {
                $this->assertTrue(
                    Schema::hasColumn($tableName, $column),
                    "Expected {$tableName}.{$column} to exist after step 2."
                );
            }
        }
    }

    public function test_hot_dashboard_and_gallery_tables_have_uuid_optimized_indexes(): void
    {
        $expectedIndexes = [
            'home_widget_preferences' => [
                'home_widget_preferences_user_uuid_v7_page_key_widget_id_index' => ['user_uuid_v7', 'page_key', 'widget_id'],
                'home_widget_preferences_user_uuid_v7_page_key_widget_type_index' => ['user_uuid_v7', 'page_key', 'widget_type'],
            ],
            'gallery_permissions' => [
                'gallery_permissions_gallery_uuid_v7_user_uuid_v7_index' => ['gallery_uuid_v7', 'user_uuid_v7'],
            ],
            'gallery_images' => [
                'gallery_images_gallery_uuid_v7_image_uuid_v7_index' => ['gallery_uuid_v7', 'image_uuid_v7'],
                'gallery_images_image_uuid_v7_gallery_uuid_v7_index' => ['image_uuid_v7', 'gallery_uuid_v7'],
                'gallery_images_gallery_uuid_v7_sort_order_index' => ['gallery_uuid_v7', 'sort_order'],
            ],
        ];

        foreach ($expectedIndexes as $table => $indexes) {
            $tableIndexes = $this->tableIndexes($table);

            foreach ($indexes as $indexName => $columns) {
                $this->assertArrayHasKey($indexName, $tableIndexes, "Expected {$table}.{$indexName} to exist.");
                $this->assertSame($columns, $tableIndexes[$indexName], "Unexpected columns for {$table}.{$indexName}.");
            }
        }
    }

    public function test_foreign_uuid_v7_columns_are_populated_for_representative_relationships(): void
    {
        $user = User::factory()->create();

        $image = \App\Models\Image::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'uuid-owner.jpg',
            'stored_filename' => 'uuid-owner.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 1200,
            'height' => 800,
            'filesize_bytes' => 123456,
            'checksum' => str_repeat('b', 64),
            'original_blob' => 'binary-image',
            'metadata_json' => [],
        ]);

        $gallery = Gallery::create([
            'title' => 'UUID-linked Gallery',
            'slug' => 'uuid-linked-gallery',
            'description' => 'Step 2 relationship test',
            'visibility' => 'restricted',
            'owner_user_id' => $user->id,
            'preview_image_source_image_id' => $image->id,
        ]);

        $permission = \App\Models\GalleryPermission::create([
            'gallery_id' => $gallery->id,
            'user_id' => $user->id,
            'permission' => 'view',
        ]);

        $style = \App\Models\WidgetCardStyle::create([
            'widget_type' => 'archive_viewer',
            'slug' => 'uuid-test-style',
            'label' => 'UUID Test Style',
            'description' => 'Step 2 widget style',
            'is_default' => false,
        ]);

        $preference = \App\Models\HomeWidgetPreference::create([
            'user_id' => $user->id,
            'widget_id' => 'archive_viewer-1',
            'widget_type' => 'archive_viewer',
            'widget_card_style_id' => $style->id,
            'settings_json' => ['gallery_id' => $gallery->id],
        ]);

        $draft = QuickUploadDraft::create([
            'owner_user_id' => $user->id,
            'original_filename' => 'uuid-draft.jpg',
            'stored_filename' => 'uuid-draft.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'filesize_bytes' => 12345,
            'checksum' => str_repeat('c', 64),
            'original_blob' => 'draft-binary',
            'metadata_json' => [],
        ]);

        $draftVariant = \App\Models\QuickUploadDraftVariant::create([
            'quick_upload_draft_id' => $draft->id,
            'variant_type' => 'preview',
            'mime_type' => 'image/jpeg',
            'stored_filename' => 'uuid-draft-preview.jpg',
            'width' => 400,
            'height' => 300,
            'filesize_bytes' => 2345,
            'binary_blob' => 'preview-binary',
        ]);

        $user->refresh();
        $image->refresh();
        $gallery->refresh();
        $permission->refresh();
        $preference->refresh();
        $draft->refresh();
        $draftVariant->refresh();

        $this->assertNull($user->background_image_uuid_v7);
        $this->assertSame($user->uuid_v7, $image->owner_user_uuid_v7);
        $this->assertSame($user->uuid_v7, $gallery->owner_user_uuid_v7);
        $this->assertSame($image->uuid_v7, $gallery->preview_image_source_image_uuid_v7);
        $this->assertSame($gallery->uuid_v7, $permission->gallery_uuid_v7);
        $this->assertSame($user->uuid_v7, $permission->user_uuid_v7);
        $this->assertSame($user->uuid_v7, $preference->user_uuid_v7);
        $this->assertSame($style->uuid_v7, $preference->widget_card_style_uuid_v7);
        $this->assertSame($user->uuid_v7, $draft->owner_user_uuid_v7);
        $this->assertSame($draft->uuid_v7, $draftVariant->quick_upload_draft_uuid_v7);
    }

    /**
     * @return array<string, list<string>>
     */
    private function tableIndexes(string $table): array
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return collect(DB::select("SHOW INDEX FROM {$table}"))
                ->groupBy('Key_name')
                ->map(fn ($rows): array => collect($rows)
                    ->sortBy('Seq_in_index')
                    ->pluck('Column_name')
                    ->map(fn ($column): string => (string) $column)
                    ->values()
                    ->all())
                ->all();
        }

        if ($driver === 'sqlite') {
            return collect(DB::select("PRAGMA index_list('{$table}')"))
                ->mapWithKeys(function ($index): array {
                    $name = (string) $index->name;
                    $columns = collect(DB::select("PRAGMA index_info('{$name}')"))
                        ->sortBy('seqno')
                        ->pluck('name')
                        ->map(fn ($column): string => (string) $column)
                        ->values()
                        ->all();

                    return [$name => $columns];
                })
                ->all();
        }

        $this->markTestSkipped("Index inspection is not implemented for the [{$driver}] driver.");
    }
}
