<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PHPUnit\Framework\Attributes\Test;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_user_can_register(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Jane Miner',
            'email' => 'jane@example.com',
            'password' => 'correct-horse-battery-staple',
            'password_confirmation' => 'correct-horse-battery-staple',
        ])->assertRedirect('/miners');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'jane@example.com']);
    }

    #[Test]
    public function a_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-password'])
            ->assertRedirect('/miners');
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();
    }

    #[Test]
    public function a_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertTooManyRequests();
    }

    #[Test]
    public function users_with_2fa_must_pass_the_totp_challenge(): void
    {
        [$user, $secret] = $this->userWithTwoFactor();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-password'])
            ->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
        $this->get(route('miners.index'))->assertRedirect(route('login'));

        $this->post(route('two-factor.login.store'), ['code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertRedirect('/miners');

        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function an_invalid_totp_code_is_rejected(): void
    {
        [$user] = $this->userWithTwoFactor();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-password']);

        $this->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    #[Test]
    public function a_recovery_code_can_be_used_once(): void
    {
        [$user] = $this->userWithTwoFactor();
        $code = $user->recoveryCodes()[0];

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-password']);
        $this->post(route('two-factor.login.store'), ['recovery_code' => $code])->assertRedirect('/miners');
        $this->assertAuthenticatedAs($user);

        $this->assertNotContains($code, $user->fresh()->recoveryCodes());
    }

    #[Test]
    public function a_user_can_enable_and_confirm_2fa_from_the_profile_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('two-factor.enable'))
            ->assertRedirect();

        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);

        $this->get(route('profile.show'))->assertOk()->assertSee('<svg', false);

        $code = (new Google2FA)->getCurrentOtp(decrypt($user->two_factor_secret));
        $this->post(route('two-factor.confirm'), ['code' => $code])->assertRedirect();

        $this->assertTrue($user->fresh()->hasEnabledTwoFactor());
    }

    #[Test]
    public function enabling_2fa_requires_password_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('two-factor.enable'))
            ->assertRedirect(route('password.confirm'));

        $this->assertNull($user->fresh()->two_factor_secret);
    }

    private function userWithTwoFactor(): array
    {
        $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();

        $user = User::factory()->create(['password' => 'secret-password']);
        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1', 'recovery-code-2'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return [$user, $secret];
    }
}
