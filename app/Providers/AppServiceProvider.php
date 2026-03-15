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
use App\Models\ThemeBackgroundAsset;
use App\Models\ThemeDefinition;
use App\Models\User;
use App\Models\WidgetCardStyle;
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

    private function modelTableHasUuidV7Column(Model $model): bool
    {
        static $columnCache = [];

        $table = $model->getTable();

        if (array_key_exists($table, $columnCache)) {
            return $columnCache[$table];
        }

        return $columnCache[$table] = Schema::hasColumn($table, 'uuid_v7');
    }
}
