<?php

namespace App\Models;

use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\HasUuidV7Text;
use App\Support\UuidV7;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryFavorite extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;

    protected $fillable = [
        'user_uuid_v7',
        'gallery_uuid_v7',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $favorite): void {
            if (! filled($favorite->getAttribute('uuid_v7'))) {
                $favorite->setAttribute('uuid_v7', UuidV7::generateBinary());
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uuid_v7', 'uuid_v7');
    }

    public function gallery()
    {
        return $this->belongsTo(Gallery::class, 'gallery_uuid_v7', 'uuid_v7');
    }
}
