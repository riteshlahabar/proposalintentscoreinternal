<?php

namespace Tests\Feature;

use App\Models\Setting\Setting;
use App\Models\SmartLink\SmartPage;
use App\Models\User;
use App\Support\ClientReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientReviewTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/settings/client-review';

    private const HEADING = 'Good work should speak for itself.';

    private string $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::firstOrFail());
        $page = SmartPage::firstOrFail();
        $page->template->update(['design' => 'proposal']);
        $this->client = $page->smartLink->publicUrl();
    }

    public function test_review_and_client_name_are_required_once_anything_is_filled(): void
    {
        $this->put(self::URL, ['company_name' => 'Acme'])->assertSessionHasErrors([
            'review' => 'Enter the review.',
            'client_name' => 'Enter the client name.',
        ]);
        $this->put(self::URL, ['review' => 'Great'])->assertSessionHasErrors('client_name')->assertSessionDoesntHaveErrors('review');
        $this->put(self::URL, [
            'review' => str_repeat('a', 1001), 'client_name' => str_repeat('a', 101),
            'designation' => str_repeat('a', 101), 'company_name' => str_repeat('a', 151),
        ])->assertSessionHasErrors(['review', 'client_name', 'designation', 'company_name']);
        $this->assertNull(Setting::value(ClientReview::KEY));
    }

    public function test_saved_review_is_shown_escaped_on_the_client_page(): void
    {
        $this->put(self::URL, [
            'review' => "Great <b>team</b>\nOn time", 'client_name' => 'élodie <i>Rao</i>',
            'designation' => 'Owner', 'company_name' => 'Rao & Sons',
        ])->assertSessionHasNoErrors();

        $this->get(self::URL)->assertOk()->assertSee('Rao & Sons');
        $this->get($this->client)->assertOk()
            ->assertSee(self::HEADING)
            ->assertSee("“Great &lt;b&gt;team&lt;/b&gt;<br />\nOn time”", false)
            ->assertSee('<div class="avatar">É</div>', false)
            ->assertSee('élodie &lt;i&gt;Rao&lt;/i&gt;', false)
            ->assertSee('<span>Owner · Rao &amp; Sons</span>', false)
            ->assertDontSee('<b>team', false)
            ->assertDontSee('SAMPLE TESTIMONIAL');
    }

    public function test_designation_and_company_are_joined_only_when_present(): void
    {
        $this->put(self::URL, ['review' => 'Great', 'client_name' => 'Asha', 'company_name' => 'Acme'])->assertSessionHasNoErrors();
        $this->get($this->client)->assertSee('<span>Acme</span>', false);

        $this->put(self::URL, ['review' => 'Great', 'client_name' => 'Asha'])->assertSessionHasNoErrors();
        $this->get($this->client)->assertSee('Asha</strong></div>', false);
    }

    public function test_section_is_hidden_when_no_review_is_saved(): void
    {
        $this->get($this->client)->assertOk()->assertDontSee(self::HEADING)->assertDontSee('[Client Name]');

        $this->put(self::URL, ['review' => 'Great', 'client_name' => 'Asha']);
        $this->get($this->client)->assertSee(self::HEADING);

        $this->put(self::URL, ['review' => '', 'client_name' => '', 'designation' => '', 'company_name' => ''])->assertSessionHasNoErrors();
        $this->get($this->client)->assertOk()->assertDontSee(self::HEADING);
    }

    public function test_salesperson_is_refused(): void
    {
        User::firstOrFail()->update(['role' => 'salesperson']);
        $this->actingAs(User::firstOrFail()->fresh());

        $this->assertNotSame(200, $this->get(self::URL)->status());
        $this->put(self::URL, ['review' => 'Great', 'client_name' => 'Asha']);
        $this->assertNull(Setting::value(ClientReview::KEY));
    }
}
