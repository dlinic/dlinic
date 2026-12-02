<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Model;

class MediaStorageEntry extends Model
{
    use BelongsToCentral;

    protected $table = 'media_storage_entries';

    protected $fillable = [
        'clinic_id',
        'category',
        'disk',
        'path',
        'path_hash',
        'original_size_bytes',
        'stored_size_bytes',
        'mime_type',
        'entity_type',
        'entity_id',
        'purged_at',
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'original_size_bytes' => 'integer',
        'stored_size_bytes' => 'integer',
        'entity_id' => 'integer',
        'purged_at' => 'datetime',
    ];

    public static function hashPath(string $disk, string $path): string
    {
        return hash('sha256', $disk.'|'.ltrim($path, '/'));
    }
}
