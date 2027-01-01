<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Barangay;
use App\Models\Conversation;
use App\Models\JobPost;
use App\Models\Trade;
use App\Models\User;
use App\Services\ScamCheck;
use Tests\TestCase;

class HiringTest extends TestCase
{
    public function test_directory_shows_only_verified_visible_workers(): void
    {
        $this->worker('verified', ['first_name' => 'Verified']);
        $this->worker('pending', ['first_name' => 'Pending']);
        $this->worker('verified', ['first_name' => 'Hidden', 'hidden' => true]);

        $this->actingAs($this->employer())->get('/hire/workers')
            ->assertOk()->assertSee('Verified E.')->assertDontSee('Pending E.')->assertDontSee('Hidden E.');
    }

    public function test_directory_never_shows_a_workers_phone_or_full_last_name(): void
    {
        $worker = $this->worker();
        $this->actingAs($this->employer())->get("/hire/workers/{$worker->id}")
            ->assertOk()->assertDontSee($worker->phone)->assertDontSee('Espinosa');
    }

    public function test_unapproved_employer_cannot_browse_message_or_post(): void
    {
        $worker = $this->worker();
        $photo = $this->paper($worker, 'work_photo', 'cleared');

        foreach (['draft', 'pending', 'needs_fix', 'rejected'] as $status) {
            $this->actingAs($this->employer($status))->get('/home')->assertOk()->assertDontSee('Find workers');
            $this->get('/hire/workers')->assertRedirect('/home')->assertSessionHas('error');
            $this->get("/hire/workers/{$worker->id}")->assertRedirect('/home');
            $this->post("/hire/workers/{$worker->id}/contact", ['body' => 'Hello'])->assertRedirect('/home');
            $this->get('/hire/jobs/new')->assertRedirect('/home');
            $this->post('/hire/jobs', $this->jobData())->assertRedirect('/home');
            $this->get("/papers/{$photo->id}")->assertForbidden();
        }
        $this->assertSame(0, JobPost::count());
        $this->assertSame(0, Conversation::count());
    }

    public function test_worker_can_look_at_jobs_but_applies_only_once_approved(): void
    {
        $this->actingAs($this->employer())->post('/hire/jobs', $this->jobData());
        $job = JobPost::first();

        $this->actingAs($this->worker('pending'))->get('/jobs')->assertSee('Roof framing')->assertSee('You can apply once your papers are approved.');
        $this->get("/jobs/{$job->id}")->assertOk()->assertDontSee('Mag-aplay');
        $this->post("/jobs/{$job->id}/apply")->assertRedirect('/home')->assertSessionHas('error');
        $this->assertSame(0, Application::count());
    }

    public function test_employer_posts_a_job_and_worker_applies(): void
    {
        $employer = $this->employer();
        $worker = $this->worker();

        $this->actingAs($employer)->post('/hire/jobs', $this->jobData())->assertRedirect();
        $job = JobPost::first();

        $this->actingAs($worker)->get('/home')->assertSee('Roof framing');
        $this->get('/jobs')->assertSee('Roof framing');
        $this->post("/jobs/{$job->id}/apply")->assertSessionHasNoErrors();
        $this->post("/jobs/{$job->id}/apply"); // twice is fine
        $this->assertSame(1, Application::count());
        $this->assertDatabaseHas('sms_logs', ['phone' => $employer->phone, 'kind' => 'application']);

        $this->actingAs($employer)->get("/hire/jobs/{$job->id}")->assertSee('Teodoro E.');
    }

    public function test_job_closes_when_every_slot_is_agreed_and_decline_sends_sms(): void
    {
        $employer = $this->employer();
        $this->actingAs($employer)->post('/hire/jobs', $this->jobData(['workers_needed' => 1]));
        $job = JobPost::first();
        $a = Application::create(['job_post_id' => $job->id, 'worker_id' => $this->worker()->id]);
        $b = Application::create(['job_post_id' => $job->id, 'worker_id' => $this->worker()->id]);

        $this->post("/hire/applications/{$b->id}", ['stage' => 'declined']);
        $this->assertDatabaseHas('sms_logs', ['phone' => $b->worker->phone, 'kind' => 'declined']);

        $this->post("/hire/applications/{$a->id}", ['stage' => 'agreed']);
        $this->assertSame('closed', $job->fresh()->status);
    }

