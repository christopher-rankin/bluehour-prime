<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ThemeDefinition extends Model
{
    use HasFactory;
    use HasUuidV7Text;

    protected $table = 'theme_definitions';

    protected $fillable = [
        'key',
        'label',
        'background_texture',
        'theme_background_asset_id',
        'tokens',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tokens' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function backgroundAsset()
    {
        return $this->belongsTo(ThemeBackgroundAsset::class, 'theme_background_asset_uuid_v7', 'uuid_v7');
    }
}
