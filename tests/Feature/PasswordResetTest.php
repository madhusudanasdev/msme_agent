<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_reset_password_using_an_emailed_link_once(): void
    {
        Notification::fake();
        config(['app.url' => 'https://example.test/advisory']);
        $user = $this->createUser();

        $this->get('/login')->assertOk()->assertSee('Forgot password?');
        $this->get('/forgot-password')->assertOk()->assertSee('Send reset link');
        $this->from('/forgot-password')->post('/forgot-password', ['email' => strtoupper($user->email)])
            ->assertRedirect('/forgot-password')->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $url = $notification->toMail($user)->actionUrl;
        $this->assertStringStartsWith('https://example.test/advisory/reset-password/', $url);
        $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))
            ->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertSee($user->email);

        $form = [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];

        $this->post('/reset-password', $form)->assertRedirect('/login')->assertSessionHas('status');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->post('/reset-password', $form)->assertRedirect('/forgot-password')->assertSessionHasErrors('email');

        $this->post('/login', ['email' => $user->email, 'password' => 'old-password'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'new-password'])->assertRedirect('/months');
        $this->assertAuthenticatedAs($user);
    }

    public function test_unknown_email_gets_generic_status_and_expired_token_cannot_reset_password(): void
    {
        Notification::fake();
        $user = $this->createUser();

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'unknown@example.test'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', 'If an account exists for that email, you will receive a password reset link.');
        Notification::assertNothingSent();

        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect('/forgot-password')->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Reset test user',
            'email' => 'password-reset@example.test',
            'password' => Hash::make('old-password'),
        ]);
    }
}
