<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'alt_phone', 'gender', 'date_of_birth', 'admin_note', 'last_login_at',
        'password', 'role_id', 'is_active', 'reward_points', 'email_verified_at',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'reward_points' => 'integer',
            'two_factor_confirmed_at' => 'datetime',
            'date_of_birth' => 'date',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function defaultAddress(): HasOne
    {
        return $this->hasOne(Address::class)->where('is_default', true);
    }

    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function rewardEvents(): HasMany
    {
        return $this->hasMany(RewardEvent::class);
    }

    public function isAdmin(): bool
    {
        return (bool) $this->role?->is_admin_role;
    }

    public function isVendor(): bool
    {
        return $this->role?->key === 'vendor';
    }

    public function isCustomer(): bool
    {
        return $this->role?->key === 'customer';
    }

    /**
     * Phase 22C — password reset goes through the Mail & SMS centre (editable template +
     * logs + the SMTP configured under SMS & Mail → Mail Settings).
     */
    public function sendPasswordResetNotification($token): void
    {
        try {
            // Admin and vendor accounts land on the sign-in screen of their own panel.
            $panel = $this->isAdmin() ? 'admin' : ($this->isVendor() ? 'vendor' : null);
            $params = ['token' => $token, 'email' => $this->email];
            if ($panel !== null) {
                $params['panel'] = $panel;
            }

            app(\App\Services\Messaging\NotificationService::class)->sendEvent('password_reset', [
                'name' => $this->name,
                'email' => $this->email,
                'reset_link' => route('password.reset', $params),
                'minutes' => (int) config('auth.passwords.users.expire', 60),
            ], $this);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Password reset notification failed: '.$e->getMessage());
        }
    }

    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');
    }
}
