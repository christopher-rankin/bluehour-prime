<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\QuickUploadDraft;
use App\Models\ThemeDefinition;
use App\Models\User;
use App\Support\UuidV7;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UuidV7Test extends TestCase
{
    use RefreshDatabase;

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
}
