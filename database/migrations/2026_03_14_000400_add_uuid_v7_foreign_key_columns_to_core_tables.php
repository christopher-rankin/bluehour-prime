<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const UUID_FOREIGN_KEYS = [
        [
            'table' => 'users',
            'id_column' => 'background_image_id',
            'uuid_column' => 'background_image_uuid_v7',
            'references' => 'images',
        ],
        [
            'table' => 'galleries',
            'id_column' => 'owner_user_id',
            'uuid_column' => 'owner_user_uuid_v7',
            'references' => 'users',
        ],
        [
            'table' => 'galleries',
            'id_column' => 'preview_image_source_image_id',
            'uuid_column' => 'preview_image_source_image_uuid_v7',
            'references' => 'images',
        ],
        [
            'table' => 'gallery_permissions',
            'id_column' => 'gallery_id',
            'uuid_column' => 'gallery_uuid_v7',
            'references' => 'galleries',
        ],
        [
            'table' => 'gallery_permissions',
            'id_column' => 'user_id',
            'uuid_column' => 'user_uuid_v7',
            'references' => 'users',
        ],
        [
            'table' => 'images',
            'id_column' => 'owner_user_id',
            'uuid_column' => 'owner_user_uuid_v7',
            'references' => 'users',
        ],
        [
            'table' => 'image_variants',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
        ],
        [
            'table' => 'gallery_images',
            'id_column' => 'gallery_id',
            'uuid_column' => 'gallery_uuid_v7',
            'references' => 'galleries',
        ],
        [
            'table' => 'gallery_images',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
        ],
        [
            'table' => 'comments',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
        ],
        [
            'table' => 'comments',
            'id_column' => 'user_id',
            'uuid_column' => 'user_uuid_v7',
            'references' => 'users',
        ],
        [
            'table' => 'star_ratings',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
        ],
        [
            'table' => 'star_ratings',
            'id_column' => 'user_id',
            'uuid_column' => 'user_uuid_v7',
            'references' => 'users',
        ],
        [
            'table' => 'anon_votes',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
        ],
        [
            'table' => 'gallery_metadata_configs',
            'id_column' => 'gallery_id',
            'uuid_column' => 'gallery_uuid_v7',
            'references' => 'galleries',
        ],
        [
            'table' => 'quick_upload_drafts',
            'id_column' => 'owner_user_id',
            'uuid_column' => 'owner_user_uuid_v7',
            'references' => 'users',
        ],
        [
            'table' => 'quick_upload_draft_variants',
            'id_column' => 'quick_upload_draft_id',
            'uuid_column' => 'quick_upload_draft_uuid_v7',
            'references' => 'quick_upload_drafts',
        ],
        [
            'table' => 'home_widget_preferences',
            'id_column' => 'user_id',
            'uuid_column' => 'user_uuid_v7',
            'references' => 'users',
        ],
        [
            'table' => 'home_widget_preferences',
            'id_column' => 'widget_card_style_id',
            'uuid_column' => 'widget_card_style_uuid_v7',
            'references' => 'widget_card_styles',
        ],
        [
            'table' => 'theme_background_assets',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
        ],
        [
            'table' => 'theme_definitions',
            'id_column' => 'theme_background_asset_id',
            'uuid_column' => 'theme_background_asset_uuid_v7',
            'references' => 'theme_background_assets',
        ],
    ];

    public function up(): void
    {
        foreach (self::UUID_FOREIGN_KEYS as $mapping) {
            Schema::table($mapping['table'], function (Blueprint $table) use ($mapping): void {
                $table->binary($mapping['uuid_column'], 16, true)
                    ->nullable()
                    ->after($mapping['id_column']);
                $table->index($mapping['uuid_column']);
            });
        }

        foreach (self::UUID_FOREIGN_KEYS as $mapping) {
            $this->backfillUuidForeignKeyColumn($mapping);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::UUID_FOREIGN_KEYS) as $mapping) {
            Schema::table($mapping['table'], function (Blueprint $table) use ($mapping): void {
                $table->dropIndex([$mapping['uuid_column']]);
                $table->dropColumn($mapping['uuid_column']);
            });
        }
    }

    /**
     * @param  array{table:string,id_column:string,uuid_column:string,references:string}  $mapping
     */
    private function backfillUuidForeignKeyColumn(array $mapping): void
    {
        DB::table($mapping['table'].' as target')
            ->leftJoin($mapping['references'].' as related', 'target.'.$mapping['id_column'], '=', 'related.id')
            ->whereNotNull('target.'.$mapping['id_column'])
            ->whereNull('target.'.$mapping['uuid_column'])
            ->selectRaw('target.id as target_id, related.uuid_v7 as related_uuid_v7')
            ->orderBy('target.id')
            ->chunkById(250, function (Collection $rows) use ($mapping): void {
                foreach ($rows as $row) {
                    DB::table($mapping['table'])
                        ->where('id', $row->target_id)
                        ->update([
                            $mapping['uuid_column'] => $row->related_uuid_v7,
                        ]);
                }
            }, 'target.id', 'target_id');
    }
};
