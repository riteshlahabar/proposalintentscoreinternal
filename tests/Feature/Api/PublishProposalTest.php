<?php

namespace Tests\Feature\Api;

use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartLinkModel;
use App\Models\SmartLink\SmartPage;
use App\Models\User;
use App\Repositories\Api\ApiProposalRepository;
use Illuminate\Support\Facades\Storage;

class PublishProposalTest extends PrivateApiTestCase
{
    public function test_a_new_proposal_gets_a_working_private_page(): void
    {
        $response = $this->publish(['personalized_message' => 'Our summary'])->assertCreated();
        $prospect = $this->proposal();
        $link = $prospect->smartLink;

        $response->assertExactJson(['data' => [
            'id' => $prospect->id, 'external_id' => 'lead-1', 'reference' => $link->reference(), 'url' => $link->publicUrl(),
        ]]);
        $this->assertSame('411001', $prospect->pincode);
        $this->assertSame('new', $prospect->status);
        $this->assertSame(User::firstOrFail()->id, $prospect->salesperson_id);
        $this->assertSame(1550000, $prospect->smartPage->essentials_price);

        $this->flushHeaders();
        $this->get($response->json('data.url'))->assertOk()
            ->assertSee('Bark & Bath')->assertSee($response->json('data.reference'))->assertSee('₹15,500')
            ->assertSee('Rank higher')->assertSee('Dog grooming')->assertSee('Our summary')
            ->assertSee('<iframe class="demo-frame" src="'.$link->htmlPageUrl().'"', false);
        $demo = $this->get($link->htmlPageUrl())->assertOk()->assertSee('Demo one');
        $this->assertStringStartsWith('sandbox', $demo->headers->get('Content-Security-Policy'));
    }

    public function test_the_same_request_again_returns_the_same_proposal_and_changes_nothing(): void
    {
        $first = $this->publish()->assertCreated();
        $page = $this->proposal()->smartPage;
        $page->update(['opportunity' => 'Edited in the portal']);
        $counts = [Prospect::count(), SmartLinkModel::count(), SmartPage::count()];

        // The answers in another order are still the same request.
        $this->publish(['answers' => ['goal' => 'More calls', 'offer' => 'Dog grooming']])->assertOk()->assertExactJson($first->json());

        $this->assertSame($counts, [Prospect::count(), SmartLinkModel::count(), SmartPage::count()]);
        $this->assertSame('Edited in the portal', $page->refresh()->opportunity);
        $this->assertCount(1, Storage::disk('local')->allFiles('smart-pages/'.$page->id));
    }

    public function test_a_changed_payload_updates_the_page_and_keeps_the_link(): void
    {
        $first = $this->publish()->json('data');
        $this->publish(['essentials_price' => 9999, 'opportunity' => null, 'html_page' => '<h1>Demo two</h1>'])
            ->assertOk()->assertExactJson(['data' => $first]);

        $page = $this->proposal()->smartPage;
        $this->assertNull($page->opportunity);
        $this->assertCount(1, Storage::disk('local')->allFiles('smart-pages/'.$page->id));
        $this->get($first['url'])->assertOk()->assertSee('₹9,999');
        $this->get($page->smartLink->htmlPageUrl())->assertSee('Demo two');

        // A new business name changes only the readable end of the address; the old one still opens.
        $renamed = $this->publish(['business_name' => 'Happy Paws'])->assertOk()->json('data');
        $this->assertSame([$first['id'], $first['reference']], [$renamed['id'], $renamed['reference']]);
        $this->get($first['url'])->assertRedirect($renamed['url']);
    }

    public function test_the_second_of_two_requests_at_the_same_time_uses_the_first_proposal(): void
    {
        $first = $this->publish()->json('data');
        // The second request looked before the first one was saved.
        $this->app->instance(ApiProposalRepository::class, new class extends ApiProposalRepository
        {
            private bool $looked = false;

            public function find(string $externalId): ?Prospect
            {
                $found = $this->looked ? parent::find($externalId) : null;
                $this->looked = true;

                return $found;
            }
        });

        $this->publish(['business_name' => 'Bark & Bath', 'plus_price' => 99000])->assertOk()->assertExactJson(['data' => $first]);
        $this->assertSame(1, Prospect::where('external_id', 'lead-1')->count());
        $this->assertSame(9900000, $this->proposal()->smartPage->plus_price);
    }

    public function test_a_portal_prospect_with_the_same_contact_is_never_used(): void
    {
        $portal = Prospect::create(['business_name' => 'Bark & Bath', 'email' => 'asha@example.com', 'phone' => '919876543210']);

        $this->assertNotSame($portal->id, $this->publish()->assertCreated()->json('data.id'));
        $this->assertNull($portal->refresh()->external_id);
    }

    public function test_a_proposal_deleted_in_the_portal_is_not_made_again(): void
    {
        $this->publish();
        $this->proposal()->delete();

        $this->publish()->assertConflict()->assertJsonStructure(['message']);
        $this->api('proposals/lead-1')->assertOk()->assertJsonPath('data.status', 'deleted');
        $this->assertSame(1, Prospect::withTrashed()->where('external_id', 'lead-1')->count());
    }

    public function test_each_wrong_field_gets_its_own_error(): void
    {
        $before = Prospect::count();

        $this->withToken(self::TOKEN)->post('/api/v1/proposals')
            ->assertUnprocessable()->assertJsonValidationErrors(['external_id', 'business_name', 'essentials_price', 'plus_price', 'html_page']);
        $this->publish([
            'external_id' => 'a/b', 'email' => 'x', 'pincode' => '12', 'essentials_price' => '99.5', 'plus_price' => 0,
            'answers' => ['goal' => str_repeat('a', 1001)], 'opportunity' => str_repeat('a', 1001), 'html_page' => ['x'],
        ])->assertJsonValidationErrors(['external_id', 'email', 'essentials_price', 'plus_price', 'answers.goal', 'opportunity',
            'pincode' => 'Pincode must be 6 digits.', 'html_page' => 'The HTML page must be text.']);
        $this->publish(['html_page' => '<p>'.str_repeat('a', 5 * 1024 * 1024)])
            ->assertJsonValidationErrors(['html_page' => 'The HTML page must be 5 MB or smaller.']);
        $this->publish(['html_page' => "\x7fELF\x02\x01\x01\x00\x00\x00"])
            ->assertJsonValidationErrors(['html_page' => 'This does not look like an HTML page.']);

        $this->assertSame($before, Prospect::count());
    }

    public function test_fields_outside_the_contract_are_ignored(): void
    {
        $this->publish(['salesperson_id' => 999, 'status' => 'won', 'html_path' => '../../.env', 'id' => 1])->assertCreated();

        $this->assertSame('new', $this->proposal()->status);
        $this->assertSame(User::firstOrFail()->id, $this->proposal()->salesperson_id);
        $this->assertStringStartsWith('smart-pages/', $this->proposal()->smartPage->html_path);
    }
}
