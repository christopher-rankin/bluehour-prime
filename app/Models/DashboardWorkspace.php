<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DashboardWorkspace extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_uuid_v7',
        'page_key',
        'name',
        'is_active',
        'layout_json',
        'authored_width_px',
        'widget_preferences_json',
        'context_json',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'layout_json' => 'array',
            'authored_width_px' => 'integer',
            'widget_preferences_json' => 'array',
            'context_json' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uuid_v7', 'uuid_v7');
    }
}
