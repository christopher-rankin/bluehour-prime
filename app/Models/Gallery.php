<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\ResolvesRouteBindingByUuidV7;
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
}
