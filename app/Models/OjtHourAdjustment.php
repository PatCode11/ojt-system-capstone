<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OjtHourAdjustment extends Model
{
    /**
     * Mass assignable attributes.
     */
    protected $fillable = [
        'ojt_assignment_id',
        'created_by',
        'minutes_delta',
        'previous_total_minutes',
        'new_total_minutes',
        'reason',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'minutes_delta' => 'integer',
            'previous_total_minutes' => 'integer',
            'new_total_minutes' => 'integer',
        ];
    }

    /**
     * Related OJT Assignment.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(
            OjtAssignment::class,
            'ojt_assignment_id'
        );
    }

    /**
     * Administrator who recorded the adjustment.
     */
    public function administrator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        )->withTrashed();
    }
}