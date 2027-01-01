<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\SmsLog;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Sign-up and login with SMS codes switched on (SMS_CODES=true, the default in code). */
class SignupAndLoginTest extends TestCase
{
    private const AGREE = ['adult' => 1, 'terms' => 1, 'consent' => 1];

    private function sentCode(string $phone): string
    {
        // Codes are only stored hashed, so swap in a known one for the test.
        OtpCode::where('phone', $phone)->latest('id')->first()->update(['code_hash' => Hash::make('246810')]);

        return '246810';
    }

    public function test_worker_signs_up_with_username_number_code_and_password(): void
    {
        $this->get('/')->assertOk();

        $this->post('/signup', ['role' => 'worker', 'username' => 'Juan.DelaCruz', 'phone' => '+63 917 555 0142'])->assertRedirect('/signup/code');
        $this->assertDatabaseHas('sms_logs', ['phone' => '09175550142', 'kind' => 'otp']);

        $this->post('/signup/code', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/signup/code', ['code' => $this->sentCode('09175550142')])->assertRedirect('/signup/password');

        $this->post('/signup/password', ['password' => 'password123', 'password_confirmation' => 'password123'] + self::AGREE)
            ->assertSessionHasErrors('password');
        $this->post('/signup/password', ['password' => 'short', 'password_confirmation' => 'short'] + self::AGREE)
            ->assertSessionHasErrors('password');
        $this->post('/signup/password', ['password' => 'mangga ulan bisikleta', 'password_confirmation' => 'mangga ulan bisikleta', 'adult' => 1, 'terms' => 1])
            ->assertSessionHasErrors('consent');
        $response = $this->post('/signup/password', ['password' => 'mangga ulan bisikleta', 'password_confirmation' => 'mangga ulan bisikleta'] + self::AGREE);
        $response->assertRedirect(route('recovery.show'));
        $code = session('recovery_code');
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $code);
        $this->get(route('recovery.show'))->assertSee($code)->assertSee(route('face.edit'));
        $this->get(route('face.edit'))->assertSee('Not now');
        $this->get(route('face.skip'))->assertRedirect(route('profile.edit'));

        $user = User::where('username', 'juan.delacruz')->first();
        $this->assertSame('worker', $user->role);
        $this->assertSame('09175550142', $user->phone);
        $this->assertTrue($user->phoneConfirmed());
        $this->assertNotNull($user->consented_at);
        $this->assertTrue(Hash::check(str_replace('-', '', $code), $user->recovery_code));
        $this->assertAuthenticatedAs($user);
    }

    public function test_sign_up_without_a_mobile_number(): void
    {
        $this->post('/signup', ['role' => 'worker', 'username' => 'lola.nena'])->assertRedirect('/signup/password');
        $this->post('/signup/password', ['password' => 'tubo kag kalabaw', 'password_confirmation' => 'tubo kag kalabaw'] + self::AGREE)
            ->assertRedirect(route('recovery.show'));

        $user = User::where('username', 'lola.nena')->firstOrFail();
        $this->assertNull($user->phone);
        $this->assertFalse($user->phoneConfirmed());
        $this->assertSame(0, SmsLog::count());
    }

    public function test_username_rules(): void
    {
        User::factory()->create(['username' => 'taken.name']);

        foreach (['ab', 'has space', 'juan!', '09175550142', 'taken.name', 'TAKEN.NAME'] as $bad) {
            $this->post('/signup', ['role' => 'worker', 'username' => $bad])->assertSessionHasErrors('username');
        }
    }

    public function test_password_cannot_contain_the_username(): void
    {
        $this->post('/signup', ['role' => 'worker', 'username' => 'rogelio']);
        $this->post('/signup/password', ['password' => 'rogelio2026', 'password_confirmation' => 'rogelio2026'] + self::AGREE)
            ->assertSessionHasErrors('password');
    }

