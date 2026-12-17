<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use App\Models\Barangay;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class VerificationTest extends TestCase
{
    public function test_worker_fills_profile_uploads_papers_and_submits(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/me', [
            'first_name' => 'Rogelio', 'last_name' => 'Bacolod', 'birthday' => '1982-03-12',
            'barangay_id' => Barangay::first()->id, 'trades' => [Trade::first()->id],
            'years_experience' => 14, 'daily_rate' => 750,
        ])->assertRedirect('/me/papers');

        $this->post('/me/papers/submit')->assertSessionHasErrors('file');

        foreach (['bio_data', 'clearance', 'valid_id'] as $type) {
            $this->post('/me/papers', ['type' => $type, 'file' => UploadedFile::fake()->image("$type.jpg")])->assertSessionHasNoErrors();
        }

        $this->post('/me/papers/submit')->assertRedirect('/home');
        $this->assertSame('pending', $user->workerProfile->fresh()->status);
    }

    public function test_papers_are_stored_encrypted(): void
    {
        $user = $this->worker('draft');
        $doc = $this->paper($user, 'valid_id');

        $raw = Storage::disk('papers')->get($doc->path);
        $this->assertStringNotContainsString('JFIF', $raw);
        $this->assertStringNotContainsString("\xFF\xD8", $raw);
    }

    public function test_staff_clears_papers_and_approves(): void
    {
        $staff = User::factory()->staff('verifier')->create();
        $user = $this->worker('pending');
        $docs = collect(['bio_data', 'clearance', 'valid_id'])->map(fn ($t) => $this->paper($user, $t));

        $this->actingAs($staff)->get('/admin')->assertOk()->assertSee('Teodoro Espinosa');
        $this->get("/admin/review/{$user->id}")->assertOk();

        // Can't approve until every paper is cleared.
        $this->post("/admin/review/{$user->id}/approve")->assertSessionHasErrors('approve');

        foreach ($docs as $doc) {
            $this->post("/admin/documents/{$doc->id}", ['decision' => 'cleared'])->assertSessionHasNoErrors();
        }
        $this->post("/admin/review/{$user->id}/approve")->assertRedirect();

        $this->assertSame('verified', $user->workerProfile->fresh()->status);
        $this->assertDatabaseHas('sms_logs', ['phone' => $user->phone, 'kind' => 'verified']);
    }

    public function test_returned_paper_tells_the_worker_why(): void
    {
        $staff = User::factory()->staff('verifier')->create();
        $user = $this->worker('pending');
        $doc = $this->paper($user, 'clearance');

        $this->actingAs($staff)->post("/admin/documents/{$doc->id}", ['decision' => 'returned', 'reason' => 'The photo is blurry.']);

        $this->assertSame('needs_fix', $user->workerProfile->fresh()->status);
        $this->assertDatabaseHas('sms_logs', ['phone' => $user->phone, 'kind' => 'paper_returned']);
        $this->actingAs($user)->get('/me/papers')->assertSee('The photo is blurry.');

        // Re-uploading puts the worker back in the queue.
        $this->post('/me/papers', ['type' => 'clearance', 'file' => UploadedFile::fake()->image('c.jpg')]);
        $this->assertSame('pending', $user->workerProfile->fresh()->status);
    }

    public function test_every_staff_view_of_an_id_is_logged_and_the_log_is_append_only(): void
    {
        $staff = User::factory()->staff('verifier')->create();
        $user = $this->worker('pending');
        $doc = $this->paper($user, 'valid_id');

        $this->actingAs($user)->get("/papers/{$doc->id}")->assertOk(); // owner: not logged
        $this->assertSame(0, AccessLog::count());

        $this->actingAs($staff)->get("/papers/{$doc->id}")->assertOk()->assertHeader('Cache-Control');
        $this->assertSame(1, AccessLog::count());

        $this->expectException(LogicException::class);
        AccessLog::first()->delete();
    }

    public function test_employers_and_other_workers_cannot_open_ids(): void
    {
        $user = $this->worker();
        $doc = $this->paper($user, 'valid_id', 'cleared');

        $this->actingAs($this->employer())->get("/papers/{$doc->id}")->assertForbidden();
        $this->actingAs($this->worker())->get("/papers/{$doc->id}")->assertForbidden();
        $this->assertSame(0, AccessLog::count());
    }

    public function test_only_super_admin_sees_the_access_log(): void
    {
        $this->actingAs(User::factory()->staff('verifier')->create())->get('/admin/log')->assertForbidden();
        $this->actingAs(User::factory()->staff('super_admin')->create())->get('/admin/log')->assertOk();
    }

    public function test_non_staff_cannot_reach_admin(): void
    {
        $this->actingAs($this->worker())->get('/admin')->assertForbidden();
        $this->actingAs($this->employer())->get('/admin')->assertForbidden();
    }
}
