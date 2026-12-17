<?php

namespace Tests;

use App\Models\Barangay;
use App\Models\Document;
use App\Models\EmployerProfile;
use App\Models\Trade;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\PaperStore;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('papers');
    }

    protected function worker(string $status = 'verified', array $profile = []): User
    {
        $user = User::factory()->create();
        $p = $user->workerProfile()->create($profile + [
            'first_name' => 'Teodoro', 'last_name' => 'Espinosa', 'birthday' => '1985-03-14',
            'barangay_id' => Barangay::first()->id, 'years_experience' => 18, 'daily_rate' => 650,
        ]);
        $p->forceFill(['status' => $status, 'submitted_at' => now(), 'verified_at' => $status === 'verified' ? now() : null])->save();
        $p->trades()->attach(Trade::where('slug', 'carpenter')->first());

        return $user->fresh();
    }

    protected function employer(string $status = 'verified'): User
    {
        $user = User::factory()->employer()->create();
        $user->employerProfile()->create([
            'kind' => 'household', 'first_name' => 'Lorna', 'last_name' => 'Villanueva', 'barangay_id' => Barangay::first()->id,
        ])->forceFill(['status' => $status])->save();

        return $user->fresh();
    }

    protected function paper(User $user, string $type, string $status = 'pending'): Document
    {
        $doc = app(PaperStore::class)->store($user, $type, UploadedFile::fake()->image("{$type}.jpg"));
        $doc->forceFill(['status' => $status])->save();

        return $doc;
    }
}
