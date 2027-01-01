<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Barangay;
use App\Models\JobPost;
use App\Models\Trade;
use App\Models\User;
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
