<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WidgetPageAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_key',
        'widget_type',
    ];
}
