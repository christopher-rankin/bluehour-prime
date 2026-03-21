<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DashboardWidgetSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'widget_type',
        'custom_title',
    ];
}
