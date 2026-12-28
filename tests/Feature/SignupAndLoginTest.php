<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SignupAndLoginTest extends TestCase
{
    private function sentCode(string $phone): string
    {
        // Codes are only stored hashed, so swap in a known one for the test.
        OtpCode::where('phone', $phone)->latest('id')->first()->update(['code_hash' => Hash::make('246810')]);

        return '246810';
    }

    public function test_worker_signs_up_with_phone_code_and_pin(): void
    {
        $this->get('/')->assertOk()->assertSee('Skills first');

        $this->post('/signup', ['role' => 'worker', 'phone' => '+63 917 555 0142'])->assertRedirect('/signup/code');
        $this->assertDatabaseHas('sms_logs', ['phone' => '09175550142', 'kind' => 'otp']);

        $this->post('/signup/code', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/signup/code', ['code' => $this->sentCode('09175550142')])->assertRedirect('/signup/pin');

        $this->post('/signup/pin', ['pin' => '123456', 'pin_confirmation' => '123456', 'adult' => 1, 'terms' => 1, 'consent' => 1])
            ->assertSessionHasErrors('pin');
        $this->post('/signup/pin', ['pin' => '482913', 'pin_confirmation' => '482913', 'adult' => 1, 'terms' => 1])
            ->assertSessionHasErrors('consent');
        $this->post('/signup/pin', ['pin' => '482913', 'pin_confirmation' => '482913', 'adult' => 1, 'terms' => 1, 'consent' => 1])
            ->assertRedirect('/me');

        $user = User::where('phone', '09175550142')->first();
        $this->assertSame('worker', $user->role);
        $this->assertNotNull($user->consented_at);
        $this->assertTrue($user->phoneConfirmed(), 'a number confirmed by SMS code is marked as such');
        $this->assertAuthenticatedAs($user);
    }

    public function test_cannot_skip_the_code_step(): void
    {
        $this->post('/signup', ['role' => 'worker', 'phone' => '09175550142']);
        $this->get('/signup/pin')->assertRedirect('/signup');
        $this->post('/signup/pin', ['pin' => '482913', 'pin_confirmation' => '482913', 'adult' => 1, 'terms' => 1, 'consent' => 1])
            ->assertRedirect('/signup');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_bad_number_is_refused(): void
    {
        $this->post('/signup', ['role' => 'worker', 'phone' => '12345'])->assertSessionHasErrors('phone');
        $this->assertSame(0, SmsLog::count());
    }

    public function test_code_locks_after_too_many_wrong_tries(): void
    {
        app(OtpService::class)->send('09175550142', 'signup');
        $this->sentCode('09175550142');
        $otp = app(OtpService::class);
        foreach (range(1, OtpService::MAX_ATTEMPTS) as $i) {
            $this->assertFalse($otp->verify('09175550142', 'signup', '111111'));
        }
        $this->assertFalse($otp->verify('09175550142', 'signup', '246810'));
    }

    public function test_login_with_number_and_pin(): void
    {
        $user = User::factory()->create(['phone' => '09181234567']);

        $this->post('/login', ['phone' => '0918 123 4567', 'pin' => '111222'])->assertSessionHasErrors('pin');
        $this->assertGuest();

        $this->post('/login', ['phone' => '0918 123 4567', 'pin' => '482913'])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_login_needs_an_sms_code(): void
    {
        $staff = User::factory()->staff()->create(['phone' => '09181112222']);

        $this->post('/login', ['phone' => '09181112222', 'pin' => '482913'])->assertRedirect('/login/code');
        $this->assertGuest();

        $this->post('/login/code', ['code' => $this->sentCode('09181112222')])->assertRedirect('/home');
        $this->assertAuthenticatedAs($staff);
    }

    public function test_suspended_account_cannot_log_in(): void
    {
        User::factory()->create(['phone' => '09181234567', 'status' => 'suspended']);
        $this->post('/login', ['phone' => '09181234567', 'pin' => '482913'])->assertSessionHasErrors('phone');
        $this->assertGuest();
    }
}
