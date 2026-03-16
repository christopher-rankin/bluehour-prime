<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;

    protected $fillable = [
        'image_id',
        'image_uuid_v7',
        'user_id',
        'user_uuid_v7',
        'body',
        'is_deleted',
    ];

    protected $casts = [
        'is_deleted' => 'boolean',
    ];

    public function image()
    {
        return $this->belongsTo(Image::class, 'image_uuid_v7', 'uuid_v7');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uuid_v7', 'uuid_v7');
    }
}
