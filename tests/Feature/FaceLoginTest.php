<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Testing\TestResponse;
use Tests\FakePhone;
use Tests\TestCase;

/** Face login: the phone checks the face, Obreros checks the phone's signature. */
class FaceLoginTest extends TestCase
{
    private function phone(): FakePhone
    {
        return new FakePhone(config('app.url'), parse_url(config('app.url'), PHP_URL_HOST));
    }

    /** Log in with the password, set up the phone, log out. */
    private function setUpPhone(User $user, ?FakePhone $phone = null): FakePhone
    {
        $phone ??= $this->phone();
        $this->actingAs($user);
        $options = $this->postJson(route('face.options'), ['current_password' => UserFactory::PASSWORD])->assertOk()->json('options');
        $this->postJson(route('face.store'), ['name' => 'Android phone', 'credential' => $phone->create($options)])->assertOk();
        $this->post('/logout');

        return $phone;
    }

    private function faceLogin(FakePhone $phone): TestResponse
    {
        $options = $this->postJson(route('face.login.options'))->assertOk()->json('options');

        return $this->postJson(route('face.login'), ['credential' => $phone->get($options)]);
    }

    public function test_set_up_a_phone_then_log_in_with_it(): void
    {
        $user = $this->worker();
        $phone = $this->setUpPhone($user);
        $this->assertGuest();

        $this->faceLogin($phone)->assertOk()->assertJson(['redirect' => route('home')]);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->get(route('face.edit'))->assertSee('Android phone')->assertSee('last used');
    }

    public function test_setting_up_needs_the_password_unless_just_logged_in(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->postJson(route('face.options'))->assertStatus(422);
        $this->postJson(route('face.options'), ['current_password' => 'nope'])->assertStatus(422);
        $this->post('/logout');

        $this->post('/login', ['login' => $user->username, 'password' => UserFactory::PASSWORD]);
        $this->postJson(route('face.options'))->assertOk();
        $this->travel(11)->minutes();
        $this->postJson(route('face.options'))->assertStatus(422);
    }

    public function test_password_guesses_on_the_set_up_page_are_limited(): void
    {
        $this->actingAs(User::factory()->create());
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('face.options'), ['current_password' => 'nope']);
        }
        $this->postJson(route('face.options'), ['current_password' => UserFactory::PASSWORD])->assertStatus(422);
    }

    public function test_a_phone_that_was_not_unlocked_is_refused(): void
    {
        $phone = $this->setUpPhone($this->worker());
        $phone->unlocked = false;

        $this->faceLogin($phone)->assertStatus(422);
        $this->assertGuest();
    }

    public function test_fake_websites_unknown_phones_and_replays_are_refused(): void
    {
        $phone = $this->setUpPhone($this->worker());

        $this->faceLogin($this->phone())->assertStatus(422);

        $real = $phone->origin;
        $phone->origin = 'https://obreros-login.example';
        $this->faceLogin($phone)->assertStatus(422);
        $phone->origin = $real;

        $options = $this->postJson(route('face.login.options'))->json('options');
        $answer = $phone->get($options);
        $this->postJson(route('face.login'), ['credential' => $answer])->assertOk();
        $this->post('/logout');
        $this->postJson(route('face.login.options'));
        $this->postJson(route('face.login'), ['credential' => $answer])->assertStatus(422);
        $this->assertGuest();
    }

    public function test_suspended_accounts_cannot_use_face_login(): void
    {
        $user = $this->worker();
        $phone = $this->setUpPhone($user);
        $user->forceFill(['status' => 'suspended'])->save();

        $this->faceLogin($phone)->assertStatus(422)->assertSee('suspended');
        $this->assertGuest();
    }

    public function test_staff_face_login_replaces_the_sms_code(): void
    {
        $staff = User::factory()->staff()->create();
        $this->faceLogin($this->setUpPhone($staff))->assertOk();
        $this->assertAuthenticatedAs($staff);
    }

    public function test_removing_a_phone_stops_it_and_only_the_owner_can(): void
    {
        $user = $this->worker();
        $phone = $this->setUpPhone($user);
        $id = $user->passkeys()->value('id');

        $this->actingAs($this->employer())->delete(route('face.destroy', $id))->assertNotFound();
        $this->actingAs($user)->delete(route('face.destroy', $id))->assertRedirect(route('face.edit'));
        $this->post('/logout');
        $this->faceLogin($phone)->assertStatus(422);
        $this->assertGuest();
    }

    public function test_recovery_and_staff_reset_remove_every_phone(): void
    {
        $user = $this->worker();
        $this->setUpPhone($user);
        $user->forceFill(['recovery_code' => 'K7QXM2PA9RTD'])->save();
        $this->post('/recover', ['login' => $user->username, 'code' => 'K7QX-M2PA-9RTD', 'password' => 'bag-o nga password', 'password_confirmation' => 'bag-o nga password']);
        $this->assertSame(0, $user->passkeys()->count());
        $this->get(route('recovery.show'))->assertSee(route('face.edit'));
        $this->post('/logout');

        $other = $this->worker();
        $this->setUpPhone($other);
        $this->actingAs(User::factory()->staff()->create())->post(route('admin.accounts.password', $other), ['checked' => 1]);
        $this->assertSame(0, $other->passkeys()->count());
    }

    public function test_deleting_an_account_deletes_its_phones(): void
    {
        $user = User::factory()->create();
        $this->setUpPhone($user);
        $user->delete();
        $this->assertDatabaseCount('passkeys', 0);
    }
}
