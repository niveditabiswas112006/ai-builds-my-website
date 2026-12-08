<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class GeneratedWebsite extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'business_id',
        'business_category_style',
        'theme_config',
        'site_title',
        'tagline',
        'navigation_items',
        'status',
        'current_version_number',
        'generation_model',
        'fact_check_report',
        'last_generated_at',
    ];

    protected function casts(): array
    {
        return [
            'theme_config' => 'array',
            'navigation_items' => 'array',
            'fact_check_report' => 'array',
            'current_version_number' => 'integer',
            'last_generated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(WebsiteSection::class)->orderBy('sort_order');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(WebsiteVersion::class)->orderByDesc('version_number');
    }

    public function publications(): HasMany
    {
        return $this->hasMany(WebsitePublication::class);
    }

    public function latestPublication(): HasOne
    {
        return $this->hasOne(WebsitePublication::class)->latestOfMany();
    }
}
