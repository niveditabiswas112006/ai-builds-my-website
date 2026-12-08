<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteSection extends Model
{
    protected $fillable = [
        'generated_website_id',
        'section_key',
        'title',
        'is_enabled',
        'sort_order',
        'content',
        'draft_regeneration',
        'last_edited_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
            'content' => 'array',
            'draft_regeneration' => 'array',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(GeneratedWebsite::class, 'generated_website_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by');
    }
}
