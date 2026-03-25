<?php

namespace App\Models;

use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\ResolvesRouteBindingByUuidV7;
use App\Models\Concerns\UsesUuidV7AsRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ThemeImage extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;
    use ResolvesRouteBindingByUuidV7;
    use UsesUuidV7AsRouteKey;

    public const VARIANT_FAVICON = 'favicon';
    public const VARIANT_ICON_32 = 'icon_32';
    public const VARIANT_ICON_64 = 'icon_64';
    public const VARIANT_ICON_128 = 'icon_128';
    public const VARIANT_ICON_180 = 'icon_180';
    public const VARIANT_ICON_192 = 'icon_192';
    public const VARIANT_ICON_256 = 'icon_256';
    public const VARIANT_ICON_512 = 'icon_512';
    public const VARIANT_ICON_1024 = 'icon_1024';

    protected $table = 'theme_images';

    protected $fillable = [
        'theme_definition_uuid_v7',
        'variant_key',
        'filename',
        'mime_type',
        'width',
        'height',
        'filesize_bytes',
        'binary_blob',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'filesize_bytes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function variantDefinitions(): array
    {
        return [
            self::VARIANT_FAVICON => [
                'label' => 'Favicon',
                'description' => 'favicon.ico',
                'width' => null,
                'height' => null,
            ],
            self::VARIANT_ICON_32 => [
                'label' => '32x32',
                'description' => '32x32 image',
                'width' => 32,
                'height' => 32,
            ],
            self::VARIANT_ICON_64 => [
                'label' => '64x64',
                'description' => '64x64 image',
                'width' => 64,
                'height' => 64,
            ],
            self::VARIANT_ICON_128 => [
                'label' => '128x128',
                'description' => '128x128 image',
                'width' => 128,
                'height' => 128,
            ],
            self::VARIANT_ICON_180 => [
                'label' => '180x180',
                'description' => '180x180 image',
                'width' => 180,
                'height' => 180,
            ],
            self::VARIANT_ICON_192 => [
                'label' => '192x192',
                'description' => '192x192 image',
                'width' => 192,
                'height' => 192,
            ],
            self::VARIANT_ICON_256 => [
                'label' => '256x256',
                'description' => '256x256 image',
                'width' => 256,
                'height' => 256,
            ],
            self::VARIANT_ICON_512 => [
                'label' => '512x512',
                'description' => '512x512 image',
                'width' => 512,
                'height' => 512,
            ],
            self::VARIANT_ICON_1024 => [
                'label' => '1024x1024',
                'description' => '1024x1024 image',
                'width' => 1024,
                'height' => 1024,
            ],
        ];
    }

    public static function requiredVariantKeys(): array
    {
        return array_keys(self::variantDefinitions());
    }

    public function theme()
    {
        return $this->belongsTo(ThemeDefinition::class, 'theme_definition_uuid_v7', 'uuid_v7');
    }
}
