<?php

namespace Tests\Feature;

use App\Models\SmsLog;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Sign-up and login while SMS codes are switched off (SMS_CODES=false), plus staff account tools. */
class NoSmsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sms.codes' => false]);
    }

    public function test_a_number_is_kept_but_marked_unconfirmed(): void
    {
        $this->post('/signup', ['role' => 'worker', 'username' => 'juan', 'phone' => '0917 555 0142'])->assertRedirect(route('signup.password'));
        $this->post('/signup/password', ['password' => 'mangga ulan bisikleta', 'password_confirmation' => 'mangga ulan bisikleta', 'adult' => 1, 'terms' => 1, 'consent' => 1])
            ->assertRedirect(route('recovery.show'));

        $user = User::where('username', 'juan')->firstOrFail();
        $this->assertSame('09175550142', $user->phone);
        $this->assertFalse($user->phoneConfirmed());
        $this->assertSame(0, SmsLog::count());
    }

    public function test_resend_is_closed_when_codes_are_off(): void
    {
        $this->post('/signup', ['role' => 'worker', 'username' => 'juan', 'phone' => '09175550142']);
        $this->post('/signup/resend')->assertNotFound();
    }

    public function test_staff_log_in_with_password_only(): void
    {
        $staff = User::factory()->staff()->create();

        $this->post('/login', ['login' => $staff->username, 'password' => UserFactory::PASSWORD])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($staff);
        $this->assertSame(0, SmsLog::count());
    }

    public function test_staff_see_how_to_check_the_person(): void
    {
        $staff = User::factory()->staff()->create();

        $unconfirmed = $this->worker('pending');
        $this->actingAs($staff)->get(route('admin.review', $unconfirmed))->assertSee('Number not confirmed by SMS');
        $this->actingAs($staff)->get(route('admin.queue'))->assertSee('number not confirmed');

        $relative = $this->worker('pending');
        $relative->forceFill(['phone' => null, 'contact_name' => 'Maria (sister)', 'contact_phone' => '09181234567'])->save();
        $this->actingAs($staff)->get(route('admin.review', $relative))->assertSee('Call the contact, Maria (sister), on 0918 123 4567', false);

        $nobody = $this->worker('pending');
        $nobody->forceFill(['phone' => null])->save();
        $this->actingAs($staff)->get(route('admin.review', $nobody))->assertSee('face to face');
    }

    public function test_worker_without_phone_adds_a_relative_number(): void
    {
        $worker = $this->worker();
        $worker->forceFill(['phone' => null])->save();
        $profile = $worker->workerProfile;

        $this->actingAs($worker)->post(route('profile.update'), [
            'first_name' => $profile->first_name, 'last_name' => $profile->last_name, 'birthday' => '1985-03-14',
            'barangay_id' => $profile->barangay_id, 'trades' => $profile->trades->pluck('id')->all(),
            'years_experience' => 18, 'daily_rate' => 650,
            'contact_name' => 'Maria (sister)', 'contact_phone' => '0918 123 4567',
        ])->assertSessionHasNoErrors();

        $worker->refresh();
        $this->assertNull($worker->phone);
        $this->assertSame('09181234567', $worker->contact_phone);
        $this->assertSame('09181234567', $worker->reachNumber());
    }

    public function test_staff_give_a_temporary_password_and_the_person_must_change_it(): void
    {
        $worker = $this->worker();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.accounts', ['q' => $worker->username]))->assertSee('Give a temporary password');
        $this->actingAs($staff)->post(route('admin.accounts.password', $worker))->assertSessionHasErrors('checked');

        $this->actingAs($staff)->post(route('admin.accounts.password', $worker), ['checked' => 1])
            ->assertRedirect(route('admin.accounts', ['q' => $worker->username]));
        $temporary = session('temporary_password');
        $this->assertMatchesRegularExpression('/^obreros-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $temporary);
        $this->assertTrue($worker->fresh()->password_must_change);

        $this->post('/logout');
        $this->post('/login', ['login' => $worker->username, 'password' => $temporary])->assertRedirect(route('password.edit'));
        $this->get(route('home'))->assertRedirect(route('password.edit'));

        $this->post(route('password.update'), ['current_password' => $temporary, 'password' => '12345678', 'password_confirmation' => '12345678'])
            ->assertSessionHasErrors('password');
        $this->post(route('password.update'), ['current_password' => $temporary, 'password' => 'bag-o nga password', 'password_confirmation' => 'bag-o nga password'])
            ->assertRedirect(route('recovery.show'));

        $worker->refresh();
        $this->assertFalse($worker->password_must_change);
        $this->assertTrue(Hash::check('bag-o nga password', $worker->password));
        $this->assertNotNull($worker->recovery_code, 'a new recovery code is given after a staff reset');
        $this->get(route('home'))->assertOk();
    }

    public function test_verifiers_cannot_reset_passwords_and_staff_passwords_cannot_be_reset(): void
    {
        $worker = $this->worker();
        $verifier = User::factory()->staff('verifier')->create();
        $admin = User::factory()->staff()->create();

        $this->actingAs($verifier)->post(route('admin.accounts.password', $worker), ['checked' => 1])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.accounts.password', $verifier), ['checked' => 1])->assertForbidden();
    }

    public function test_promote_command_makes_a_signed_up_account_staff(): void
    {
        $user = User::factory()->create(['username' => 'eloise']);

        $this->artisan('obrero:promote', ['login' => 'Eloise', '--role' => 'super_admin'])->assertSuccessful();
        $user->refresh();
        $this->assertTrue($user->isStaff());
        $this->assertSame('super_admin', $user->staff_role);
        $this->assertTrue(Hash::check(UserFactory::PASSWORD, $user->password), 'the password chosen at sign-up is kept');

        $this->artisan('obrero:promote', ['login' => 'nobody.here'])->assertFailed();
        $this->artisan('obrero:promote', ['login' => $this->worker()->username])->assertFailed();
    }
}
