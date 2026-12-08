<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UploadedFile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'business_id',
        'user_id',
        'file_category',
        'original_name',
        'stored_path',
        'disk',
        'mime_type',
        'file_size',
        'sha256_hash',
        'extracted_text',
        'extraction_status',
        'extraction_error',
        'is_public_asset',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_public_asset' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
