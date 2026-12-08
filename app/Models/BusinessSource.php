<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessSource extends Model
{
    protected $fillable = [
        'business_id',
        'source_type',
        'source_name',
        'source_url',
        'status',
        'status_reason',
        'raw_excerpt',
        'metadata',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'fetched_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function extractedDetails(): HasMany
    {
        return $this->hasMany(ExtractedBusinessDetail::class);
    }
}
