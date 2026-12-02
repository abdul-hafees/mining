<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Log in');
        $this->get('/register')->assertOk()->assertSee('Create an account');
    }

    #[Test]
    public function authenticated_pages_render(): void
    {
        $user = User::factory()->create();
        $miner = Miner::factory()->for($user)->create();

        $this->actingAs($user);

        $this->get(route('miners.index'))->assertOk()->assertSee($miner->name);
        $this->get(route('miners.create'))->assertOk()->assertSee('Add miner');
        $this->get(route('miners.edit', $miner))->assertOk()->assertSee('Pool change history');
        $this->get(route('profile.show'))->assertOk()->assertSee('Two-factor authentication')->assertSee('Disabled');
        $this->get(route('password.confirm'))->assertOk()->assertSee('Confirm your password');
    }

    #[Test]
    public function the_two_factor_challenge_page_renders(): void
    {
        $user = User::factory()->create();

        $this->withSession(['login.id' => $user->id])
            ->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('Authentication code');
    }

    #[Test]
    public function security_headers_are_sent(): void
    {
        $this->get('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
    }
}
