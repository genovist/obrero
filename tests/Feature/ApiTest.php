<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Barangay;
use App\Models\JobPost;
use App\Models\Trade;
use App\Models\User;
use App\Services\Passwords;
use Database\Factories\UserFactory;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ApiTest extends TestCase
{
    public function test_categories_and_barangays_are_public(): void
    {
        $res = $this->get('/api/v1/categories')->assertOk()->assertJsonCount(count(Trade::CATEGORIES), 'data')
            ->assertJsonPath('data.0.key', 'build')->assertJsonPath('data.0.open', true);
        $this->assertFalse(collect($res->json('data'))->firstWhere('key', 'office')['open']);

        $this->get('/api/v1/barangays')->assertOk()->assertJsonCount(Barangay::count(), 'data');
    }

    public function test_jobs_need_a_worker_token(): void
    {
        $job = $this->job();

        // No Accept header on purpose: the API must answer JSON, never a login page.
        $this->get('/api/v1/jobs')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->get("/api/v1/jobs/{$job->id}")->assertUnauthorized();
        $this->as($this->employer())->get('/api/v1/jobs')->assertForbidden();
        $this->as(User::factory()->staff('super_admin')->create())->get('/api/v1/jobs')->assertForbidden();
        $this->as($this->worker())->get('/api/v1/jobs')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_suspended_or_temporary_password_accounts_are_refused_as_json(): void
    {
        $suspended = $this->worker();
        $suspended->forceFill(['status' => 'suspended'])->save();
        $this->as($suspended)->get('/api/v1/jobs')->assertForbidden()->assertJsonPath('message', fn ($m) => str_contains($m, 'suspended'));

        $reset = $this->worker();
        $reset->forceFill(['password_must_change' => true])->save();
        $this->as($reset)->get('/api/v1/jobs')->assertForbidden()->assertJsonPath('message', fn ($m) => str_contains($m, 'new password'));
    }

    public function test_job_shows_only_safe_fields(): void
    {
        $job = $this->job();
        $other = $this->worker('verified', ['first_name' => 'Rogelio']);
        Application::create(['job_post_id' => $job->id, 'worker_id' => $other->id, 'stage' => 'shortlisted']);

        $res = $this->as($this->worker())->get("/api/v1/jobs/{$job->id}")->assertOk()
            ->assertJsonPath('data.employer', ['name' => 'Lorna V.'])
            ->assertJsonPath('data.my_application', null);

        $this->assertEqualsCanonicalizing(['id', 'title', 'details', 'status', 'daily_rate', 'workers_needed', 'priority',
            'trade', 'barangay', 'employer', 'my_application', 'posted_at'], array_keys($res->json('data')));
        foreach ([$job->employer->phone, $job->employer->username, 'Villanueva', 'Rogelio'] as $private) {
            $this->assertStringNotContainsString($private, $res->getContent());
        }

        $this->as($other)->get('/api/v1/jobs')->assertJsonPath('data.0.my_application.stage', 'shortlisted');
    }

    public function test_closed_jobs_open_only_for_workers_who_applied(): void
    {
        $job = $this->job();
        $applied = $this->worker();
        Application::create(['job_post_id' => $job->id, 'worker_id' => $applied->id]);
        $job->update(['status' => 'closed']);

        $this->as($applied)->get("/api/v1/jobs/{$job->id}")->assertOk()->assertJsonPath('data.status', 'closed');
        $this->get('/api/v1/jobs')->assertJsonCount(0, 'data');
        $this->as($this->worker())->get("/api/v1/jobs/{$job->id}")->assertNotFound();
        $this->get('/api/v1/jobs/999999')->assertNotFound()->assertJsonPath('message', 'Job not found.');
    }

    public function test_filters(): void
    {
        $this->job('carpenter', 'Roof');
        $this->job('driver', 'Truck');
        $this->as($this->worker());

        $this->get('/api/v1/jobs?trade=labor')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Truck');
        $this->get('/api/v1/jobs?trade='.$this->trade('carpenter')->id)->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Roof');
        $this->get('/api/v1/jobs?barangay='.Barangay::orderByDesc('id')->first()->id)->assertJsonCount(0, 'data');
        $this->get('/api/v1/jobs?trade[]=x&barangay=abc')->assertUnprocessable()->assertJsonValidationErrors(['trade', 'barangay']);
    }

    public function test_only_approved_workers_apply_and_the_employer_decides(): void
    {
        $job = $this->job();
        $this->as($this->worker('pending'))->post("/api/v1/jobs/{$job->id}/apply")->assertForbidden()->assertJsonPath('code', 'not_verified');

        $worker = $this->worker();
        $this->as($worker)->post("/api/v1/jobs/{$job->id}/apply")->assertOk()->assertJsonPath('data.my_application.stage', 'new');
        $this->post("/api/v1/jobs/{$job->id}/apply")->assertOk();
        $this->assertSame(1, Application::count());
        $application = Application::first();

        // Another employer can't see or change it.
        $this->as($this->employer())->get("/api/v1/hire/jobs/{$job->id}")->assertNotFound();
        $this->post("/api/v1/hire/jobs/{$job->id}/close")->assertNotFound();
        $this->post("/api/v1/hire/applications/{$application->id}", ['stage' => 'agreed'])->assertNotFound();

        $res = $this->as($job->employer)->get("/api/v1/hire/jobs/{$job->id}")->assertOk()
            ->assertJsonPath('data.applications.0.worker.name', 'Teodoro E.');
        $this->assertStringNotContainsString($worker->phone, $res->getContent());
        $this->assertStringNotContainsString('Espinosa', $res->getContent());

        $this->post("/api/v1/hire/applications/{$application->id}", ['stage' => 'hired'])->assertUnprocessable();
        $this->post("/api/v1/hire/applications/{$application->id}", ['stage' => 'agreed'])->assertOk()
            ->assertJsonPath('data.status', 'closed')->assertJsonPath('data.applications.0.stage', 'agreed');
        $this->as($this->worker())->post("/api/v1/jobs/{$job->id}/apply")->assertNotFound();
    }

    public function test_only_approved_employers_post_jobs_and_find_workers(): void
    {
        $worker = $this->worker();
        $hidden = $this->worker('verified', ['hidden' => true]);
        $data = ['title' => 'Roof', 'trade_id' => $this->trade('carpenter')->id, 'workers_needed' => 2, 'daily_rate' => 700,
            'barangay_id' => Barangay::first()->id, 'details' => 'Six days.'];

        $this->as($this->employer('pending'));
        $this->post('/api/v1/hire/jobs', $data)->assertForbidden()->assertJsonPath('code', 'not_verified');
        $this->get('/api/v1/hire/workers')->assertForbidden();
        $this->get("/api/v1/hire/workers/{$worker->id}")->assertForbidden();
        $this->get('/api/v1/hire/jobs')->assertOk()->assertJsonCount(0, 'data');
        $this->as($worker)->get('/api/v1/hire/workers')->assertForbidden();

        $this->as($this->employer());
        $this->post('/api/v1/hire/jobs', $data)->assertCreated()->assertJsonPath('data.applications_count', 0);
        $this->post('/api/v1/hire/jobs', ['trade_id' => $this->trade('bookkeeper')->id] + $data)->assertJsonValidationErrors('trade_id');
        $this->get('/api/v1/hire/jobs')->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.applications');

        $this->get('/api/v1/hire/workers?q=carpenter&max_rate=650&available=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $worker->id);
        $this->get('/api/v1/hire/workers?max_rate=100')->assertJsonCount(0, 'data');
        $this->get("/api/v1/hire/workers/{$hidden->id}")->assertNotFound();
        $res = $this->get("/api/v1/hire/workers/{$worker->id}")->assertOk();
        $this->assertEqualsCanonicalizing(['id', 'name', 'verified', 'available', 'years_experience', 'daily_rate', 'about', 'trades',
            'barangay', 'verified_by', 'verified_at', 'clearance', 'licensed'], array_keys($res->json('data')));
        $this->assertSame('Teodoro E.', $res->json('data.name'));
    }

    public function test_public_feed_has_no_personal_data_and_only_approved_employers(): void
    {
        $job = $this->job('carpenter', 'Call Lorna 09171234567');
        $job->update(['details' => 'House at 12 Rizal Street']);
        foreach ([['status' => 'suspended'], []] as $account) {
            $other = $this->job('driver');
            $other->employer->forceFill($account)->save();
            $account ?: $other->employer->employerProfile->forceFill(['status' => 'pending'])->save();
            $this->get("/api/v1/public/jobs/{$other->id}")->assertNotFound();
        }

        $res = $this->get('/api/v1/public/jobs', ['Origin' => 'https://example.com'])->assertOk()->assertJsonCount(1, 'data')
            ->assertHeader('Access-Control-Allow-Origin', '*')->assertJsonPath('data.0.work.name', 'Carpenter');
        $this->assertEqualsCanonicalizing(['id', 'work', 'daily_rate', 'workers_needed', 'barangay', 'posted_at', 'url'], array_keys($res->json('data.0')));
        foreach (['Lorna', 'Villanueva', '0917', 'Rizal', $job->employer->username] as $private) {
            $this->assertStringNotContainsString($private, $res->getContent());
        }

        $this->get('/api/v1/public/jobs?trade=labor')->assertJsonCount(0, 'data');
        $this->get('/api/v1/public/jobs?per_page=500')->assertUnprocessable();
        $job->update(['status' => 'closed']);
        $this->get("/api/v1/public/jobs/{$job->id}")->assertNotFound();
    }

    public function test_log_in_see_account_and_log_out(): void
    {
        $worker = $this->worker();
        $res = $this->logIn($worker)->assertCreated()->assertJsonPath('data.user', [
            'id' => $worker->id, 'username' => $worker->username, 'role' => 'worker', 'name' => 'Teodoro Espinosa', 'verification' => 'verified', 'must_accept_terms' => false,
        ]);
        $this->assertNotNull($res->json('data.expires_at'));
        $other = $worker->createToken('other phone');

        $this->withToken($res->json('data.token'))->get('/api/v1/me')->assertOk()->assertJsonPath('data.id', $worker->id);
        $this->get('/api/v1/jobs')->assertOk();
        $this->post('/api/v1/logout')->assertNoContent();

        $this->app['auth']->forgetGuards();
        $this->get('/api/v1/me')->assertUnauthorized();
        $this->assertSame([$other->accessToken->id], $worker->tokens()->pluck('id')->all());
    }

    public function test_who_may_not_log_in(): void
    {
        $this->post('/api/v1/login')->assertUnprocessable()->assertJsonValidationErrors(['login', 'password', 'device']);
        $this->logIn($this->worker(), 'wrong password')->assertUnprocessable()->assertJsonValidationErrors('password');

        $suspended = $this->worker();
        $suspended->forceFill(['status' => 'suspended'])->save();
        $reset = $this->worker();
        $reset->forceFill(['password_must_change' => true])->save();
        foreach ([$suspended, $reset, User::factory()->staff('super_admin')->create()] as $user) {
            $this->logIn($user)->assertForbidden()->assertJsonStructure(['message']);
        }
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->as($suspended)->get('/api/v1/me')->assertForbidden();
    }

    public function test_wrong_passwords_are_limited(): void
    {
        $worker = $this->worker();
        foreach (range(1, 5) as $i) {
            $this->logIn($worker, 'wrong password')->assertUnprocessable();
        }
        $this->logIn($worker)->assertTooManyRequests();
    }

    public function test_a_new_password_logs_the_app_out(): void
    {
        $changed = $this->worker();
        $changed->createToken('phone');
        $this->actingAs($changed)->post('/password', ['current_password' => UserFactory::PASSWORD,
            'password' => 'bag-o nga tinago 7731', 'password_confirmation' => 'bag-o nga tinago 7731'])->assertSessionHasNoErrors();
        $this->assertSame(0, $changed->tokens()->count());

        $reset = $this->worker();
        $reset->createToken('phone');
        $this->actingAs(User::factory()->staff('super_admin')->create())
            ->post("/admin/accounts/{$reset->id}/password", ['checked' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(0, $reset->tokens()->count());

        $recovered = $this->worker();
        $recovered->createToken('phone');
        $recovered->forceFill(['recovery_code' => Passwords::normalizeCode($code = Passwords::makeRecoveryCode())])->save();
        $this->post('/logout');
        $this->post('/recover', ['login' => $recovered->username, 'code' => $code,
            'password' => 'bag-o nga tinago 7731', 'password_confirmation' => 'bag-o nga tinago 7731'])->assertSessionHasNoErrors();
        $this->assertSame(0, $recovered->tokens()->count());
    }

    private function logIn(User $user, string $password = UserFactory::PASSWORD): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->post('/api/v1/login', ['login' => $user->username, 'password' => $password, 'device' => 'Test phone']);
    }

    /** Use a real token, so the whole login check runs. */
    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }

    private function trade(string $slug): Trade
    {
        return Trade::where('slug', $slug)->firstOrFail();
    }

    private function job(string $slug = 'carpenter', string $title = 'Roof framing'): JobPost
    {
        return $this->employer()->jobPosts()->create([
            'title' => $title, 'trade_id' => $this->trade($slug)->id, 'workers_needed' => 1, 'daily_rate' => 600,
            'barangay_id' => Barangay::first()->id, 'details' => 'Details.', 'status' => 'open',
        ]);
    }
}