    public function test_cannot_skip_the_code_step(): void
    {
        $this->post('/signup', ['role' => 'worker', 'username' => 'juan', 'phone' => '09175550142']);

        $this->get('/signup/password')->assertRedirect('/signup');
        $this->post('/signup/password', ['password' => 'mangga ulan bisikleta', 'password_confirmation' => 'mangga ulan bisikleta'] + self::AGREE)
            ->assertRedirect('/signup');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_bad_or_taken_number_is_refused(): void
    {
        User::factory()->create(['phone' => '09175550142']);

        $this->post('/signup', ['role' => 'worker', 'username' => 'juan', 'phone' => '12345'])->assertSessionHasErrors('phone');
        $this->post('/signup', ['role' => 'worker', 'username' => 'juan', 'phone' => '0917 555 0142'])->assertSessionHasErrors('phone');
    }

    public function test_code_locks_after_too_many_wrong_tries(): void
    {
        $this->post('/signup', ['role' => 'worker', 'username' => 'juan', 'phone' => '09175550142']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/signup/code', ['code' => '000000']);
        }
        $this->post('/signup/code', ['code' => $this->sentCode('09175550142')])->assertSessionHasErrors('code');
    }

    public function test_login_with_username_or_number(): void
    {
        $user = User::factory()->create(['username' => 'teodoro', 'phone' => '09175550142']);

        $this->post('/login', ['login' => 'teodoro', 'password' => 'wrong password'])->assertSessionHasErrors('password');
        $this->assertGuest();

        $this->post('/login', ['login' => ' Teodoro ', 'password' => UserFactory::PASSWORD])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        $this->post('/login', ['login' => '0917 555 0142', 'password' => UserFactory::PASSWORD])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_passwords_are_rate_limited(): void
    {
        User::factory()->create(['username' => 'teodoro']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'teodoro', 'password' => 'wrong password']);
        }
        $this->post('/login', ['login' => 'teodoro', 'password' => UserFactory::PASSWORD])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_staff_login_needs_an_sms_code(): void
    {
        $staff = User::factory()->staff()->create();

        $this->post('/login', ['login' => $staff->username, 'password' => UserFactory::PASSWORD])->assertRedirect('/login/code');
        $this->assertGuest();
        $this->post('/login/code', ['code' => $this->sentCode($staff->phone)])->assertRedirect('/home');
        $this->assertAuthenticatedAs($staff);
    }

    public function test_suspended_account_cannot_log_in(): void
    {
        $user = User::factory()->create(['status' => 'suspended']);

        $this->post('/login', ['login' => $user->username, 'password' => UserFactory::PASSWORD])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_forgot_password_with_the_recovery_code(): void
    {
        $user = User::factory()->noPhone()->create(['username' => 'lola.nena']);
        $user->forceFill(['recovery_code' => 'K7QXM2PA9RTD'])->save();

        $this->post('/recover', ['login' => 'lola.nena', 'code' => 'AAAA-BBBB-CCCC', 'password' => 'bag-o nga password', 'password_confirmation' => 'bag-o nga password'])
            ->assertSessionHasErrors('code');

        $this->post('/recover', ['login' => 'lola.nena', 'code' => 'k7qx m2pa 9rtd', 'password' => 'bag-o nga password', 'password_confirmation' => 'bag-o nga password'])
            ->assertRedirect(route('recovery.show'));
        $newCode = session('recovery_code');
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertTrue(Hash::check('bag-o nga password', $user->password));
        $this->assertFalse(Hash::check('K7QXM2PA9RTD', $user->recovery_code), 'a recovery code works only once');
        $this->assertTrue(Hash::check(str_replace('-', '', $newCode), $user->recovery_code));
    }

    public function test_change_password_and_make_a_new_recovery_code(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('password.update'), ['current_password' => 'nope', 'password' => 'bag-o nga password', 'password_confirmation' => 'bag-o nga password'])
            ->assertSessionHasErrors('current_password');
        $this->post(route('password.update'), ['current_password' => UserFactory::PASSWORD, 'password' => 'bag-o nga password', 'password_confirmation' => 'bag-o nga password'])
            ->assertRedirect(route('home'));
        $this->assertTrue(Hash::check('bag-o nga password', $user->fresh()->password));

        $this->post(route('recovery.new'), ['current_password' => 'bag-o nga password'])->assertRedirect(route('recovery.show'));
        $this->assertTrue(Hash::check(str_replace('-', '', session('recovery_code')), $user->fresh()->recovery_code));
    }
}
