<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * HR employee record (Phase 15). employee_code is generated as EMP-0001, EMP-0002 …
 */
class Employee extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_RESIGNED = 'resigned';

    protected $fillable = [
        'employee_code', 'name', 'phone', 'email', 'nid', 'address',
        'department_id', 'designation_id', 'warehouse_id', 'is_sales_staff', 'joining_date', 'employment_type', 'basic_salary',
        'bank_name', 'bank_account', 'bkash_number', 'photo_path', 'user_id', 'status', 'note',
    ];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'basic_salary' => 'decimal:2',
            'warehouse_id' => 'integer',
            'is_sales_staff' => 'boolean',
        ];
    }

    /* ------------------------------------------------------------------ relations */

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Home branch (Phase 21) — used for the staff sales statement + commission rows. */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function commissionEntries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function salaryComponents(): BelongsToMany
    {
        return $this->belongsToMany(SalaryComponent::class, 'employee_salary_components');
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    /* ------------------------------------------------------------------ scopes */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /** Sales staff (Phase 21) — can be picked as the "Sold by" of a POS sale and earn commission. */
    public function scopeSalesStaff(Builder $query): Builder
    {
        return $query->where('is_sales_staff', true);
    }

    public function scopeActiveSalesStaff(Builder $query): Builder
    {
        return $query->where('is_sales_staff', true)->where('status', self::STATUS_ACTIVE);
    }

    /* ------------------------------------------------------------------ helpers */

    /** Next employee code: EMP-0001, EMP-0002 … */
    public static function nextCode(): string
    {
        $last = static::query()->where('employee_code', 'like', 'EMP-%')->orderByDesc('employee_code')->value('employee_code');
        $n = $last ? ((int) substr((string) $last, 4)) + 1 : 1;

        return 'EMP-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return (string) config('hr.statuses.'.$this->status.'.label', ucfirst((string) $this->status));
    }

    public function statusClass(): string
    {
        return (string) config('hr.statuses.'.$this->status.'.class', 'muted');
    }

    public function employmentTypeLabel(): string
    {
        return (string) config('hr.employment_types.'.$this->employment_type, ucfirst((string) $this->employment_type));
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** Initials for the avatar placeholder (e.g. "Rahim Uddin" → "RU"). */
    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $out = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $out .= mb_strtoupper(mb_substr($p, 0, 1));
        }

        return $out !== '' ? $out : '?';
    }
}
