<?php

namespace App\Providers;

use App\Models\AnonVote;
use App\Models\Comment;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\GalleryMetadataConfig;
use App\Models\GalleryPermission;
use App\Models\HomeWidgetPreference;
use App\Models\Image;
use App\Models\ImageVariant;
use App\Models\QuickUploadDraft;
use App\Models\QuickUploadDraftVariant;
use App\Models\StarRating;
use App\Models\Tag;
use App\Models\ThemeBackgroundAsset;
use App\Models\ThemeDefinition;
use App\Models\ThemeImage;
use App\Models\User;
use App\Models\WidgetCardStyle;
use App\Models\ImageTagAssignment;
use App\Services\ThemeService;
use App\Support\UuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const UUID_V7_MODELS = [
        User::class,
        Gallery::class,
        GalleryPermission::class,
        Image::class,
        ImageVariant::class,
        GalleryImage::class,
        Comment::class,
        StarRating::class,
        AnonVote::class,
        GalleryMetadataConfig::class,
        QuickUploadDraft::class,
        QuickUploadDraftVariant::class,
        WidgetCardStyle::class,
        HomeWidgetPreference::class,
        ThemeBackgroundAsset::class,
        ThemeDefinition::class,
        ThemeImage::class,
        Tag::class,
        ImageTagAssignment::class,
    ];

    private const UUID_V7_FOREIGN_KEY_MODELS = [
        User::class => [
            [
                'id_column' => 'background_image_id',
                'uuid_column' => 'background_image_uuid_v7',
                'related_model' => Image::class,
            ],
        ],
        Gallery::class => [
            [
                'id_column' => 'owner_user_id',
                'uuid_column' => 'owner_user_uuid_v7',
                'related_model' => User::class,
            ],
            [
                'id_column' => 'preview_image_source_image_id',
                'uuid_column' => 'preview_image_source_image_uuid_v7',
                'related_model' => Image::class,
            ],
        ],
        GalleryPermission::class => [
            [
                'id_column' => 'gallery_id',
                'uuid_column' => 'gallery_uuid_v7',
                'related_model' => Gallery::class,
            ],
            [
                'id_column' => 'user_id',
                'uuid_column' => 'user_uuid_v7',
                'related_model' => User::class,
            ],
        ],
        Image::class => [
            [
                'id_column' => 'owner_user_id',
                'uuid_column' => 'owner_user_uuid_v7',
                'related_model' => User::class,
            ],
        ],
        ImageVariant::class => [
            [
                'id_column' => 'image_id',
                'uuid_column' => 'image_uuid_v7',
                'related_model' => Image::class,
            ],
        ],
        GalleryImage::class => [
            [
                'id_column' => 'gallery_id',
                'uuid_column' => 'gallery_uuid_v7',
                'related_model' => Gallery::class,
            ],
            [
                'id_column' => 'image_id',
                'uuid_column' => 'image_uuid_v7',
                'related_model' => Image::class,
            ],
        ],
        Comment::class => [
            [
                'id_column' => 'image_id',
                'uuid_column' => 'image_uuid_v7',
                'related_model' => Image::class,
            ],
            [
                'id_column' => 'user_id',
                'uuid_column' => 'user_uuid_v7',
                'related_model' => User::class,
            ],
        ],
        StarRating::class => [
            [
                'id_column' => 'image_id',
                'uuid_column' => 'image_uuid_v7',
                'related_model' => Image::class,
            ],
            [
                'id_column' => 'user_id',
                'uuid_column' => 'user_uuid_v7',
                'related_model' => User::class,
            ],
        ],
        AnonVote::class => [
            [
                'id_column' => 'image_id',
                'uuid_column' => 'image_uuid_v7',
                'related_model' => Image::class,
            ],
        ],
        GalleryMetadataConfig::class => [
            [
                'id_column' => 'gallery_id',
                'uuid_column' => 'gallery_uuid_v7',
                'related_model' => Gallery::class,
            ],
        ],
        QuickUploadDraft::class => [
            [
                'id_column' => 'owner_user_id',
                'uuid_column' => 'owner_user_uuid_v7',
                'related_model' => User::class,
            ],
        ],
        QuickUploadDraftVariant::class => [
            [
                'id_column' => 'quick_upload_draft_id',
                'uuid_column' => 'quick_upload_draft_uuid_v7',
                'related_model' => QuickUploadDraft::class,
            ],
        ],
        HomeWidgetPreference::class => [
            [
                'id_column' => 'user_id',
                'uuid_column' => 'user_uuid_v7',
                'related_model' => User::class,
            ],
            [
                'id_column' => 'widget_card_style_id',
                'uuid_column' => 'widget_card_style_uuid_v7',
                'related_model' => WidgetCardStyle::class,
            ],
        ],
        ThemeBackgroundAsset::class => [
            [
                'id_column' => 'image_id',
                'uuid_column' => 'image_uuid_v7',
                'related_model' => Image::class,
            ],
        ],
        ThemeDefinition::class => [
            [
                'id_column' => 'theme_background_asset_id',
                'uuid_column' => 'theme_background_asset_uuid_v7',
                'related_model' => ThemeBackgroundAsset::class,
            ],
        ],
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerUuidV7Generation();
        $this->registerLegacyIdHydration();
        $this->registerUuidV7ForeignKeySync();
        $this->registerThemeCacheInvalidation();
    }

    private function registerUuidV7Generation(): void
    {
        foreach (self::UUID_V7_MODELS as $modelClass) {
            $modelClass::creating(function (Model $model): void {
                if (filled($model->getAttribute('uuid_v7'))) {
                    return;
                }

                if (! $this->modelTableHasUuidV7Column($model)) {
                    return;
                }

                $model->setAttribute('uuid_v7', UuidV7::generateBinary());
            });
        }
    }

    private function registerUuidV7ForeignKeySync(): void
    {
        foreach (self::UUID_V7_FOREIGN_KEY_MODELS as $modelClass => $mappings) {
            $modelClass::saving(function (Model $model) use ($mappings): void {
                foreach ($mappings as $mapping) {
                    $this->syncUuidV7ForeignKey($model, $mapping);
                }
            });
        }
    }

    private function registerLegacyIdHydration(): void
    {
        foreach (self::UUID_V7_MODELS as $modelClass) {
            $modelClass::created(function (Model $model) use ($modelClass): void {
                if (filled($model->getAttribute('id')) || ! filled($model->getAttribute('uuid_v7'))) {
                    return;
                }

                $legacyId = $modelClass::query()
                    ->where('uuid_v7', $model->getAttribute('uuid_v7'))
                    ->value('id');

                if (filled($legacyId)) {
                    $model->setAttribute('id', (int) $legacyId);
                    $model->syncOriginalAttribute('id');
                }
            });
        }
    }

    private function registerThemeCacheInvalidation(): void
    {
        foreach ([ThemeDefinition::class, ThemeBackgroundAsset::class, ThemeImage::class] as $modelClass) {
            $modelClass::saved(static function (): void {
                ThemeService::bumpCacheRevision();
            });

            $modelClass::deleted(static function (): void {
                ThemeService::bumpCacheRevision();
            });
        }
    }

    /**
     * @param  array{id_column:string,uuid_column:string,related_model:class-string<Model>}  $mapping
     */
    private function syncUuidV7ForeignKey(Model $model, array $mapping): void
    {
        if (! $this->modelTableHasColumn($model, $mapping['uuid_column'])) {
            return;
        }

        $relatedUuid = $model->getAttribute($mapping['uuid_column']);
        $relatedId = $model->getAttribute($mapping['id_column']);

        if (! filled($relatedId) && ! filled($relatedUuid)) {
            $model->setAttribute($mapping['id_column'], null);
            $model->setAttribute($mapping['uuid_column'], null);

            return;
        }

        if ($model->isDirty($mapping['uuid_column']) || (! filled($relatedId) && filled($relatedUuid))) {
            $resolvedId = $mapping['related_model']::query()
                ->where('uuid_v7', $relatedUuid)
                ->value('id');

            $model->setAttribute($mapping['id_column'], $resolvedId);

            return;
        }

        if (! $model->isDirty($mapping['id_column']) && filled($relatedUuid)) {
            return;
        }

        $resolvedUuid = $mapping['related_model']::query()
            ->where('id', $relatedId)
            ->value('uuid_v7');

        $model->setAttribute($mapping['uuid_column'], $resolvedUuid);
    }

    private function modelTableHasUuidV7Column(Model $model): bool
    {
        return $this->modelTableHasColumn($model, 'uuid_v7');
    }

    private function modelTableHasColumn(Model $model, string $column): bool
    {
        static $columnCache = [];

        $table = $model->getTable();
        $cacheKey = $table.':'.$column;

        if (array_key_exists($cacheKey, $columnCache)) {
            return $columnCache[$cacheKey];
        }

        return $columnCache[$cacheKey] = Schema::hasColumn($table, $column);
    }
}
