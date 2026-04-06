<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DashboardLayout extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_uuid_v7',
        'page_key',
        'layout_json',
        'authored_width_px',
    ];

    protected function casts(): array
    {
        return [
            'layout_json' => 'array',
            'authored_width_px' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uuid_v7', 'uuid_v7');
    }
}
