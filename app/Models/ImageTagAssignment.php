<?php

namespace App\Models;

use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\HasUuidV7Text;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ImageTagAssignment extends Pivot
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;

    public $timestamps = true;

    protected $table = 'image_tag_assignments';

    protected $fillable = [
        'image_uuid_v7',
        'tag_uuid_v7',
    ];

    public function image()
    {
        return $this->belongsTo(Image::class, 'image_uuid_v7', 'uuid_v7');
    }

    public function tag()
    {
        return $this->belongsTo(Tag::class, 'tag_uuid_v7', 'uuid_v7');
    }
}
