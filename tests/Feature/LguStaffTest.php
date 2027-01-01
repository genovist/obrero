<?php

namespace Tests\Feature;

use App\Mail\StaffInvitationMail;
use App\Models\AccessLog;
use App\Models\Agreement;
use App\Models\Barangay;
use App\Models\City;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Cities, emailed invitations, what LGU staff can see and approve, and accepting the terms. */
class LguStaffTest extends TestCase
{
    private const ACCEPT = ['password' => 'tubo mangga kalabaw', 'password_confirmation' => 'tubo mangga kalabaw', 'terms' => 1, 'consent' => 1, 'confidential' => 1];

    private City $city;

    private Barangay $mine;

    private Barangay $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->city = City::where('name', 'Victorias City')->firstOrFail();
        [$this->mine, $this->other] = $this->city->barangays->take(2)->all();
    }

    private function lgu(string $role, ?Barangay $barangay = null): User
    {
        return User::factory()->lgu($role, $barangay ?? $this->mine)->create();
    }

    /** Invites someone and returns the link from the email. */
    private function invite(User $by, array $data = [], ?City $city = null): string
    {
        Mail::fake();
        $this->actingAs($by)->post(route('admin.team.invite', $city ?? $this->city), $data + [
            'name' => 'Maria Santos', 'position' => 'Barangay Secretary', 'email' => 'Maria.Santos@victoriascity.gov.ph',
            'staff_role' => 'barangay', 'barangay_id' => $this->mine->id,
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');

        return $this->sentLink();
    }

    private function sentLink(): string
    {
        $url = null;
        Mail::assertSent(StaffInvitationMail::class, function ($mail) use (&$url) {
            $url = $mail->url;

            return true;
        });

        return $url;
    }

    private function silay(): City
    {
        $this->actingAs(User::factory()->staff()->create())->post('/admin/cities', [
            'name' => 'Silay City', 'province' => 'Negros Occidental', 'barangays' => "Barangay I\n\n Guinhalaran \nBarangay I",
        ])->assertRedirect();

        return City::where('name', 'Silay City')->firstOrFail();
    }

    public function test_from_city_to_barangay_staff_by_email(): void
    {
        $silay = $this->silay();
        $this->assertSame(['Barangay I, Silay City', 'Guinhalaran, Silay City'], $silay->barangays->map->label()->all());

        $url = $this->invite(User::factory()->staff()->create(), ['name' => 'Ana Reyes', 'position' => 'PESO Manager', 'email' => 'ana@silaycity.gov.ph', 'staff_role' => 'city_admin', 'barangay_id' => null], $silay);
        $this->post('/logout');
        $this->get($url)->assertOk()->assertSee('Ana Reyes')->assertSee('Silay City');
        $this->post($url, ['username' => 'ana.reyes'] + self::ACCEPT)->assertRedirect(route('face.edit'));
        $this->get(route('face.edit'))->assertOk();
        $this->get(route('face.skip'))->assertRedirect(route('admin.queue'));

        $ana = User::where('username', 'ana.reyes')->firstOrFail();
        $this->assertAuthenticatedAs($ana);
        $this->assertSame(['staff', 'city_admin', $silay->id, 'ana@silaycity.gov.ph'], [$ana->role, $ana->staff_role, $ana->city_id, $ana->email]);
        $this->assertNotNull($ana->email_verified_at);
        $this->assertSame(2, Agreement::where('user_id', $ana->id)->count());

        $this->get(route('admin.queue'))->assertOk();
        $this->get(route('admin.team.mine'))->assertRedirect(route('admin.team', $silay));
        $this->get(route('admin.team', $silay))->assertOk()->assertSee('Invite someone');

        $url = $this->invite($ana, ['barangay_id' => $silay->barangays[1]->id], $silay);
        $this->post('/logout');
        $this->post($url, ['username' => 'maria'] + self::ACCEPT)->assertRedirect();
        $this->assertSame('Maria Santos, Barangay Secretary, Guinhalaran, Silay City', User::where('username', 'maria')->first()->approverName());

        $this->post('/logout');
        $this->post('/login', ['login' => 'maria.santos@victoriascity.gov.ph', 'password' => self::ACCEPT['password']])->assertRedirect(route('home'));
    }

    public function test_invitation_email_shows_who_invited_and_the_link(): void
    {
        $url = $this->invite($this->lgu('city_admin'));
        $mail = new StaffInvitationMail(StaffInvitation::first(), $url);
        $mail->assertSeeInHtml($url)->assertSeeInHtml('Barangay Secretary')->assertSeeInText($url);
        $this->assertDatabaseMissing('staff_invitations', ['token_hash' => basename($url)]);
    }

    public function test_link_needs_every_box_a_strong_password_and_works_once(): void
    {
        $url = $this->invite($this->lgu('city_admin'));
        $this->post('/logout');

        foreach (['terms', 'consent', 'confidential'] as $box) {
            $this->post($url, array_diff_key(['username' => 'maria'] + self::ACCEPT, [$box => 1]))->assertSessionHasErrors($box);
        }
        $this->post($url, ['username' => 'maria', 'password' => 'mangga ulan', 'password_confirmation' => 'mangga ulan'] + self::ACCEPT)->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['username' => 'maria']);

        $this->post($url, ['username' => 'maria'] + self::ACCEPT)->assertRedirect(route('face.edit'));
        $this->get($url)->assertStatus(410);
        $this->post($url, ['username' => 'maria2'] + self::ACCEPT)->assertStatus(410);
        $this->assertDatabaseMissing('users', ['username' => 'maria2']);
    }

    public function test_expired_cancelled_and_replaced_links_stop_working(): void
    {
        $admin = $this->lgu('city_admin');

        $url = $this->invite($admin);
        $this->travel(8)->days();
        $this->get($url)->assertStatus(410);

        $this->post(route('admin.invitations.resend', StaffInvitation::first()))->assertSessionMissing('error');
        $second = StaffInvitation::latest('id')->first();
        $this->assertNotNull(StaffInvitation::first()->revoked_at);
        $this->assertSame($this->mine->id, $second->barangay_id);

        $this->post(route('admin.invitations.cancel', $second))->assertSessionHas('status');
        $this->assertSame(0, StaffInvitation::open()->count());

        $first = $this->invite($admin);
        $newer = $this->invite($admin);
        $this->get($first)->assertStatus(410);
        $this->get($newer)->assertOk();
    }

    public function test_only_government_emails_and_barangays_of_the_city(): void
    {
        Mail::fake();
        $this->actingAs($this->lgu('city_admin'));
        $base = ['name' => 'M', 'position' => 'P', 'staff_role' => 'barangay', 'barangay_id' => $this->mine->id];

        foreach (['m@gmail.com', 'm@fakegov.ph', 'm@gov.ph.example.com'] as $email) {
            $this->post(route('admin.team.invite', $this->city), $base + ['email' => $email])->assertSessionHasErrors('email');
        }
        $this->post(route('admin.team.invite', $this->city), ['barangay_id' => null, 'email' => 'm@x.gov.ph'] + $base)->assertSessionHasErrors('barangay_id');
        $elsewhere = City::create(['name' => 'Talisay City'])->barangays()->create(['name' => 'Zone 1', 'municipality' => 'Talisay City']);
        $this->post(route('admin.team.invite', $this->city), ['barangay_id' => $elsewhere->id, 'email' => 'm@x.gov.ph'] + $base)->assertSessionHasErrors('barangay_id');
        Mail::assertNothingSent();
    }

    public function test_who_may_invite_whom(): void
    {
        Mail::fake();
        $elsewhere = City::create(['name' => 'Talisay City']);
        $data = ['name' => 'M', 'position' => 'P', 'email' => 'm@x.gov.ph', 'staff_role' => 'lgu'];

        $this->actingAs($this->lgu('city_admin'))->post(route('admin.team.invite', $elsewhere), $data)->assertForbidden();
        $this->post(route('admin.team.invite', $this->city), ['staff_role' => 'city_admin'] + $data)->assertSessionHasErrors('staff_role');
        $this->post(route('admin.team.invite', $this->city), ['staff_role' => 'super_admin'] + $data)->assertSessionHasErrors('staff_role');
        $this->get('/admin/cities')->assertForbidden();
        $this->post('/admin/cities', [])->assertForbidden();

        foreach ([$this->lgu('lgu'), $this->lgu('barangay'), User::factory()->staff('verifier')->create()] as $staff) {
            $this->actingAs($staff)->get(route('admin.team', $this->city))->assertForbidden();
            $this->post(route('admin.team.invite', $this->city), $data)->assertForbidden();
        }
        $this->actingAs($this->worker())->post(route('admin.team.invite', $this->city), $data)->assertForbidden();
        Mail::assertNothingSent();
    }

    public function test_a_live_site_without_email_does_not_pretend_to_send(): void
    {
        $admin = $this->lgu('city_admin');
        config(['mail.default' => 'log']);
        $this->app['env'] = 'production';

        $this->actingAs($admin)->withoutMiddleware(PreventRequestForgery::class)->post(route('admin.team.invite', $this->city), [
            'name' => 'M', 'position' => 'P', 'email' => 'm@x.gov.ph', 'staff_role' => 'lgu',
        ])->assertSessionHas('error');
        $this->assertSame(0, StaffInvitation::count());
    }

    public function test_barangay_staff_only_reach_their_own_barangay(): void
    {
        $near = $this->worker('pending', ['first_name' => 'Nena']);
        $far = $this->worker('pending', ['first_name' => 'Farah', 'barangay_id' => $this->other->id]);
        $nearDoc = $this->paper($near, 'clearance');
        $farDoc = $this->paper($far, 'clearance');

        $this->actingAs($this->lgu('barangay'))->get('/admin')->assertOk()->assertSee('Nena')->assertDontSee('Farah')->assertSee('Workers (1)');
        $this->get("/admin/review/{$near->id}")->assertOk();
        $this->get("/papers/{$nearDoc->id}")->assertOk();
        $this->assertSame(1, AccessLog::count(), 'LGU views are logged too');

        $this->get("/admin/review/{$far->id}")->assertForbidden();
        $this->get("/papers/{$farDoc->id}")->assertForbidden();
        $this->post("/admin/documents/{$farDoc->id}", ['decision' => 'cleared'])->assertForbidden();
        $this->post("/admin/review/{$far->id}/approve")->assertForbidden();
        $this->post("/admin/review/{$far->id}/reject", ['reason' => 'x'])->assertForbidden();
        foreach (['/admin/accounts', '/admin/reports', '/admin/log'] as $page) {
            $this->get($page)->assertForbidden();
        }

        $this->actingAs($this->lgu('lgu'))->get('/admin')->assertSee('Nena')->assertSee('Farah');
        $talisay = City::create(['name' => 'Talisay City']);
        $outsider = $this->lgu('lgu');
        $outsider->forceFill(['city_id' => $talisay->id])->save();
        $this->actingAs($outsider)->get('/admin')->assertDontSee('Nena');
        $this->get("/papers/{$nearDoc->id}")->assertForbidden();
    }

    public function test_lgu_staff_wait_until_the_person_accepts_the_new_privacy_notice(): void
    {
        $worker = $this->worker('pending');
        $worker->forceFill(['agreed_version' => null])->save();
        $doc = $this->paper($worker, 'clearance');

        $this->actingAs($this->lgu('barangay'))->get("/papers/{$doc->id}")->assertForbidden();
        $this->actingAs(User::factory()->staff('verifier')->create())->get("/papers/{$doc->id}")->assertOk();

        $this->actingAs($worker)->get('/jobs')->assertRedirect('/agreements');
        $this->get('/agreements')->assertOk()->assertSee('Data Privacy Act');
        $this->post('/agreements', ['terms' => 1])->assertSessionHasErrors('consent');
        $this->post('/agreements', ['terms' => 1, 'consent' => 1])->assertRedirect('/jobs');
        $this->get('/jobs')->assertOk();
        $this->assertSame(['privacy', 'terms'], Agreement::where('user_id', $worker->id)->orderBy('document')->pluck('document')->all());

        $this->actingAs($this->lgu('barangay'))->get("/papers/{$doc->id}")->assertOk();

        config(['legal.version' => '2028-01-01']);
        $this->actingAs($worker->fresh())->get('/home')->assertRedirect('/agreements');
    }

    public function test_barangay_approves_an_employer_who_can_then_browse(): void
    {
        $employer = $this->employer('pending');
        $docs = [$this->paper($employer, 'valid_id'), $this->paper($employer, 'clearance')];

        $this->actingAs($this->lgu('barangay'));
        foreach ($docs as $doc) {
            $this->post("/admin/documents/{$doc->id}", ['decision' => 'cleared']);
        }
        $this->post("/admin/review/{$employer->id}/approve")->assertSessionHasNoErrors();

        $this->actingAs($employer->fresh())->get('/home')->assertSee('Maria Santos, Barangay Secretary, Barangay I (Poblacion)');
        $this->get('/hire/workers')->assertOk();
    }

    public function test_clearance_shows_who_approved_it(): void
    {
        $worker = $this->worker();
        $doc = $this->paper($worker, 'clearance');
        $this->actingAs($this->lgu('barangay'))->post("/admin/documents/{$doc->id}", ['decision' => 'cleared']);

        $line = 'Approved by Maria Santos, Barangay Secretary, Barangay I (Poblacion) on';
        $this->actingAs($worker)->get('/home')->assertSee($line);
        $this->get('/me/papers')->assertSee($line);
        $this->actingAs($this->employer())->get("/hire/workers/{$worker->id}")->assertSee($line);
        $this->get("/papers/{$doc->id}")->assertForbidden();
    }

    public function test_switching_off_staff_and_sending_a_new_password_link(): void
    {
        $admin = $this->lgu('city_admin');
        $staff = $this->lgu('barangay');
        $doc = $this->paper($this->worker('pending'), 'valid_id');
        $old = $staff->password;

        Mail::fake();
        $this->actingAs($admin)->post(route('admin.team.password', $staff))->assertSessionHas('status');
        $url = $this->sentLink();
        $this->post('/logout');
        $this->get($url)->assertOk()->assertSee($staff->username);
        $this->post($url, self::ACCEPT)->assertRedirect();
        $this->assertSame(2, User::where('role', 'staff')->count(), 'no second account is made');
        $this->assertTrue(Hash::check(self::ACCEPT['password'], $staff->fresh()->password));
        $this->assertNotSame($old, $staff->fresh()->password);

        $this->actingAs($admin)->post(route('admin.team.status', $staff), ['status' => 'suspended'])->assertSessionHas('status');
        $this->actingAs($staff->fresh())->get("/papers/{$doc->id}")->assertForbidden();
        $this->post('/logout');
        $this->post('/login', ['login' => $staff->username, 'password' => self::ACCEPT['password']])->assertSessionHasErrors('login');

        // Not themselves, not another city admin, not Obreros staff.
        foreach ([$admin, $this->lgu('city_admin'), User::factory()->staff()->create()] as $target) {
            $this->actingAs($admin)->post(route('admin.team.status', $target), ['status' => 'suspended'])->assertForbidden();
            $this->post(route('admin.team.password', $target))->assertForbidden();
        }
    }
}
