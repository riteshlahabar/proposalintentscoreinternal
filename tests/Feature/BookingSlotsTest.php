<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting\Setting;
use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartBooking;
use App\Models\SmartLink\SmartPage;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use App\Support\BookingSlots;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingSlotsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/settings/booking-slots';

    private const TAKEN = 'This time was just booked. Please choose another time.';

    private SmartPage $page;

    private SmartPage $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Http::preventStrayRequests();
        // A Wednesday morning, before the first slot.
        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00', 'Asia/Kolkata'));
        $this->actingAs(User::firstOrFail());
        $this->page = $this->newPage('First Client');
        $this->other = $this->newPage('Second Client');
    }

    private function newPage(string $name): SmartPage
    {
        $this->post('/admin/prospects', [
            'business_name' => $name, 'template_id' => SmartPageTemplate::firstOrFail()->id,
            'link_url' => 'https://127.0.0.1', 'essentials_price' => 100, 'plus_price' => 200,
        ])->assertSessionHasNoErrors();

        return SmartPage::latest('id')->firstOrFail();
    }

    private function form(array $extra = []): array
    {
        return $extra + ['days' => ['1', '2', '3', '4', '5'], 'start' => '11:00', 'end' => '18:00', 'length' => '30', 'break_start' => '', 'break_end' => ''];
    }

    private function save(array $extra = [])
    {
        return $this->put(self::URL, $this->form($extra));
    }

    private function book(string $date, string $time, ?SmartPage $page = null)
    {
        return $this->postJson('/'.($page ?? $this->page)->smart_link_id.'/book', [
            'name' => 'Asha Patil', 'whatsapp' => '919876543210', 'date' => $date, 'time' => $time,
        ]);
    }

    private function taken(?SmartPage $page = null)
    {
        return $this->getJson('/'.($page ?? $this->other)->smart_link_id.'/book/taken');
    }

    private function slots(): array
    {
        return BookingSlots::slots(BookingSlots::current());
    }

    public function test_nothing_saved_gives_the_old_slots_and_texts(): void
    {
        $this->assertSame([
            '11:00 AM', '11:30 AM', '12:00 PM', '12:30 PM', '1:00 PM', '1:30 PM', '2:00 PM',
            '2:30 PM', '3:00 PM', '3:30 PM', '4:00 PM', '4:30 PM', '5:00 PM', '5:30 PM',
        ], $this->slots());

        $this->get($this->page->smartLink->publicUrl())->assertOk()
            ->assertSee("LET'S TALK · 30 MINUTES", false)->assertSee('Choose a weekday and time')
            ->assertSee('Available meeting hours: Monday to Friday, 11:00 AM–6:00 PM. Each discussion is 30 minutes.');
        $this->get(self::URL)->assertOk()->assertSee('name="start" value="11:00"', false)->assertSee('<span>11:00 AM</span>', false)->assertSee('<span>No break</span>', false)->assertSee('value="5" checked', false)->assertDontSee('value="6" checked', false);
    }

    public function test_custom_hours_length_and_break(): void
    {
        $this->save(['start' => '10:05', 'end' => '12:10', 'length' => '60'])->assertSessionHasNoErrors();
        $this->assertSame(['10:05 AM', '11:05 AM'], $this->slots());
        $this->save(['start' => '09:30', 'end' => '16:00', 'length' => '60', 'break_start' => '13:00', 'break_end' => '14:00'])->assertSessionHasNoErrors();

        $this->assertSame(['9:30 AM', '10:30 AM', '11:30 AM', '2:00 PM', '3:00 PM'], $this->slots());
        $this->book('2026-12-24', '1:00 PM')->assertJsonValidationErrors(['time' => 'This time is not available.']);
        $this->book('2026-12-24', '2:00 PM')->assertCreated();
    }

    public function test_break_removes_the_overlapping_slots(): void
    {
        $before = $this->slots();
        $this->save(['break_start' => '13:00', 'break_end' => '14:00'])->assertSessionHasNoErrors();
        $this->assertSame(['1:00 PM', '1:30 PM'], array_values(array_diff($before, $this->slots())));
        $this->assertCount(12, $this->slots());

        // 12:30 to 1:15 would run into the break.
        $this->save(['length' => '45', 'break_start' => '12:45', 'break_end' => '14:00'])->assertSessionHasNoErrors();
        $this->assertSame(['11:00 AM', '11:45 AM', '2:00 PM', '2:45 PM', '3:30 PM', '4:15 PM', '5:00 PM'], $this->slots());
    }

    public function test_closed_date_and_non_working_day_are_refused(): void
    {
        $this->save(['days' => ['6', '4'], 'closed_dates' => ['2026-12-31', '2026-12-31', '2026-12-01']])->assertSessionHasNoErrors();
        $this->assertSame([4, 6], BookingSlots::current()['days']);
        $this->assertSame(['2026-12-31'], BookingSlots::current()['closed_dates']);

        $this->book('2026-12-31', '2:30 PM')->assertJsonValidationErrors(['time' => 'We have no meetings on this date.']); // closed Thursday
        $this->book('2026-12-25', '2:30 PM')->assertJsonValidationErrors(['time' => 'We have no meetings on this date.']); // Friday
        $this->book('2026-12-26', '2:30 PM')->assertCreated(); // Saturday
        $this->book('2027-12-25', '2:30 PM')->assertJsonValidationErrors(['time' => 'within one year']);
        $this->assertSame(1, SmartBooking::count());
    }

    public function test_bad_settings_are_refused_per_field(): void
    {
        $cases = [
            [['days' => []], ['days' => 'Choose at least one working day.']],
            [['days' => ['8']], ['days.0' => 'Choose the working days from the list.']],
            [['start' => '', 'end' => '', 'length' => ''], ['start' => 'Choose the start time.', 'end' => 'Choose the end time.', 'length' => 'Choose the slot length.']],
            [['start' => '11:07', 'end' => '25:00', 'length' => '7'], ['start', 'end', 'length']],
            [['start' => '18:00', 'end' => '11:00'], ['end' => 'End time must be after the start time.']],
            [['break_start' => '13:00'], ['break_end' => 'Choose the break end, or clear the break start.']],
            [['break_end' => '13:00'], ['break_start' => 'Choose the break start, or clear the break end.']],
            [['break_start' => '14:00', 'break_end' => '13:00'], ['break_end' => 'Break end must be after the break start.']],
            [['break_start' => '10:00', 'break_end' => '12:00'], ['break_start' => 'The break must be inside the working hours.']],
            [['break_start' => '17:00', 'break_end' => '19:00'], ['break_end' => 'The break must be inside the working hours.']],
            [['closed_dates' => ['<b>x</b>']], ['closed_dates.0' => 'Choose the closed dates from the calendar.']],
            [['closed_dates' => 'x', 'days' => 'x', 'start' => ['x']], ['closed_dates', 'days', 'start']],
        ];

        foreach ($cases as [$input, $errors]) {
            $this->save($input);
            $this->get(self::URL)->assertOk()->assertSee('is-invalid')->assertDontSee('<b>x</b>', false);
            $this->save($input)->assertSessionHasErrors($errors);
        }
        $this->assertNull(Setting::value(BookingSlots::KEY));
    }

    public function test_settings_without_any_slot_are_refused(): void
    {
        $message = ['length' => 'No slot fits in these hours. Change the times, the break or the slot length.'];

        $this->save(['start' => '11:00', 'end' => '11:30', 'length' => '60'])->assertSessionHasErrors($message);
        $this->save(['break_start' => '11:00', 'break_end' => '18:00'])->assertSessionHasErrors($message);
        $this->assertNull(Setting::value(BookingSlots::KEY));
    }

    public function test_role_without_the_menu_is_refused(): void
    {
        Role::create(['name' => 'Custom', 'slug' => 'custom', 'menus' => ['client-review'], 'status' => 'active']);
        $this->actingAs(User::factory()->create(['role' => 'custom', 'status' => 'active']));
        $this->get(self::URL)->assertForbidden();
        $this->save()->assertForbidden();

        Role::where('slug', 'custom')->update(['menus' => json_encode(['booking-slots'])]);
        $this->actingAs(auth()->user()->fresh());
        $this->get(self::URL)->assertOk();
        $this->save()->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_client_page_carries_the_saved_settings(): void
    {
        $this->save(['days' => ['1', '3', '6'], 'length' => '45', 'break_start' => '13:15', 'break_end' => '14:00', 'closed_dates' => ['2026-12-28']]);

        $html = $this->get($this->page->smartLink->publicUrl())->assertOk()
            ->assertSee('45 MINUTES')->assertSee('Choose a date and time')
            ->assertSee('Monday, Wednesday and Saturday, 11:00 AM–6:00 PM (break 1:15 PM–2:00 PM). Each discussion is 45 minutes.')
            ->getContent();
        preg_match('/data-booking="([^"]*)"/', $html, $match);
        $popup = json_decode(html_entity_decode($match[1]), true);
        $this->assertSame([[1, 3, 6], ['2026-12-28'], 45, $this->slots()], [$popup['days'], $popup['closed_dates'], $popup['length'], $popup['slots']]);
        $this->get('/admin/smart-templates/'.$this->page->template_id.'/preview')->assertOk()->assertSee('data-taken-url=""', false);
    }

    public function test_booked_slot_is_hidden_from_and_refused_to_other_clients(): void
    {
        $this->taken()->assertOk()->assertExactJson(['taken' => []]);
        $this->book('2026-12-24', '2:30 PM')->assertCreated();

        // Dates and times only: nothing about who booked.
        $this->taken()->assertOk()->assertExactJson(['taken' => ['2026-12-24' => ['2:30 PM']]]);
        $this->book('2026-12-24', '2:30 PM', $this->other)->assertJsonValidationErrors(['time' => self::TAKEN]);
        $this->book('2026-12-24', '2:00 PM', $this->other)->assertCreated();
        $this->book('2026-12-24', '3:00 PM', $this->other)->assertCreated();
        $this->assertSame(3, SmartBooking::count());

        $this->other->update(['status' => 'draft']);
        $this->taken()->assertNotFound();
    }

    public function test_times_that_have_passed_today_are_hidden(): void
    {
        $this->book('2026-12-23', '4:00 PM')->assertCreated();
        $this->save(['start' => '14:00', 'end' => '17:00']);

        Carbon::setTestNow(Carbon::parse('2026-12-23 15:00', 'Asia/Kolkata'));
        $this->taken()->assertExactJson(['taken' => ['2026-12-23' => ['2:00 PM', '2:30 PM', '3:00 PM', '4:00 PM']]]);

        // Just after midnight in India it is still the day before in UTC.
        Carbon::setTestNow(Carbon::parse('2026-12-24 00:30', 'Asia/Kolkata'));
        $this->taken()->assertExactJson(['taken' => []]);

        Carbon::setTestNow(Carbon::parse('2026-12-24 20:00', 'Asia/Kolkata'));
        $this->taken()->assertExactJson(['taken' => ['2026-12-24' => ['2:00 PM', '2:30 PM', '3:00 PM', '3:30 PM', '4:00 PM', '4:30 PM']]]);
    }

    public function test_old_booking_still_blocks_after_the_length_changes(): void
    {
        $this->book('2026-12-24', '11:30 AM')->assertCreated();
        $this->save(['length' => '60']);

        $this->taken()->assertExactJson(['taken' => ['2026-12-24' => ['11:00 AM', '12:00 PM']]]);
        $this->book('2026-12-24', '11:00 AM', $this->other)->assertJsonValidationErrors(['time' => self::TAKEN]);
        $this->book('2026-12-24', '12:00 PM', $this->other)->assertJsonValidationErrors(['time' => self::TAKEN]);
        $this->book('2026-12-24', '1:00 PM', $this->other)->assertCreated();
        $this->assertSame('11:30', SmartBooking::oldest('id')->first()->starts_at->format('H:i'));
    }

    public function test_deleting_the_client_frees_the_slot(): void
    {
        $this->book('2026-12-24', '2:30 PM')->assertCreated();
        Prospect::findOrFail($this->page->prospect_id)->delete();

        $this->taken()->assertExactJson(['taken' => []]);
        $this->book('2026-12-24', '2:30 PM', $this->other)->assertCreated();
    }
}
