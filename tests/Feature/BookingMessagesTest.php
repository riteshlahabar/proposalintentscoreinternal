<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting\Setting;
use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartBooking;
use App\Models\User;
use App\Services\SmartLink\BookingNotifier;
use App\Support\BookingMessages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingMessagesTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/settings/whatsapp-scan';

    private const CLIENT_DEFAULT = "Hello {name},\n\nYour online meeting for {business} is booked for {date_time} IST.\n\nWe will share the meeting link before the meeting.";

    private const ALERT_DEFAULT = "New meeting booked\n\nBusiness: {business}\nName: {name}\nWhatsApp: {whatsapp}\nDate and time: {date_time} IST\nLink: {link}";

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.whatsapp' => ['base_url' => 'https://wa.test', 'key' => 'test-key']]);
        Http::preventStrayRequests();
        Http::fake(['https://wa.test/send' => Http::response(['success' => true])]);
        Setting::updateOrCreate(['key' => 'company_name'], ['value' => 'Groomer Loop']);
        $this->actingAs(User::firstOrFail());
    }

    private function save(array $extra = [])
    {
        return $this->put(self::URL, $extra + [
            'booking_alert_whatsapp' => ['919000000001'],
            'booking_message_client' => 'Hi {name}',
            'booking_message_alert' => 'New: {name}',
        ]);
    }

    /** Sends the messages for one booking and returns them as phone => text. */
    private function sent(string $name = 'Asha Patil'): array
    {
        $prospect = Prospect::firstOrFail();
        $prospect->update(['business_name' => 'Bark & Bath']);
        $booking = new SmartBooking(['name' => $name, 'whatsapp' => '919876543210', 'starts_at' => '2026-12-24 14:30:00']);
        $booking->setRelation('prospect', $prospect);
        app(BookingNotifier::class)->notify($booking);

        return Http::recorded()->mapWithKeys(fn ($pair) => [$pair[0]['phone'] => $pair[0]['message']])->all();
    }

    public function test_default_texts_are_shown_and_sent_with_the_business_name(): void
    {
        $this->get(self::URL)->assertOk()->assertSee(self::CLIENT_DEFAULT)->assertSee(self::ALERT_DEFAULT);
        Setting::updateOrCreate(['key' => 'booking_alert_whatsapp'], ['value' => '919000000001']);

        $this->assertSame([
            '919876543210' => "Hello Asha Patil,\n\nYour online meeting for Bark & Bath is booked for 24/12/2026 02:30 PM IST.\n\nWe will share the meeting link before the meeting.",
            '919000000001' => "New meeting booked\n\nBusiness: Bark & Bath\nName: Asha Patil\nWhatsApp: 919876543210\nDate and time: 24/12/2026 02:30 PM IST\nLink: ".url('/'.Prospect::firstOrFail()->smartLink->id.'/bark-bath'),
        ], $this->sent());
    }

    public function test_saved_texts_are_shown_and_used_for_both_messages(): void
    {
        $this->save([
            'booking_message_client' => "Hi {name},\r\n{business} on {date_time}",
            'booking_message_alert' => '{business}: {name} {whatsapp}',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame("Hi {name},\n{business} on {date_time}", Setting::value(BookingMessages::CLIENT));
        $this->get(self::URL)->assertSee("Hi {name},\n{business} on {date_time}")->assertSee('value="919000000001"', false);
        $this->get('/admin/settings')->assertSee('value="919000000001"', false);
        $this->assertSame([
            '919876543210' => "Hi Asha Patil,\nBark & Bath on 24/12/2026 02:30 PM",
            '919000000001' => 'Bark & Bath: Asha Patil 919876543210',
        ], $this->sent());
    }

    public function test_link_works_in_the_client_message_too(): void
    {
        $this->save(['booking_message_client' => 'See {link}'])->assertSessionHasNoErrors();
        $text = $this->sent()['919876543210'];

        $this->assertStringEndsWith('/bark-bath', $text);
        $this->get(substr($text, 4))->assertOk()->assertSee('Bark & Bath');
    }

    public function test_placeholder_in_a_client_name_is_not_replaced_again(): void
    {
        $this->assertStringStartsWith('Hello {business} {link},', $this->sent('{business} {link}')['919876543210']);
    }

    public function test_missing_client_or_smart_link_leaves_the_link_empty(): void
    {
        $this->save(['booking_message_alert' => 'Link: {link}.'])->assertSessionHasNoErrors();
        $booking = new SmartBooking(['name' => 'Asha', 'whatsapp' => '919876543210', 'starts_at' => '2026-12-24 14:30:00']);

        $this->assertSame('Link: .', BookingMessages::render(BookingMessages::ALERT, $booking->setRelation('prospect', null)));
        $this->assertSame('Link: .', BookingMessages::render(BookingMessages::ALERT, $booking->setRelation('prospect', new Prospect())));
    }

    public static function badTexts(): array
    {
        return [['Hi {nmae}', '{nmae}'], ['Hi {Name}', '{Name}'], ['Hi {}', '{}'], ['Hi {name', '{'], ['Hi { name }', '{'], ['Hi {{name}}', '{']];
    }

    #[DataProvider('badTexts')]
    public function test_unknown_word_is_refused(string $text, string $shown): void
    {
        $message = $shown.' is not a word we can replace. Use only {name}, {business}, {whatsapp}, {date_time}, {link}.';

        $this->save(['booking_message_client' => $text])->assertSessionHasErrors(['booking_message_client' => $message])
            ->assertSessionDoesntHaveErrors('booking_message_alert');
        $this->save(['booking_message_alert' => $text])->assertSessionHasErrors(['booking_message_alert' => $message]);
        $this->assertNull(Setting::value(BookingMessages::CLIENT));
    }

    public function test_texts_are_required_and_limited(): void
    {
        $this->save(['booking_message_client' => ' ', 'booking_message_alert' => ''])->assertSessionHasErrors([
            'booking_message_client' => 'Enter the message to the client.',
            'booking_message_alert' => 'Enter the message to our number.',
        ]);
        $this->save(['booking_message_client' => str_repeat('a', 1001)])->assertSessionHasErrors(['booking_message_client' => 'Use 1000 characters or less.']);
        // A line break counts once, as in the browser.
        $this->save(['booking_message_client' => str_repeat("a\r\n", 499).'aa'])->assertSessionHasNoErrors();
    }

    public function test_bad_number_is_refused_and_empty_number_sends_only_to_the_client(): void
    {
        $this->save(['booking_alert_whatsapp' => ['12ab']])->assertSessionHasErrors(['booking_alert_whatsapp.0' => '12ab is not a valid WhatsApp number. Enter it with country code.']);
        $this->save()->assertSessionHasNoErrors();
        $this->save(['booking_alert_whatsapp' => ['']])->assertSessionHasNoErrors();

        $this->assertNull(Setting::value('booking_alert_whatsapp'));
        $this->assertSame(['919876543210' => 'Hi Asha Patil'], $this->sent());
    }

    public function test_several_numbers_each_get_the_message_once(): void
    {
        $this->save(['booking_alert_whatsapp' => ['919000000001', '', '+91 90000 00002', '919000000001']])->assertSessionHasNoErrors();
        $this->assertSame('919000000001, +91 90000 00002, 919000000001', Setting::value('booking_alert_whatsapp'));
        $this->get(self::URL)->assertSee('value="919000000001"', false)->assertSee('value="+91 90000 00002"', false);

        $this->assertSame(['919876543210', '919000000001', '+91 90000 00002'], array_map(strval(...), array_keys($this->sent())));
        Http::assertSentCount(3);

        $this->save(['booking_alert_whatsapp' => ['919000000001', '', 'abc']])->assertSessionHasErrors('booking_alert_whatsapp.2')->assertSessionDoesntHaveErrors('booking_alert_whatsapp.0');
        $this->from(self::URL)->followingRedirects()->save(['booking_alert_whatsapp' => ['919000000001', '', 'abc']])
            ->assertSee('<div class="invalid-feedback">abc is not a valid WhatsApp number. Enter it with country code.</div>', false);
        $this->save(['booking_alert_whatsapp' => array_fill(0, 11, '919000000001')])->assertSessionHasErrors(['booking_alert_whatsapp' => 'Add up to 10 numbers.']);
        $this->save(['booking_alert_whatsapp' => '919000000001'])->assertSessionHasErrors('booking_alert_whatsapp');

        foreach (['919000000001, 123', '919000000001 919000000002', '919000000001;919000000002'] as $bad) {
            $this->save(['booking_alert_whatsapp' => [$bad]])->assertSessionHasErrors('booking_alert_whatsapp.0');
        }
    }

    public function test_company_settings_accepts_the_same_list(): void
    {
        $data = ['company_name' => 'Turnkey Infotech', 'header_display' => 'logo', 'header_logo_height' => 72];

        $this->put('/admin/settings', $data + ['booking_alert_whatsapp' => '919000000001, 919000000002'])->assertSessionHasNoErrors();
        $this->assertSame('919000000001, 919000000002', Setting::value('booking_alert_whatsapp'));
        $this->put('/admin/settings', $data + ['booking_alert_whatsapp' => '919000000001, abc'])->assertSessionHasErrors('booking_alert_whatsapp');
    }

    public function test_html_in_a_saved_text_is_escaped_on_the_page(): void
    {
        $this->save(['booking_message_client' => '</textarea><script>x</script>'])->assertSessionHasNoErrors();
        $this->get(self::URL)->assertOk()->assertDontSee('<script>x</script>', false)
            ->assertSee('&lt;/textarea&gt;&lt;script&gt;x&lt;/script&gt;', false);
    }

    public function test_only_a_role_with_the_whatsapp_menu_can_save(): void
    {
        $role = Role::create(['name' => 'Custom', 'slug' => 'custom', 'menus' => ['company-settings'], 'status' => 'active']);
        $this->actingAs(User::factory()->create(['role' => 'custom', 'status' => 'active']));
        $this->get(self::URL)->assertForbidden();
        $this->save()->assertForbidden();
        $this->assertNull(Setting::value(BookingMessages::CLIENT));

        $role->update(['menus' => ['whatsapp']]);
        $this->actingAs(User::latest('id')->firstOrFail());
        $this->get(self::URL)->assertOk();
        $this->save()->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Hi {name}', Setting::value(BookingMessages::CLIENT));
    }
}
