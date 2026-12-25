<?php

namespace Tests\Feature\Api;

use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartEvent;

class EngagementTest extends PrivateApiTestCase
{
    public function test_a_new_proposal_has_no_engagement(): void
    {
        $data = $this->publish()->json('data');

        $response = $this->api('proposals/lead-1')->assertOk()->assertExactJson(['data' => $data + [
            'status' => 'published', 'intent_score' => 0, 'intent_level' => 'LOW', 'visits' => 0, 'repeat_visits' => 0,
            'active_seconds' => 0, 'section_seconds' => [], 'cta_clicks' => 0, 'bookings' => [], 'last_activity_at' => null,
        ]]);
        $this->assertStringContainsString('"section_seconds":{}', $response->getContent());

        $this->proposal()->smartPage->update(['status' => 'draft']);
        $this->api('proposals/lead-1')->assertJsonPath('data.status', 'draft');
        $this->proposal()->smartLink->update(['status' => 'inactive']);
        $this->api('proposals/lead-1')->assertJsonPath('data.status', 'inactive');
    }

    public function test_the_numbers_match_what_the_client_did(): void
    {
        $this->publish();
        $this->publish(['external_id' => 'lead-2']);
        $prospect = $this->proposal();

        $this->track($prospect, 'page_opened');
        $this->track($prospect, 'time_spent', ['section_type' => 'pricing', 'duration_ms' => 12600]);
        $this->track($prospect, 'time_spent', ['section_type' => 'pricing', 'duration_ms' => 3600]);
        $this->track($prospect, 'time_spent', ['section_type' => 'demo', 'duration_ms' => 5000]);
        $this->track($prospect, 'time_spent', ['section_type' => 'made-up', 'duration_ms' => 4000]);
        $this->track($prospect, 'cta_clicked', ['metadata' => ['label' => 'Book a meeting']]);
        $this->track($prospect, 'page_opened', ['session_id' => self::SESSION_B]);
        $this->track($this->proposal('lead-2'), 'page_opened', ['session_id' => '3f0c9a52-7b1e-4c55-9a35-0d8f1f6f2b13']);
        $this->travel(5)->minutes();
        $this->book($prospect);

        $score = $prospect->intentScore()->firstOrFail();
        $this->assertGreaterThan(0, $score->score);
        $data = $this->api('proposals/lead-1')->assertOk()->json('data');

        $this->assertSame([$score->score, $score->intent_level], [$data['intent_score'], $data['intent_level']]);
        $this->assertSame([2, 1, 24, 1], [$data['visits'], $data['repeat_visits'], $data['active_seconds'], $data['cta_clicks']]);
        $this->assertEquals(['pricing' => 16, 'demo' => 5], $data['section_seconds']);
        $this->assertSame([['name' => 'Asha Patil', 'whatsapp' => '919876543210', 'starts_at' => '2026-12-24T14:30:00+05:30']], $data['bookings']);
        $this->assertSame('2026-12-23T09:05:00+05:30', $data['last_activity_at']);
        $this->api('proposals/lead-2')->assertJsonPath('data.visits', 1)->assertJsonPath('data.bookings', []);
    }

    public function test_events_are_read_once_with_the_cursor(): void
    {
        $this->publish();
        $prospect = $this->proposal();
        $portal = Prospect::whereNull('external_id')->firstOrFail();
        $this->track($prospect, 'page_opened');
        $this->track($portal, 'page_opened', ['session_id' => self::SESSION_B]);
        $this->travel(1)->minutes();
        $this->track($prospect, 'cta_clicked', ['metadata' => ['label' => 'Book a meeting']]);
        $this->travel(1)->minutes();
        $this->book($prospect);
        $this->travel(1)->minutes();

        $first = $this->api('events')->assertOk()->assertJsonPath('has_more', false);
        $this->assertSame(['page_opened', 'cta_clicked', 'meeting_booked'], array_column($first->json('data'), 'type'));
        $this->assertSame(['lead-1'], array_values(array_unique(array_column($first->json('data'), 'external_id'))));
        $this->assertSame([
            'id' => 'event-'.$prospect->events()->latest('id')->value('id'), 'external_id' => 'lead-1', 'type' => 'cta_clicked', 'section' => null,
            'label' => 'Book a meeting', 'duration_ms' => null, 'booking' => null, 'occurred_at' => '2026-12-23T09:01:00+05:30',
        ], $first->json('data.1'));
        $first->assertJsonPath('data.2.booking.starts_at', '2026-12-24T14:30:00+05:30');

        $cursor = $first->json('next_after');
        $this->api('events?after='.$cursor)->assertExactJson(['data' => [], 'next_after' => $cursor, 'has_more' => false]);

        $this->track($prospect, 'section_viewed', ['section_type' => 'pricing', 'metadata' => ['label' => ['not', 'text']]]);
        // Too fresh: an older row could still be on its way.
        $this->api('events?after='.$cursor)->assertJsonPath('data', []);
        $this->travel(1)->minutes();
        $this->api('events?after='.$cursor)->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.section', 'pricing')->assertJsonPath('data.0.label', null);

        foreach (['5', 'abc', '1-2-3', '1-2 OR 1=1', '-1-0'] as $bad) {
            $this->api('events?after='.urlencode($bad))->assertJsonValidationErrors('after');
        }
    }

    public function test_long_lists_come_in_pages(): void
    {
        $this->publish();
        $page = $this->proposal()->smartPage;

        for ($i = 0; $i < 205; $i++) {
            SmartEvent::create(['prospect_id' => $page->prospect_id, 'event_type' => 'section_viewed', 'session_id' => self::SESSION_A, 'occurred_at' => now()]);
        }
        $this->book($this->proposal());
        $this->travel(1)->minutes();

        $ids = [];
        $after = '0-0';
        $sizes = [];

        do {
            $response = $this->api('events?after='.$after)->assertOk();
            $ids = [...$ids, ...array_column($response->json('data'), 'id')];
            $sizes[] = count($response->json('data'));
            $after = $response->json('next_after');
        } while ($response->json('has_more'));

        $this->assertSame([101, 100, 5], $sizes);
        $this->assertCount(206, array_unique($ids));
    }
}
