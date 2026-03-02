<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImageVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'image_id',
        'variant_type',
        'stored_filename',
        'width',
        'height',
        'filesize_bytes',
    ];

    public function image()
    {
        return $this->belongsTo(Image::class);
    }
}
