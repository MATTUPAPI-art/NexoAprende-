<?php

namespace Tests;

use App\Http\Middleware\RequirePrivilegedMfa;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Authorization fixtures stand in for a completed login. MFA tests use the
    // actual HTTP login or be() to exercise sessions without that proof.
    public function actingAs(UserContract $user, $guard = null)
    {
        if ($user instanceof User && $user->requiresTwoFactor()) {
            if (! $user->hasEnabledTwoFactorAuthentication()) {
                $user->forceFill([
                    'two_factor_secret' => 'fixture-factor-for-authorization',
                    'two_factor_confirmed_at' => now(),
                ]);
            }
            $this->withSession(['auth.mfa_proof' => RequirePrivilegedMfa::proof($user)]);
        }

        return parent::actingAs($user, $guard);
    }
}
