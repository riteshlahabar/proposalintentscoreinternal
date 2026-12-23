<?php

namespace Tests\Feature;

use App\Models\Setting\Setting;
use App\Models\SmartLink\SmartBooking;
use App\Models\SmartLink\SmartPage;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProposalPageTest extends TestCase
{
    use RefreshDatabase;

    private SmartPage $page;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Http::preventStrayRequests();
        // A Wednesday morning, before the first slot.
        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00', 'Asia/Kolkata'));
        $this->actingAs(User::firstOrFail());
        $this->post('/admin/prospects', [
            'business_name' => 'Bark <b>Bath</b>', 'template_id' => SmartPageTemplate::firstOrFail()->id,
            'link_url' => 'https://127.0.0.1', 'essentials_price' => 15500, 'plus_price' => 125000,
            'personalized_message' => 'Our summary', 'answers' => ['offer' => "Dog grooming\n<script>x</script>", 'goal' => ''],
            'opportunity' => "Few online leads\n<b>Fix it</b>",
        ])->assertSessionHasNoErrors();
        $this->page = SmartPage::latest('id')->firstOrFail();
    }

    private function book(array $extra = [])
    {
        return $this->postJson('/'.$this->page->smart_link_id.'/book', $extra + [
            'name' => 'Asha Patil', 'whatsapp' => '+91 98765 43210', 'date' => '2026-12-24', 'time' => '2:30 PM',
        ]);
    }

    public function test_page_shows_the_client_content(): void
    {
        $this->assertSame(1550000, $this->page->essentials_price);
        $this->get($this->page->smartLink->publicUrl())->assertOk()
            ->assertSee('Bark <b>Bath</b>')->assertDontSee('Bark <b>Bath</b>', false)
            ->assertSee('23/12/2026')->assertSee('TK-'.str_pad($this->page->smart_link_id, 4, '0', STR_PAD_LEFT))
            ->assertSee('₹15,500')->assertSee('₹1,25,000')->assertSee('Our summary')
            ->assertSee('What you offer')->assertDontSee('<script>x</script>', false)
            ->assertDontSee('What you want to achieve')
            ->assertDontSee('On-call support included with Website Plus')
            ->assertSee('footer-menu', false);
    }

    public function test_opportunity_text_and_message_are_escaped_updated_and_hidden_when_empty(): void
    {
        $url = '/admin/prospects/'.$this->page->prospect_id.'/page';
        $public = $this->page->smartLink->publicUrl();
        $prices = ['status' => 'published', 'essentials_price' => 9999, 'plus_price' => 19999];

        $this->get('/admin/prospects/create')->assertOk()->assertSee('name="opportunity"', false)->assertSee('name="personalized_message"', false);
        $this->get($public)->assertOk()->assertSee("Few online leads<br />\n&lt;b&gt;Fix it&lt;/b&gt;", false)
            ->assertDontSee('[Sales executive: connect', false);

        $this->put($url, $prices + ['opportunity' => str_repeat('a', 1001), 'personalized_message' => str_repeat('a', 5001)])
            ->assertSessionHasErrors(['opportunity', 'personalized_message']);
        $this->put($url, $prices + ['opportunity' => 'Rank higher', 'personalized_message' => 'New summary'])->assertSessionHasNoErrors();
        $this->get($url)->assertSee('Rank higher')->assertSee('New summary');
        $this->get($public)->assertSee('<p>Rank higher</p>', false)->assertSee('New summary');

        $this->put($url, $prices + ['opportunity' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->page->refresh()->opportunity);
        $this->get($public)->assertSee('can help.</h3><ul class="insight-list"><li><b>Be easier to find', false);
    }

    public function test_page_content_can_be_edited_and_preview_works(): void
    {
        $url = '/admin/prospects/'.$this->page->prospect_id.'/page';
        $this->get($url)->assertOk()->assertSee('15500');
        $this->put($url, ['status' => 'published', 'essentials_price' => '99.5', 'plus_price' => 1])
            ->assertSessionHasErrors('essentials_price');
        $this->put($url, ['status' => 'published', 'essentials_price' => 9999, 'plus_price' => 19999, 'answers' => ['goal' => 'More calls', 'other' => 'x']])
            ->assertSessionHasNoErrors();
        $this->assertSame(['goal' => 'More calls'], $this->page->refresh()->proposal_answers);
        $this->get($this->page->smartLink->publicUrl())->assertSee('₹9,999')->assertSee('More calls');
        $this->get('/admin/smart-templates/'.$this->page->template_id.'/preview')->assertOk()->assertSee('Sample Business');
    }

    public function test_contact_name_is_escaped_and_hidden_when_empty(): void
    {
        $public = $this->page->smartLink->publicUrl();
        $prospect = \App\Models\SmartLink\Prospect::findOrFail($this->page->prospect_id);

        $prospect->update(['contact_name' => 'Ravi <b>Sharma</b>']);
        $this->get($public)->assertOk()->assertSee('Ravi <b>Sharma</b>')->assertSee('Contact person')
            ->assertDontSee('Digital experience partner');

        $prospect->update(['contact_name' => null]);
        $this->get($public)->assertOk()->assertDontSee('Contact person');
    }

    public function test_booking_is_saved_and_both_numbers_get_a_message(): void
    {
        config(['services.whatsapp' => ['base_url' => 'https://wa.test', 'key' => 'test-key']]);
        Setting::updateOrCreate(['key' => 'booking_alert_whatsapp'], ['group' => 'company', 'value' => '919000000001']);
        // The first message fails; the second must still go out.
        Http::fake(['https://wa.test/send' => Http::sequence()->push([], 500)->push(['success' => true])]);

        $this->book()->assertCreated();
        $this->app->terminate();

        $booking = SmartBooking::firstOrFail();
        $this->assertSame('919876543210', $booking->whatsapp);
        $this->assertSame('2026-12-24 14:30', $booking->starts_at->timezone('Asia/Kolkata')->format('Y-m-d H:i'));
        Http::assertSent(fn ($r) => $r['phone'] === '919876543210' && str_contains($r['message'], '24/12/2026 02:30 PM') && $r->hasHeader('x-api-key', 'test-key'));
        Http::assertSent(fn ($r) => $r['phone'] === '919000000001' && str_contains($r['message'], 'Asha Patil'));

        foreach (['business_name', 'starts_at', 'bad;sort'] as $sort) {
            $this->get('/admin/bookings?sort='.urlencode($sort))->assertOk()->assertSee('Asha Patil')->assertSee('02:30 PM');
        }
        $this->actingAs(User::factory()->create(['role' => 'salesperson', 'status' => 'active']));
        $this->get('/admin/bookings')->assertOk()->assertDontSee('Asha Patil');
        $this->get('/admin/settings/whatsapp')->assertForbidden();
    }

    public function test_page_tracking_does_not_use_up_the_booking_limit(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->postJson('/'.$this->page->smart_link_id.'/track', [
                'session_id' => '3f0c9a52-7b1e-4c55-9a35-0d8f1f6f2b11', 'event_type' => 'section_viewed', 'section_type' => 'pricing',
            ])->assertOk();
        }

        $this->book()->assertCreated();
    }

    public function test_bad_bookings_are_refused(): void
    {
        $this->book(['date' => '2026-12-26'])->assertJsonValidationErrors('time'); // Saturday
        $this->book(['date' => '2026-12-22'])->assertJsonValidationErrors('time'); // past
        $this->book(['time' => '9:00 PM', 'whatsapp' => '123'])->assertJsonValidationErrors(['time', 'whatsapp']);
        $this->book(['name' => 'Win http://bad.site'])->assertJsonValidationErrors('name');
        $this->page->update(['status' => 'draft']);
        $this->book()->assertNotFound();
        $this->assertSame(0, SmartBooking::count());
    }

    public function test_whatsapp_connection_states(): void
    {
        $this->get('/admin/settings/whatsapp-scan')->assertOk()->assertSee('WhatsApp connection');
        $this->getJson('/admin/settings/whatsapp')->assertJson(['configured' => false]);

        config(['services.whatsapp' => ['base_url' => 'https://wa.test', 'key' => 'test-key']]);
        Http::fake([
            'https://wa.test/status' => Http::sequence()->push(['connected' => false])->push(['connected' => true, 'number' => '919111111111']),
            'https://wa.test/qr' => Http::response(['qrImageDataUrl' => 'data:image/png;base64,AAAA']),
        ]);
        $this->getJson('/admin/settings/whatsapp')->assertJson(['connected' => false, 'qr' => 'data:image/png;base64,AAAA']);
        $this->getJson('/admin/settings/whatsapp')->assertJson(['connected' => true, 'number' => '919111111111'])->assertDontSee('test-key');
    }
}
