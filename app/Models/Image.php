<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\ResolvesRouteBindingByUuidV7;
use App\Models\Concerns\UsesUuidV7AsRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Image extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;
    use ResolvesRouteBindingByUuidV7;
    use SoftDeletes;
    use UsesUuidV7AsRouteKey;

    protected $fillable = [
        'owner_user_id',
        'owner_user_uuid_v7',
        'original_filename',
        'stored_filename',
        'mime_type',
        'width',
        'height',
        'filesize_bytes',
        'checksum',
        'original_blob',
        'metadata_json',
    ];

    protected $casts = [
        'metadata_json' => 'array',
        'deleted_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_uuid_v7', 'uuid_v7');
    }

    public function favoritedByUsers()
    {
        return $this->belongsToMany(
            User::class,
            'image_favorites',
            'image_uuid_v7',
            'user_uuid_v7',
            'uuid_v7',
            'uuid_v7'
        )->withTimestamps();
    }

    public function variants()
    {
        return $this->hasMany(ImageVariant::class, 'image_uuid_v7', 'uuid_v7');
    }

    public function galleryImages()
    {
        return $this->hasMany(GalleryImage::class, 'image_uuid_v7', 'uuid_v7');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'image_uuid_v7', 'uuid_v7');
    }

    public function themeBackgroundAssets()
    {
        return $this->hasMany(ThemeBackgroundAsset::class, 'image_uuid_v7', 'uuid_v7');
    }

    public function starRatings()
    {
        return $this->hasMany(StarRating::class, 'image_uuid_v7', 'uuid_v7');
    }

    public function anonVotes()
    {
        return $this->hasMany(AnonVote::class, 'image_uuid_v7', 'uuid_v7');
    }

    public function tags()
    {
        return $this->belongsToMany(
            Tag::class,
            'image_tag_assignments',
            'image_uuid_v7',
            'tag_uuid_v7',
            'uuid_v7',
            'uuid_v7'
        )->using(ImageTagAssignment::class)
            ->withTimestamps()
            ->orderBy('name');
    }

    public function variant(string $type): ?ImageVariant
    {
        return $this->variants->firstWhere('variant_type', $type)
            ?? $this->variants()->where('variant_type', $type)->first();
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
