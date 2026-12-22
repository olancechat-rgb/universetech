<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Leave policy (Phase 15) — e.g. Annual Leave 15 days paid, Unpaid Leave 0 days.
 */
class LeaveType extends Model
{
    protected $fillable = ['name', 'days_per_year', 'is_paid', 'is_active'];

    protected function casts(): array
    {
        return [
            'days_per_year' => 'integer',
            'is_paid' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }
}
