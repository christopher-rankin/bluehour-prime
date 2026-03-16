<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryMetadataConfig extends Model
{
    use HasFactory;
    use HasUuidV7Text;

    protected $fillable = [
        'gallery_id',
        'field_key',
        'display_label',
        'sort_order',
        'is_enabled',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    public function gallery()
    {
        return $this->belongsTo(Gallery::class, 'gallery_uuid_v7', 'uuid_v7');
    }
}
