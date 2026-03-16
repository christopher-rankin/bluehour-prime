<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\ResolvesRouteBindingByUuidV7;
use App\Models\Concerns\UsesUuidV7AsRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuickUploadDraft extends Model
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;
    use ResolvesRouteBindingByUuidV7;
    use UsesUuidV7AsRouteKey;

    protected $fillable = [
        'owner_user_id',
        'owner_user_uuid_v7',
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
        return $this->belongsTo(User::class, 'owner_user_uuid_v7', 'uuid_v7');
    }

    public function variants()
    {
        return $this->hasMany(QuickUploadDraftVariant::class, 'quick_upload_draft_uuid_v7', 'uuid_v7');
    }
}
