<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\ResolvesRouteBindingByUuidV7;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Gallery extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;
    use ResolvesRouteBindingByUuidV7;
    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'visibility',
        'owner_user_id',
        'owner_user_uuid_v7',
        'parent_gallery_uuid_v7',
        'preview_image_source_image_id',
        'preview_image_source_image_uuid_v7',
        'preview_image_filename',
        'preview_image_mime_type',
        'preview_image_size_bytes',
        'preview_image_blob',
        'preview_image_updated_at',
    ];

    protected $casts = [
        'preview_image_updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_uuid_v7', 'uuid_v7');
    }

    public function parentGallery()
    {
        return $this->belongsTo(self::class, 'parent_gallery_uuid_v7', 'uuid_v7')->withTrashed();
    }

    public function childGalleries()
    {
        return $this->hasMany(self::class, 'parent_gallery_uuid_v7', 'uuid_v7')->orderBy('title');
    }

    public function favoritedByUsers()
    {
        return $this->belongsToMany(
            User::class,
            'gallery_favorites',
            'gallery_uuid_v7',
            'user_uuid_v7',
            'uuid_v7',
            'uuid_v7'
        )->withTimestamps();
    }

    public function permissions()
    {
        return $this->hasMany(GalleryPermission::class, 'gallery_uuid_v7', 'uuid_v7');
    }

    public function galleryImages()
    {
        return $this->hasMany(GalleryImage::class, 'gallery_uuid_v7', 'uuid_v7');
    }

    public function metadataConfigs()
    {
        return $this->hasMany(GalleryMetadataConfig::class, 'gallery_uuid_v7', 'uuid_v7')->orderBy('sort_order');
    }

    public function previewSourceImage()
    {
        return $this->belongsTo(Image::class, 'preview_image_source_image_uuid_v7', 'uuid_v7');
    }

    public function isViewableBy(?User $user): bool
    {
        if ($this->visibility === 'public') {
            return true;
        }

        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($this->owner_user_uuid_v7 === $user->uuid_v7) {
            return true;
        }

        return $this->permissions()->where('user_uuid_v7', $user->uuid_v7)->exists();
    }

    public function isManageableBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->owner_user_uuid_v7 === $user->uuid_v7;
    }

    public function hasPreviewImage(): bool
    {
        return ! empty($this->preview_image_mime_type) && (int) ($this->preview_image_size_bytes ?? 0) > 0;
    }

    public function visibilityLabel(): string
    {
        return $this->visibility === 'restricted' ? 'Private' : 'Public';
    }

    public function isFavoritedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->favoritedByUsers()
            ->where('user_uuid_v7', $user->uuid_v7)
            ->exists();
    }

    public function ancestorChain(bool $includeTrashed = false): Collection
    {
        $ancestors = new Collection();
        $visited = [];
        $parentUuid = $this->getAttribute('parent_gallery_uuid_v7');

        while (is_string($parentUuid) && strlen($parentUuid) === 16) {
            $parentKey = bin2hex($parentUuid);
            if (isset($visited[$parentKey])) {
                break;
            }

            $visited[$parentKey] = true;
            $query = self::query();

            if ($includeTrashed) {
                $query->withTrashed();
            }

            /** @var self|null $parent */
            $parent = $query
                ->select(['uuid_v7', 'title', 'slug', 'visibility', 'owner_user_id', 'owner_user_uuid_v7', 'parent_gallery_uuid_v7'])
                ->where('uuid_v7', $parentUuid)
                ->first();

            if (! $parent) {
                break;
            }

            $ancestors->prepend($parent);
            $parentUuid = $parent->getAttribute('parent_gallery_uuid_v7');
        }

        return $ancestors->values();
    }

    public function descendantUuidBinaries(bool $includeTrashed = false): array
    {
        $descendants = [];
        $pending = [$this->getAttribute('uuid_v7')];
        $visited = [];

        while ($pending !== []) {
            $query = self::query();

            if ($includeTrashed) {
                $query->withTrashed();
            }

            $children = $query
                ->whereIn('parent_gallery_uuid_v7', $pending)
                ->pluck('uuid_v7')
                ->filter(fn ($uuid) => is_string($uuid) && strlen($uuid) === 16)
                ->values()
                ->all();

            $pending = [];

            foreach ($children as $childUuid) {
                $childKey = bin2hex($childUuid);
                if (isset($visited[$childKey])) {
                    continue;
                }

                $visited[$childKey] = true;
                $descendants[] = $childUuid;
                $pending[] = $childUuid;
            }
        }

        return $descendants;
    }
}
