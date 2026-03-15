<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\ResolvesRouteBindingByUuidV7;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Image extends Model
{
    use HasFactory;
    use HasUuidV7Text;
    use ResolvesRouteBindingByUuidV7;
    use SoftDeletes;

    protected $fillable = [
        'owner_user_id',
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
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function variants()
    {
        return $this->hasMany(ImageVariant::class);
    }

    public function galleryImages()
    {
        return $this->hasMany(GalleryImage::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function starRatings()
    {
        return $this->hasMany(StarRating::class);
    }

    public function anonVotes()
    {
        return $this->hasMany(AnonVote::class);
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

        return (int) $this->owner_user_id === (int) $user->id;
    }
}
