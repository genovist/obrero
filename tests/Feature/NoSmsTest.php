<?php

namespace Tests\Feature;

use App\Models\SmsLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Sign-up and login while SMS codes are switched off (SMS_CODES=false). */
class NoSmsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sms.codes' => false]);
    }

    public function test_sign_up_skips_the_code_and_marks_the_number_unconfirmed(): void
    {
        $this->get('/signup')->assertSee('Continue')->assertDontSee('Send me a code');

        $this->post('/signup', ['role' => 'worker', 'phone' => '0917 555 0142'])->assertRedirect(route('signup.pin'));
        $this->post('/signup/pin', ['pin' => '583920', 'pin_confirmation' => '583920', 'adult' => 1, 'terms' => 1, 'consent' => 1])
            ->assertRedirect(route('profile.edit'));

        $user = User::where('phone', '09175550142')->firstOrFail();
        $this->assertNull($user->phone_verified_at);
        $this->assertFalse($user->phoneConfirmed());
        $this->assertSame(0, SmsLog::count());
    }

    public function test_resend_is_closed_when_codes_are_off(): void
    {
        $this->post('/signup', ['role' => 'worker', 'phone' => '09175550142']);
        $this->post('/signup/resend')->assertNotFound();
    }

    public function test_staff_log_in_with_pin_only(): void
    {
        $staff = User::factory()->staff()->create();

        $this->post('/login', ['phone' => $staff->phone, 'pin' => '482913'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($staff);
        $this->assertSame(0, SmsLog::count());
    }

    public function test_staff_see_the_unconfirmed_number_warning(): void
    {
        $worker = $this->worker('pending');
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.review', $worker))->assertSee('Number not confirmed by SMS');
        $this->actingAs($staff)->get(route('admin.queue'))->assertSee('number not confirmed');
    }

    public function test_staff_give_a_temporary_pin_and_the_person_must_change_it(): void
    {
        $worker = $this->worker();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.accounts', ['phone' => $worker->phone]))->assertSee('Give a temporary PIN');
        $this->actingAs($staff)->post(route('admin.accounts.pin', $worker))->assertSessionHasErrors('checked');

        $response = $this->actingAs($staff)->post(route('admin.accounts.pin', $worker), ['checked' => 1]);
        $temporary = session('temporary_pin');
        $response->assertRedirect(route('admin.accounts', ['phone' => $worker->phone]));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $temporary);
        $this->assertTrue($worker->fresh()->pin_must_change);

        $this->post('/logout');
        $this->post('/login', ['phone' => $worker->phone, 'pin' => $temporary])->assertRedirect(route('pin.edit'));
        $this->get(route('home'))->assertRedirect(route('pin.edit'));

        $this->post(route('pin.update'), ['current_pin' => $temporary, 'pin' => '111111', 'pin_confirmation' => '111111'])
            ->assertSessionHasErrors('pin');
        $this->post(route('pin.update'), ['current_pin' => $temporary, 'pin' => '709214', 'pin_confirmation' => '709214'])
            ->assertRedirect(route('home'));

        $worker->refresh();
        $this->assertFalse($worker->pin_must_change);
        $this->assertTrue(Hash::check('709214', $worker->pin));
        $this->get(route('home'))->assertOk();
    }

    public function test_verifiers_cannot_reset_pins_and_staff_pins_cannot_be_reset(): void
    {
        $worker = $this->worker();
        $verifier = User::factory()->staff('verifier')->create();
        $admin = User::factory()->staff()->create();

        $this->actingAs($verifier)->post(route('admin.accounts.pin', $worker), ['checked' => 1])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.accounts.pin', $verifier), ['checked' => 1])->assertForbidden();
    }

    public function test_promote_command_makes_a_signed_up_account_staff(): void
    {
        $user = User::factory()->create(['phone' => '09175550142']);

        $this->artisan('obrero:promote', ['phone' => '0917 555 0142', '--role' => 'super_admin'])->assertSuccessful();
        $user->refresh();
        $this->assertTrue($user->isStaff());
        $this->assertSame('super_admin', $user->staff_role);
        $this->assertTrue(Hash::check('482913', $user->pin), 'the PIN chosen at sign-up is kept');

        $this->artisan('obrero:promote', ['phone' => '09999999999'])->assertFailed();
        $this->artisan('obrero:promote', ['phone' => $this->worker()->phone])->assertFailed();
    }
}
