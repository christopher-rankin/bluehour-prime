<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'visibility',
        'owner_user_id',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function permissions()
    {
        return $this->hasMany(GalleryPermission::class);
    }

    public function galleryImages()
    {
        return $this->hasMany(GalleryImage::class);
    }

    public function metadataConfigs()
    {
        return $this->hasMany(GalleryMetadataConfig::class)->orderBy('sort_order');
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

        if ((int) $this->owner_user_id === (int) $user->id) {
            return true;
        }

        return $this->permissions()->where('user_id', $user->id)->exists();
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
