<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuickUploadDraftVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'quick_upload_draft_id',
        'variant_type',
        'mime_type',
        'stored_filename',
        'width',
        'height',
        'filesize_bytes',
        'binary_blob',
    ];

    public function draft()
    {
        return $this->belongsTo(QuickUploadDraft::class, 'quick_upload_draft_id');
    }
}
