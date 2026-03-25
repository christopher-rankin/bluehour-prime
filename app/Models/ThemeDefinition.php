<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\ResolvesRouteBindingByUuidV7;
use App\Models\Concerns\UsesUuidV7AsRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ThemeDefinition extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;
    use ResolvesRouteBindingByUuidV7;
    use UsesUuidV7AsRouteKey;

    protected $table = 'theme_definitions';

    protected $fillable = [
        'key',
        'label',
        'background_texture',
        'theme_background_asset_id',
        'theme_background_asset_uuid_v7',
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

    public function backgroundAssets()
    {
        return $this->hasMany(ThemeBackgroundAsset::class, 'theme_definition_uuid_v7', 'uuid_v7');
    }

    public function themeImages()
    {
        return $this->hasMany(ThemeImage::class, 'theme_definition_uuid_v7', 'uuid_v7')
            ->orderBy('variant_key');
    }
}
