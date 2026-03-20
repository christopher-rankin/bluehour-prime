<?php

namespace App\Models;

use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\ResolvesRouteBindingByUuidV7;
use App\Models\Concerns\UsesUuidV7AsRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;
    use ResolvesRouteBindingByUuidV7;
    use UsesUuidV7AsRouteKey;

    protected $fillable = [
        'user_uuid_v7',
        'name',
        'normalized_name',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uuid_v7', 'uuid_v7');
    }

    public function images()
    {
        return $this->belongsToMany(
            Image::class,
            'image_tag_assignments',
            'tag_uuid_v7',
            'image_uuid_v7',
            'uuid_v7',
            'uuid_v7'
        )->using(ImageTagAssignment::class)
            ->withTimestamps();
    }
}
