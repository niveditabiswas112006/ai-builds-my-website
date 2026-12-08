<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtractedBusinessDetail extends Model
{
    protected $fillable = [
        'business_id',
        'business_source_id',
        'uploaded_file_id',
        'field_key',
        'field_label',
        'extracted_value',
        'structured_value',
        'source_name',
        'source_reference',
        'verification_status',
        'confidence',
        'is_confirmed',
    ];

    protected function casts(): array
    {
        return [
            'structured_value' => 'array',
            'confidence' => 'float',
            'is_confirmed' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(BusinessSource::class, 'business_source_id');
    }

    public function uploadedFile(): BelongsTo
    {
        return $this->belongsTo(UploadedFile::class);
    }
}
