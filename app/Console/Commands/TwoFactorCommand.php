<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Console\Command;

class TwoFactorCommand extends Command
{
    protected $signature = 'security:two-factor
                            {email? : Admin email to target}
                            {--reset : Generate a fresh enrollment (user re-enrolls at next login)}
                            {--off : Disable 2FA for the user entirely}';

    protected $description = 'Inspect or break-glass reset admin two-factor authentication';

    public function handle(TwoFactorService $twoFactor): int
    {
        $email = $this->argument('email');

        if ($email === null) {
            $admins = User::query()->whereHas('role', fn ($q) => $q->where('is_admin_role', true))->orderBy('id')->get(['id', 'name', 'email']);
            $this->table(
                ['id', 'name', 'email', 'enrolled', 'recovery codes', 'confirmed at'],
                $admins->map(fn ($u) => [
                    $u->id, $u->name, $u->email,
                    $twoFactor->isEnrolled($u) ? 'yes' : ($u->two_factor_secret ? 'pending setup' : 'no'),
                    $twoFactor->isEnrolled($u) ? $twoFactor->recoveryCodesLeft($u) : '—',
                    $u->two_factor_confirmed_at?->format('Y-m-d H:i') ?? '—',
                ])->all(),
            );
            $this->info('Usage: php artisan security:two-factor {email} --reset|--off');

            return self::SUCCESS;
        }

        $user = User::query()->where('email', $email)->first();
        if (! $user || ! $user->role?->is_admin_role) {
            $this->error("No admin account with email {$email}.");

            return self::FAILURE;
        }

        if ($this->option('off')) {
            $twoFactor->disable($user);
            $this->info("2FA disabled for {$user->email} — the next login will force a new enrollment.");

            return self::SUCCESS;
        }

        if ($this->option('reset')) {
            $twoFactor->startSetup($user);
            $this->info("2FA reset for {$user->email} — a new QR/secret is shown at the next login.");

            return self::SUCCESS;
        }

        $this->line("{$user->email}: enrolled=".($twoFactor->isEnrolled($user) ? 'yes' : 'no')
            .' recovery_codes='.$twoFactor->recoveryCodesLeft($user)
            .' confirmed='.($user->two_factor_confirmed_at?->format('Y-m-d H:i') ?? '—'));

        return self::SUCCESS;
    }
}
