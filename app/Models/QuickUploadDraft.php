<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuickUploadDraft extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_user_id',
        'original_filename',
        'stored_filename',
        'mime_type',
        'width',
        'height',
        'filesize_bytes',
        'checksum',
        'original_blob',
        'metadata_json',
    ];

    protected $casts = [
        'metadata_json' => 'array',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function variants()
    {
        return $this->hasMany(QuickUploadDraftVariant::class);
    }
}
