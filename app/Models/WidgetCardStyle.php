<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WidgetCardStyle extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;

    protected $fillable = [
        'widget_type',
        'slug',
        'label',
        'description',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }
}
