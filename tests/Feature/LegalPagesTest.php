<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

/** Terms, privacy notice and the bar about deals outside Obreros. */
class LegalPagesTest extends TestCase
{
    public function test_terms_have_a_part_for_each_side(): void
    {
        $this->get('/terms')->assertOk()
            ->assertSee('id="workers"', false)->assertSee('id="employers"', false)
            ->assertSee('id="outside"', false)->assertSee('id="everyone"', false);
    }

    public function test_privacy_notice_covers_every_kind_of_paper_and_face_login(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('RA 10173')
            ->assertSee('Valid ID:')->assertSee('Barangay clearance:')->assertSee('Bio data (workers):')
            ->assertSee('id="face"', false)->assertSee('We never get your face.')->assertSee('National Privacy Commission');
    }

    public function test_privacy_contact_comes_from_settings(): void
    {
        config(['legal.privacy_email' => null, 'legal.privacy_phone' => null]);
        $this->get('/privacy')->assertSee('We are setting up a contact email');

        config(['legal.privacy_email' => 'privacy@example.com']);
        $this->get('/privacy')->assertSee('mailto:privacy@example.com', false)->assertDontSee('We are setting up a contact email');
    }

    public function test_the_outside_deals_bar_is_on_every_page(): void
    {
        $link = route('terms').'#outside';
        foreach (['/', '/login', '/signup', '/terms'] as $page) {
            $this->get($page)->assertSee('Transactions outside Obreros are not covered.')->assertSee($link, false);
        }
        $this->actingAs($this->worker())->get('/jobs')->assertSee('Transactions outside Obreros are not covered.');
        $this->actingAs($this->employer())->get('/hire/workers')->assertSee('Transactions outside Obreros are not covered.');
        $this->actingAs(User::factory()->staff()->create())->get('/admin')->assertSee('Transactions outside Obreros are not covered.');
    }
}
