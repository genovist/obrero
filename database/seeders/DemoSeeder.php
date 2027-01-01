<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\JobPost;
use App\Models\Trade;
use App\Models\User;
use App\Services\Agreements;
use Database\Factories\UserFactory;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Sample people and jobs for demos and local testing. Never run in production.
 *   php artisan db:seed --class=DemoSeeder
 * Every demo account uses the password "kape mangga 482913". Staff: username demo.staff (super admin).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder must not run in production.');
        }

        $this->call(DatabaseSeeder::class);
        $b = fn (string $alias) => Barangay::where('alias', $alias)->orWhere('name', $alias)->first()->id;
        $t = fn (string $slug) => Trade::where('slug', $slug)->first()->id;

        User::updateOrCreate(['username' => 'demo.staff'], ['phone' => '09990000001', 'password' => UserFactory::PASSWORD, 'role' => 'staff', 'staff_role' => 'super_admin', 'consented_at' => now(), 'agreed_version' => Agreements::version()]);

        // LGU staff: demo.city (city admin) and demo.barangay (Barangay XI only).
        $gawahon = Barangay::findOrFail($b('Gawahon'));
        foreach ([['demo.city', 'city_admin', 'Ana Reyes', 'PESO Manager', null], ['demo.barangay', 'barangay', 'Maria Santos', 'Barangay Secretary', $gawahon->id]] as [$username, $role, $name, $position, $barangay]) {
            User::updateOrCreate(['username' => $username], ['password' => UserFactory::PASSWORD, 'role' => 'staff', 'staff_role' => $role, 'consented_at' => now(), 'agreed_version' => Agreements::version()])
                ->forceFill(['name' => $name, 'position' => $position, 'email' => $username.'@victoriascity.gov.ph', 'email_verified_at' => now(), 'city_id' => $gawahon->city_id, 'barangay_id' => $barangay])->save();
        }

        $workers = [
            ['09990000011', 'Teodoro', 'Espinosa', 'Gawahon', ['carpenter', 'farm-labor'], 18, 650, 'verified', 'Roof framing, cabinets, 2-storey houses. May sariling gamit.'],
            ['09990000012', 'Rogelio', 'Bacolod', 'Barangay VI', ['welder'], 14, 750, 'verified', 'Arc and MIG welding, gates and grills.'],
            ['09990000013', 'Marilou', 'Dequiña', 'Estado', ['caregiver', 'kasambahay'], 6, 600, 'verified', 'Elderly care, cooking, cleaning.'],
            ['09990000014', 'Joel', 'Sarabia', 'Daan Banwa', ['mason', 'construction-helper'], 9, 700, 'verified', null],
            ['09990000015', 'Arnel', 'Sy', 'Gawahon', ['farm-labor'], 12, 520, 'pending', null],
        ];
        foreach ($workers as [$phone, $first, $last, $brgy, $trades, $years, $rate, $status, $about]) {
            $u = User::updateOrCreate(['username' => mb_strtolower($first)], ['phone' => $phone, 'password' => UserFactory::PASSWORD, 'role' => 'worker', 'consented_at' => now(), 'agreed_version' => Agreements::version()]);
            $p = $u->workerProfile()->updateOrCreate([], [
                'first_name' => $first, 'last_name' => $last, 'birthday' => '1985-01-15', 'barangay_id' => $b($brgy),
                'years_experience' => $years, 'daily_rate' => $rate, 'about' => $about,
            ]);
            $p->forceFill(['status' => $status, 'submitted_at' => now()->subDays(2), 'verified_at' => $status === 'verified' ? now()->subDay() : null])->save();
            $p->trades()->sync(array_map($t, $trades));
        }

        $employer = User::updateOrCreate(['username' => 'edwin.lacson'], ['phone' => '09990000021', 'password' => UserFactory::PASSWORD, 'role' => 'employer', 'consented_at' => now(), 'agreed_version' => Agreements::version()]);
        $employer->employerProfile()->updateOrCreate([], ['kind' => 'business', 'first_name' => 'Edwin', 'last_name' => 'Lacson',
            'business_name' => 'Hda. Esperanza', 'barangay_id' => $b('Gawahon')])->forceFill(['status' => 'verified', 'verified_at' => now()])->save();

        $jobs = [
            ['Cane cutters, 10 needed', 'farm-labor', 10, 520, 'Gawahon', 'Milling season. Six days a week, start Monday. Free lunch.', true],
            ['Roof framing, 2-storey house', 'carpenter', 2, 700, 'Barangay XI', 'Six days, materials provided by owner. Start 5 Jan.', false],
            ['Kitchen cabinets', 'carpenter', 1, 650, 'Barangay VI', 'Build and install upper and lower cabinets, about 4 days.', false],
        ];
        foreach ($jobs as [$title, $trade, $n, $rate, $brgy, $details, $boost]) {
            $job = JobPost::updateOrCreate(['employer_id' => $employer->id, 'title' => $title], [
                'trade_id' => $t($trade), 'workers_needed' => $n, 'daily_rate' => $rate, 'barangay_id' => $b($brgy), 'details' => $details, 'status' => 'open',
            ]);
            $job->forceFill(['boosted_until' => $boost ? now()->addDays(7) : null])->save();
        }
    }
}
