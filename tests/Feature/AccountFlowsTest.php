<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** Sign in, wrong password lockout, sign out, forgot password, reset, change password, profile. */
class AccountFlowsTest extends TestCase
{
    private function owner(): User
    {
        $tag = uniqid();
        $f = Facility::forceCreate(['name' => "Acct Home {$tag}", 'subscription_status' => 'active', 'plan' => 'facility']);
        $u = User::forceCreate(['name' => 'Ann Owner', 'email' => "ann{$tag}@example.com", 'password' => Hash::make('Correct-horse-42'),
            'role' => 'admin', 'facility_id' => $f->id, 'plan' => 'facility', 'subscription_status' => 'active', 'email_verified_at' => now()]);
        \App\Models\LegalAcceptance::record($u, 'baa', ['signer_title' => 'Owner', 'organization' => $f->name]);

        return $u;
    }

    public function test_sign_in_wrong_password_lockout_and_sign_out(): void
    {
        config(['security.two_factor.enabled' => false]);
        $u = $this->owner();
        $this->get('/login')->assertOk();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $u->email, 'password' => 'wrong-password']);
        }
        $this->assertGuest();
        // Locked for a minute even with the right password.
        $this->post('/login', ['email' => $u->email, 'password' => 'Correct-horse-42'])->assertSessionHasErrors('email');
        $this->assertGuest();

        \Illuminate\Support\Facades\RateLimiter::clear(strtolower($u->email) . '|127.0.0.1');
        $this->post('/login', ['email' => $u->email, 'password' => 'Correct-horse-42'])->assertRedirect();
        $this->assertAuthenticatedAs($u);
        $this->assertTrue(\DB::table('audit_logs')->where('user_id', $u->id)->where('action', 'Login')->exists(), 'sign-in is written to the access log');

        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_two_step_code_is_required_when_turned_on(): void
    {
        config(['security.two_factor.enabled' => true]);
        $u = $this->owner();
        $this->post('/login', ['email' => $u->email, 'password' => 'Correct-horse-42']);
        $this->get('/facility-admin/home')->assertRedirect(); // not in until the emailed code is entered
    }

    public function test_forgot_and_reset_password(): void
    {
        Notification::fake();
        $u = $this->owner();
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $u->email])->assertSessionHasNoErrors();
        Notification::assertSentTo($u, ResetPassword::class);

        $token = Password::createToken($u);
        $this->get('/reset-password/' . $token . '?email=' . urlencode($u->email))->assertOk();
        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'New-Pass-word-77', 'password_confirmation' => 'New-Pass-word-77'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('New-Pass-word-77', $u->fresh()->password));
    }

    public function test_change_password_and_profile(): void
    {
        config(['security.two_factor.enabled' => false]);
        $u = $this->owner();
        $this->actingAs($u)->get('/profile')->assertOk()->assertSee('Language')->assertSee('Close account');
        $this->put('/password', ['current_password' => 'nope', 'password' => 'Another-Pass-88', 'password_confirmation' => 'Another-Pass-88'])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->put('/password', ['current_password' => 'Correct-horse-42', 'password' => 'Another-Pass-88', 'password_confirmation' => 'Another-Pass-88'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Another-Pass-88', $u->fresh()->password));
        $this->patch('/profile', ['name' => 'Ann B. Owner', 'email' => $u->email])->assertSessionHasNoErrors();
        $this->assertSame('Ann B. Owner', $u->fresh()->name);
    }
}
