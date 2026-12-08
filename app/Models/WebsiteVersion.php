<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteVersion extends Model
{
    protected $fillable = [
        'generated_website_id',
        'version_number',
        'created_by',
        'change_summary',
        'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'snapshot' => 'array',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(GeneratedWebsite::class, 'generated_website_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
