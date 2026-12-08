<?php

namespace App\Models;

use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'city',
        'full_address',
        'category',
        'description',
        'instagram_url',
        'facebook_url',
        'existing_website_url',
        'google_business_url',
        'status',
        'slug',
        'confirmed_snapshot',
        'pipeline_log',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_snapshot' => 'array',
            'pipeline_log' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(BusinessSource::class);
    }

    public function uploadedFiles(): HasMany
    {
        return $this->hasMany(UploadedFile::class);
    }

    public function extractedDetails(): HasMany
    {
        return $this->hasMany(ExtractedBusinessDetail::class);
    }

    public function verificationRecords(): HasMany
    {
        return $this->hasMany(VerificationRecord::class);
    }

    public function clarificationRequests(): HasMany
    {
        return $this->hasMany(ClarificationRequest::class);
    }

    public function generatedWebsites(): HasMany
    {
        return $this->hasMany(GeneratedWebsite::class);
    }

    public function latestWebsite(): HasOne
    {
        return $this->hasOne(GeneratedWebsite::class)->latestOfMany();
    }

    public function publications(): HasMany
    {
        return $this->hasMany(WebsitePublication::class);
    }

    public function activePublication(): HasOne
    {
        return $this->hasOne(WebsitePublication::class)->where('status', 'published')->latestOfMany();
    }
}
