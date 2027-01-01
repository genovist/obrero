<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\JobPost;
use App\Models\Trade;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class TradeCategoryTest extends TestCase
{
    public function test_every_trade_is_in_a_known_category_and_seeding_again_adds_nothing(): void
    {
        $count = Trade::count();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($count, Trade::count());
        $this->assertSame($count, Trade::grouped()->flatten()->count());
        $this->assertSame(array_keys(Trade::CATEGORIES), Trade::grouped()->keys()->all());
    }

    public function test_landing_and_profile_show_the_categories(): void
    {
        $this->get('/')->assertOk()->assertSee('Office work')->assertSee('Obra sa opisina')->assertSee('Bookkeeper');
        $this->actingAs(User::factory()->create())->get('/me')->assertOk()
            ->assertSee('Mechanic')->assertSee('Mekaniko')->assertSee('Green jobs')->assertDontSee('Solar panel installer');
    }

    public function test_logged_out_visitors_see_every_group_and_its_colors_on_home_and_about(): void
    {
        $home = $this->get('/')->assertOk()->assertSee(route('about'));
        $about = $this->get('/about')->assertOk()->assertSee('Common questions');
        foreach (Trade::CATEGORIES as [$en, $hil, $collars]) {
            foreach ([$home, $about] as $page) {
                $page->assertSee($en)->assertSee($hil)->assertSee($collars[0].'-collar');
            }
        }
    }

    public function test_job_board_filters_by_category_and_by_trade(): void
    {
        $this->openJob('bookkeeper', 'Books for a small store');
        $this->openJob('receptionist', 'Front desk');
        $this->openJob('carpenter', 'Roof framing');

        $this->actingAs($this->worker());
        $this->get('/jobs?trade=office')->assertOk()
            ->assertSee('Books for a small store')->assertSee('Front desk')->assertDontSee('Roof framing');
        $this->get('/jobs?trade='.$this->trade('bookkeeper')->id)
            ->assertSee('Books for a small store')->assertDontSee('Front desk');
        $this->get('/jobs?trade=nonsense')->assertOk()->assertSee('No jobs match');
    }

    public function test_directory_filters_by_category(): void
    {
        $this->worker('verified', ['first_name' => 'Karpintero']);
        $driver = $this->worker('verified', ['first_name' => 'Drayber']);
        $driver->workerProfile->trades()->sync([$this->trade('driver')->id]);

        $this->actingAs($this->employer())->get('/hire/workers?trade=labor')->assertOk()
            ->assertSee('Drayber E.')->assertDontSee('Karpintero E.');
        $this->get('/hire/jobs/new')->assertOk()->assertSee('(1 verified)')->assertSee('Coming soon')->assertDontSee('Bookkeeper');
    }

    public function test_only_blue_pink_and_no_collar_are_open_and_the_rest_say_coming_soon(): void
    {
        $this->assertSame(['build', 'labor', 'service', 'creative'], Trade::openGroups()->keys()->all());
        $this->assertSame('heavy', $this->trade('sanitation')->category);
        $this->assertSame(4, substr_count($this->get('/')->getContent(), 'badge soon'));
    }

    public function test_employers_cannot_post_coming_soon_work(): void
    {
        $data = ['title' => 'Help', 'workers_needed' => 1, 'daily_rate' => 600, 'barangay_id' => Barangay::first()->id, 'details' => 'Details.'];

        $this->actingAs($this->employer())
            ->post('/hire/jobs', $data + ['trade_id' => $this->trade('bookkeeper')->id])->assertSessionHasErrors('trade_id');
        $this->assertSame(0, JobPost::count());
        $this->post('/hire/jobs', $data + ['trade_id' => $this->trade('mason')->id])->assertSessionHasNoErrors();
        $this->post('/hire/jobs', $data + ['trade_id' => $this->trade('kasambahay')->id])->assertSessionHasNoErrors();
        $this->post('/hire/jobs', $data + ['trade_id' => $this->trade('errands')->id])->assertSessionHasNoErrors();
        $this->assertSame(3, JobPost::count());
    }

    public function test_workers_cannot_add_coming_soon_work_but_keep_what_they_had(): void
    {
        $data = ['first_name' => 'Teodoro', 'last_name' => 'Espinosa', 'birthday' => '1985-03-14',
            'barangay_id' => Barangay::first()->id, 'years_experience' => 18, 'daily_rate' => 650];
        $mason = $this->trade('mason')->id;
        $bookkeeper = $this->trade('bookkeeper')->id;

        $worker = $this->worker();
        $this->actingAs($worker)->get('/me')->assertOk()->assertSee('Coming soon')->assertDontSee('name="trades[]" value="'.$bookkeeper.'"', false);
        $this->post('/me', $data + ['trades' => [$mason, $bookkeeper]])->assertSessionHasErrors('trades.1');

        $worker->workerProfile->trades()->sync([$bookkeeper]);
        $this->actingAs($worker->fresh())->get('/me')->assertSee('name="trades[]" value="'.$bookkeeper.'"', false);
        $this->post('/me', $data + ['trades' => [$mason, $bookkeeper]])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$mason, $bookkeeper], $worker->workerProfile->trades()->pluck('trades.id')->all());
    }

    private function trade(string $slug): Trade
    {
        return Trade::where('slug', $slug)->firstOrFail();
    }

    private function openJob(string $slug, string $title): JobPost
    {
        return $this->employer()->jobPosts()->create([
            'title' => $title, 'trade_id' => $this->trade($slug)->id, 'workers_needed' => 1, 'daily_rate' => 600,
            'barangay_id' => Barangay::first()->id, 'details' => 'Details.', 'status' => 'open',
        ]);
    }
}
