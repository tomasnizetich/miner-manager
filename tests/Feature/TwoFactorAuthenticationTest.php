<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_register(): void
    {
        $this->post('/register', [
            'name' => 'Satoshi',
            'email' => 'satoshi@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertRedirect('/miners');

        $this->assertAuthenticated();
    }

    public function test_users_without_2fa_log_in_directly(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/miners');

        $this->assertAuthenticatedAs($user);
    }

    public function test_users_with_2fa_must_pass_the_totp_challenge(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $this->post('/two-factor-challenge', ['code' => '000000'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $validCode = (new Google2FA)->getCurrentOtp('JBSWY3DPEHPK3PXP');

        $this->post('/two-factor-challenge', ['code' => $validCode])->assertRedirect('/miners');
        $this->assertAuthenticatedAs($user);
    }
}
