<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationRecord extends Model
{
    protected $fillable = [
        'business_id',
        'field_key',
        'field_label',
        'confirmed_value',
        'confirmed_structured',
        'verification_status',
        'chosen_source_name',
        'chosen_source_reference',
        'verified_by_user_id',
        'notes',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_structured' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
