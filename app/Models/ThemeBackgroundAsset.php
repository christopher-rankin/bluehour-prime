<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\ResolvesRouteBindingByUuidV7;
use App\Models\Concerns\UsesUuidV7AsRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ThemeBackgroundAsset extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;
    use ResolvesRouteBindingByUuidV7;
    use UsesUuidV7AsRouteKey;

    protected $table = 'theme_background_assets';

    protected $fillable = [
        'asset_key',
        'label',
        'image_id',
        'image_uuid_v7',
        'theme_definition_uuid_v7',
        'fit',
        'scale_percent',
        'width_percent',
        'height_percent',
        'position_x_percent',
        'position_y_percent',
        'opacity',
        'blend_mode',
        'repeat_mode',
        'header_enabled',
        'content_enabled',
        'header_opacity',
        'content_opacity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'scale_percent' => 'decimal:2',
            'width_percent' => 'decimal:2',
            'height_percent' => 'decimal:2',
            'position_x_percent' => 'decimal:2',
            'position_y_percent' => 'decimal:2',
            'opacity' => 'decimal:3',
            'header_opacity' => 'decimal:3',
            'content_opacity' => 'decimal:3',
            'header_enabled' => 'boolean',
            'content_enabled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function image()
    {
        return $this->belongsTo(Image::class, 'image_uuid_v7', 'uuid_v7');
    }

    public function theme()
    {
        return $this->belongsTo(ThemeDefinition::class, 'theme_definition_uuid_v7', 'uuid_v7');
    }
}
