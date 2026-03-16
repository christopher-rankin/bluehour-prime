<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnonVote extends Model
{
    use HasFactory;
    use HasUuidV7Text;

    protected $fillable = [
        'image_id',
        'vote',
        'fingerprint_hash',
        'ip_hash',
    ];

    public function image()
    {
        return $this->belongsTo(Image::class, 'image_uuid_v7', 'uuid_v7');
    }
}
