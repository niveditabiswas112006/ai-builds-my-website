<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClarificationRequest extends Model
{
    protected $fillable = [
        'business_id',
        'field_key',
        'issue_type',
        'title',
        'prompt_message',
        'candidate_options',
        'status',
        'resolution_value',
        'resolution_structured',
        'resolved_by_user_id',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'candidate_options' => 'array',
            'resolution_structured' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }
}
