<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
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

    private const UUID_FOREIGN_KEYS = [
        [
            'table' => 'users',
            'id_column' => 'background_image_id',
            'uuid_column' => 'background_image_uuid_v7',
            'references' => 'images',
            'on_delete' => 'set null',
        ],
        [
            'table' => 'galleries',
            'id_column' => 'owner_user_id',
            'uuid_column' => 'owner_user_uuid_v7',
            'references' => 'users',
            'on_delete' => 'set null',
        ],
        [
            'table' => 'galleries',
            'id_column' => 'preview_image_source_image_id',
            'uuid_column' => 'preview_image_source_image_uuid_v7',
            'references' => 'images',
            'on_delete' => 'set null',
        ],
        [
            'table' => 'gallery_permissions',
            'id_column' => 'gallery_id',
            'uuid_column' => 'gallery_uuid_v7',
            'references' => 'galleries',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'gallery_permissions',
            'id_column' => 'user_id',
            'uuid_column' => 'user_uuid_v7',
            'references' => 'users',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'images',
            'id_column' => 'owner_user_id',
            'uuid_column' => 'owner_user_uuid_v7',
            'references' => 'users',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'image_variants',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'gallery_images',
            'id_column' => 'gallery_id',
            'uuid_column' => 'gallery_uuid_v7',
            'references' => 'galleries',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'gallery_images',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'comments',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'comments',
            'id_column' => 'user_id',
            'uuid_column' => 'user_uuid_v7',
            'references' => 'users',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'star_ratings',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'star_ratings',
            'id_column' => 'user_id',
            'uuid_column' => 'user_uuid_v7',
            'references' => 'users',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'anon_votes',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'gallery_metadata_configs',
            'id_column' => 'gallery_id',
            'uuid_column' => 'gallery_uuid_v7',
            'references' => 'galleries',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'quick_upload_drafts',
            'id_column' => 'owner_user_id',
            'uuid_column' => 'owner_user_uuid_v7',
            'references' => 'users',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'quick_upload_draft_variants',
            'id_column' => 'quick_upload_draft_id',
            'uuid_column' => 'quick_upload_draft_uuid_v7',
            'references' => 'quick_upload_drafts',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'home_widget_preferences',
            'id_column' => 'user_id',
            'uuid_column' => 'user_uuid_v7',
            'references' => 'users',
            'on_delete' => 'cascade',
        ],
        [
            'table' => 'home_widget_preferences',
            'id_column' => 'widget_card_style_id',
            'uuid_column' => 'widget_card_style_uuid_v7',
            'references' => 'widget_card_styles',
            'on_delete' => 'set null',
        ],
        [
            'table' => 'theme_background_assets',
            'id_column' => 'image_id',
            'uuid_column' => 'image_uuid_v7',
            'references' => 'images',
            'on_delete' => 'set null',
        ],
        [
            'table' => 'theme_definitions',
            'id_column' => 'theme_background_asset_id',
            'uuid_column' => 'theme_background_asset_uuid_v7',
            'references' => 'theme_background_assets',
            'on_delete' => 'set null',
        ],
    ];

    public function up(): void
    {
        if (! $this->supportsSchemaPromotion()) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach (self::UUID_FOREIGN_KEYS as $mapping) {
                $legacyConstraint = $this->legacyForeignKeyName($mapping['table'], $mapping['id_column']);

                if ($this->foreignKeyExists($mapping['table'], $legacyConstraint)) {
                    DB::statement(sprintf(
                        'ALTER TABLE `%s` DROP FOREIGN KEY `%s`',
                        $mapping['table'],
                        $legacyConstraint
                    ));
                }
            }

            foreach (self::CORE_TABLES as $tableName) {
                $legacyIdIndex = $this->legacyIdIndexName($tableName);

                if (! $this->indexExists($tableName, $legacyIdIndex)) {
                    DB::statement(sprintf(
                        'ALTER TABLE `%s` ADD UNIQUE KEY `%s` (`id`)',
                        $tableName,
                        $legacyIdIndex
                    ));
                }

                DB::statement(sprintf(
                    'ALTER TABLE `%s` MODIFY `uuid_v7` BINARY(16) NOT NULL',
                    $tableName
                ));

                if ($this->indexExists($tableName, $this->uuidUniqueIndexName($tableName))) {
                    DB::statement(sprintf(
                        'ALTER TABLE `%s` DROP INDEX `%s`',
                        $tableName,
                        $this->uuidUniqueIndexName($tableName)
                    ));
                }

                DB::statement(sprintf(
                    'ALTER TABLE `%s` DROP PRIMARY KEY, ADD PRIMARY KEY (`uuid_v7`)',
                    $tableName
                ));
            }

            foreach (self::UUID_FOREIGN_KEYS as $mapping) {
                $uuidConstraint = $this->uuidForeignKeyName($mapping['table'], $mapping['uuid_column']);

                if ($this->foreignKeyExists($mapping['table'], $uuidConstraint)) {
                    continue;
                }

                DB::statement(sprintf(
                    'ALTER TABLE `%s` ADD CONSTRAINT `%s` FOREIGN KEY (`%s`) REFERENCES `%s` (`uuid_v7`) ON DELETE %s',
                    $mapping['table'],
                    $uuidConstraint,
                    $mapping['uuid_column'],
                    $mapping['references'],
                    strtoupper($mapping['on_delete'])
                ));
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public function down(): void
    {
        if (! $this->supportsSchemaPromotion()) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach (array_reverse(self::UUID_FOREIGN_KEYS) as $mapping) {
                $uuidConstraint = $this->uuidForeignKeyName($mapping['table'], $mapping['uuid_column']);

                if ($this->foreignKeyExists($mapping['table'], $uuidConstraint)) {
                    DB::statement(sprintf(
                        'ALTER TABLE `%s` DROP FOREIGN KEY `%s`',
                        $mapping['table'],
                        $uuidConstraint
                    ));
                }
            }

            foreach (array_reverse(self::CORE_TABLES) as $tableName) {
                DB::statement(sprintf(
                    'ALTER TABLE `%s` DROP PRIMARY KEY, ADD PRIMARY KEY (`id`)',
                    $tableName
                ));

                if (! $this->indexExists($tableName, $this->uuidUniqueIndexName($tableName))) {
                    DB::statement(sprintf(
                        'ALTER TABLE `%s` ADD UNIQUE KEY `%s` (`uuid_v7`)',
                        $tableName,
                        $this->uuidUniqueIndexName($tableName)
                    ));
                }

                $legacyIdIndex = $this->legacyIdIndexName($tableName);
                if ($this->indexExists($tableName, $legacyIdIndex)) {
                    DB::statement(sprintf(
                        'ALTER TABLE `%s` DROP INDEX `%s`',
                        $tableName,
                        $legacyIdIndex
                    ));
                }
            }

            foreach (array_reverse(self::UUID_FOREIGN_KEYS) as $mapping) {
                $legacyConstraint = $this->legacyForeignKeyName($mapping['table'], $mapping['id_column']);

                if ($this->foreignKeyExists($mapping['table'], $legacyConstraint)) {
                    continue;
                }

                DB::statement(sprintf(
                    'ALTER TABLE `%s` ADD CONSTRAINT `%s` FOREIGN KEY (`%s`) REFERENCES `%s` (`id`) ON DELETE %s',
                    $mapping['table'],
                    $legacyConstraint,
                    $mapping['id_column'],
                    $mapping['references'],
                    strtoupper($mapping['on_delete'])
                ));
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function supportsSchemaPromotion(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function uuidUniqueIndexName(string $tableName): string
    {
        return $tableName.'_uuid_v7_unique';
    }

    private function legacyIdIndexName(string $tableName): string
    {
        return $tableName.'_legacy_id_unique';
    }

    private function legacyForeignKeyName(string $tableName, string $columnName): string
    {
        return $tableName.'_'.$columnName.'_foreign';
    }

    private function uuidForeignKeyName(string $tableName, string $columnName): string
    {
        return $tableName.'_'.$columnName.'_foreign';
    }

    private function indexExists(string $tableName, string $indexName): bool
    {
        return DB::table('information_schema.statistics')
            ->whereRaw('table_schema = DATABASE()')
            ->where('table_name', $tableName)
            ->where('index_name', $indexName)
            ->exists();
    }

    private function foreignKeyExists(string $tableName, string $constraintName): bool
    {
        return DB::table('information_schema.table_constraints')
            ->whereRaw('constraint_schema = DATABASE()')
            ->where('table_name', $tableName)
            ->where('constraint_name', $constraintName)
            ->where('constraint_type', 'FOREIGN KEY')
            ->exists();
    }
};