    public function test_employer_cannot_touch_another_employers_job(): void
    {
        $this->actingAs($this->employer())->post('/hire/jobs', $this->jobData());
        $job = JobPost::first();

        $this->actingAs($this->employer())->get("/hire/jobs/{$job->id}")->assertNotFound();
        $this->post("/hire/jobs/{$job->id}/close")->assertNotFound();
    }

    public function test_a_suspended_employers_jobs_are_hidden_until_they_are_active_again(): void
    {
        $employer = $this->employer();
        $this->actingAs($employer)->post('/hire/jobs', $this->jobData());
        $job = JobPost::first();
        $applied = $this->worker();
        $this->actingAs($applied)->post("/jobs/{$job->id}/apply");

        foreach (['suspended', 'banned'] as $status) {
            $employer->forceFill(['status' => $status])->save();
            $this->actingAs($this->worker());
            $this->get('/jobs')->assertOk()->assertDontSee('Roof framing');
            $this->get('/home')->assertOk()->assertDontSee('Roof framing');
            $this->get("/jobs/{$job->id}")->assertNotFound();
            $this->post("/jobs/{$job->id}/apply")->assertNotFound();
            // Someone who already applied can still read it.
            $this->actingAs($applied)->get("/jobs/{$job->id}")->assertOk();
        }
        $this->assertSame(1, Application::count());

        $employer->forceFill(['status' => 'active'])->save();
        $this->actingAs($this->worker())->get('/jobs')->assertSee('Roof framing');
    }

    public function test_boosted_jobs_come_first(): void
    {
        $employer = $this->employer();
        $this->actingAs($employer)->post('/hire/jobs', $this->jobData(['title' => 'Plain job']));
        $this->post('/hire/jobs', $this->jobData(['title' => 'Boosted job']));
        JobPost::where('title', 'Boosted job')->first()->forceFill(['boosted_until' => now()->addDays(7), 'created_at' => now()->subDay()])->save();

        $this->assertSame('Boosted job', JobPost::board()->first()->title);
    }

    public function test_messages_scam_warning_and_number_sharing(): void
    {
        $employer = $this->employer();
        $worker = $this->worker();

        $this->actingAs($employer)->post("/hire/workers/{$worker->id}/contact", [
            'body' => 'Hired ka na. Magpadala lang ng ₱1,500 processing fee sa GCash.',
        ])->assertRedirect();
        $conversation = Conversation::first();

        $this->actingAs($worker)->get("/messages/{$conversation->id}")
            ->assertSee('This looks like a scam')->assertDontSee($worker->prettyPhone());

        $this->post("/messages/{$conversation->id}/share-number");
        $this->actingAs($employer)->get("/messages/{$conversation->id}")->assertSee($worker->prettyPhone());

        // Outsiders can't read it, and employers can't share the worker's number.
        $this->post("/messages/{$conversation->id}/share-number")->assertForbidden();
        $this->actingAs($this->worker())->get("/messages/{$conversation->id}")->assertNotFound();
    }

    public function test_scam_check_patterns(): void
    {
        $this->assertTrue(ScamCheck::looksLikeFee('bayad muna 500 bago mag start'));
        $this->assertTrue(ScamCheck::looksLikeFee('Send the deposit via GCash'));
        $this->assertFalse(ScamCheck::looksLikeFee('Can you start Monday? 6 days, ₱700 a day.'));
    }

    public function test_reports_reach_safety_staff_only(): void
    {
        $worker = $this->worker();
        $employer = $this->employer();

        $this->actingAs($worker)->post("/report/{$employer->id}", ['type' => 'unpaid', 'details' => 'Two days unpaid.'])->assertRedirect('/home');

        $this->actingAs(User::factory()->staff('verifier')->create())->get('/admin/reports')->assertForbidden();
        $this->actingAs(User::factory()->staff('safety')->create())->get('/admin/reports')->assertOk()->assertSee('Two days unpaid.');
    }

    private function jobData(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Roof framing, 2-storey house',
            'trade_id' => Trade::where('slug', 'carpenter')->first()->id,
            'workers_needed' => 2,
            'daily_rate' => 700,
            'barangay_id' => Barangay::first()->id,
            'details' => 'Six days, materials provided.',
        ];
    }
}
