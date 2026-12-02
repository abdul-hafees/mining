<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorToggleTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function turning_2fa_on_requires_the_correct_password(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->actingAs($user)
            ->post(route('profile.two-factor.enable'), ['password' => 'wrong-password'])
            ->assertSessionHasErrorsIn('twoFactorToggle', 'password');

        $this->assertNull($user->fresh()->two_factor_secret);
    }

    #[Test]
    public function the_modal_reopens_after_a_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->actingAs($user)
            ->from(route('profile.show'))
            ->followingRedirects()
            ->post(route('profile.two-factor.enable'), ['password' => 'wrong-password'])
            ->assertSee('data-autoopen', false)
            ->assertSee('The password is incorrect.');
    }

    #[Test]
    public function turning_2fa_on_shows_the_qr_code_but_does_not_enforce_it_until_confirmed(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->actingAs($user)
            ->post(route('profile.two-factor.enable'), ['password' => 'secret-password'])
            ->assertRedirect(route('profile.show'));

        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertFalse($user->hasEnabledTwoFactor());

        $this->get(route('profile.show'))
            ->assertSee('Setup not finished')
            ->assertSee('<svg', false);
    }

    #[Test]
    public function full_flow_switch_on_scan_confirm_then_login_asks_for_the_code(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->actingAs($user)->post(route('profile.two-factor.enable'), ['password' => 'secret-password']);
        $secret = decrypt($user->fresh()->two_factor_secret);

        $this->post(route('two-factor.confirm'), ['code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->hasEnabledTwoFactor());
        $this->get(route('profile.show'))->assertSee('Enabled')->assertSee('aria-checked="true"', false);

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-password'])
            ->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
    }

    #[Test]
    public function turning_2fa_off_requires_the_correct_password(): void
    {
        $user = $this->userWithConfirmedTwoFactor();

        $this->actingAs($user)
            ->delete(route('profile.two-factor.disable'), ['password' => 'wrong-password'])
            ->assertSessionHasErrorsIn('twoFactorToggle', 'password');

        $this->assertTrue($user->fresh()->hasEnabledTwoFactor());

        $this->delete(route('profile.two-factor.disable'), ['password' => 'secret-password'])
            ->assertRedirect(route('profile.show'));

        $this->assertFalse($user->fresh()->hasEnabledTwoFactor());
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    #[Test]
    public function password_attempts_on_the_switch_are_rate_limited(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        $this->actingAs($user);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('profile.two-factor.enable'), ['password' => 'guess-'.$i]);
        }

        $this->post(route('profile.two-factor.enable'), ['password' => 'secret-password'])
            ->assertTooManyRequests();
    }

    private function userWithConfirmedTwoFactor(): User
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        $user->forceFill([
            'two_factor_secret' => encrypt((new Google2FA)->generateSecretKey()),
            'two_factor_recovery_codes' => encrypt(json_encode(['code-1', 'code-2'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $user;
    }
}
