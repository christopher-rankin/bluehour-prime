<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    use HasFactory;
    use HasUuidV7Text;

    protected $fillable = [
        'gallery_id',
        'image_id',
        'sort_order',
        'caption',
    ];

    public function gallery()
    {
        return $this->belongsTo(Gallery::class, 'gallery_uuid_v7', 'uuid_v7');
    }

    public function image()
    {
        return $this->belongsTo(Image::class, 'image_uuid_v7', 'uuid_v7');
    }
}
