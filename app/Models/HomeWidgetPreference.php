<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeWidgetPreference extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;

    protected $fillable = [
        'user_id',
        'user_uuid_v7',
        'page_key',
        'widget_id',
        'widget_type',
        'widget_card_style_id',
        'widget_card_style_uuid_v7',
        'settings_json',
    ];

    protected function casts(): array
    {
        return [
            'settings_json' => 'array',
        ];
    }

    public function cardStyle()
    {
        return $this->belongsTo(WidgetCardStyle::class, 'widget_card_style_uuid_v7', 'uuid_v7');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uuid_v7', 'uuid_v7');
    }
}
