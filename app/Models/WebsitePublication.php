<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsitePublication extends Model
{
    protected $fillable = [
        'generated_website_id',
        'business_id',
        'public_slug',
        'status',
        'published_snapshot',
        'published_by',
        'published_at',
        'unpublished_at',
    ];

    protected function casts(): array
    {
        return [
            'published_snapshot' => 'array',
            'published_at' => 'datetime',
            'unpublished_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(GeneratedWebsite::class, 'generated_website_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
