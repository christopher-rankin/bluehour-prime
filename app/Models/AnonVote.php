<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnonVote extends Model
{
    use HasFactory;

    protected $fillable = [
        'image_id',
        'vote',
        'fingerprint_hash',
        'ip_hash',
    ];

    public function image()
    {
        return $this->belongsTo(Image::class);
    }
}
