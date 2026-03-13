<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeWidgetPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'widget_id',
        'widget_type',
        'widget_card_style_id',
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
        return $this->belongsTo(WidgetCardStyle::class, 'widget_card_style_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
