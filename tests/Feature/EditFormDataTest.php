<?php

namespace Tests\Feature;

use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EditFormDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_everything_typed_on_create_is_shown_when_editing(): void
    {
        $this->seed();
        Storage::fake('local');
        Http::fake(['*' => Http::response('ok')]);
        $this->actingAs(User::firstOrFail());

        $details = [
            'business_name' => 'Sharma Dental', 'contact_name' => 'Ravi Sharma', 'website' => 'https://sharma.example.com',
            'email' => 'ravi@example.com', 'phone' => '919800000001', 'industry' => 'Dental', 'address' => 'Shop 4',
            'area' => 'Kothrud', 'city' => 'Pune City', 'landmark' => 'Near Bus Stand', 'district' => 'Pune District',
            'state' => 'Maharashtra', 'pincode' => '411038', 'link_url' => 'https://1.1.1.1/demo',
        ];
        $answers = ['offer' => 'Answer one', 'serve' => 'Answer two', 'value' => 'Answer three', 'goal' => 'Answer four'];

        $this->post('/admin/prospects', $details + [
            'template_id' => SmartPageTemplate::firstOrFail()->id, 'personalized_message' => 'Hello message', 'opportunity' => 'Get found by nearby patients',
            'answers' => $answers, 'essentials_price' => 15111, 'plus_price' => 25222,
            'html_page' => UploadedFile::fake()->createWithContent('demo.html', '<!DOCTYPE html><html><body>Demo</body></html>'),
        ])->assertSessionHasNoErrors();

        $prospect = Prospect::latest('id')->firstOrFail();

        $edit = $this->get("/admin/prospects/{$prospect->id}/edit")->assertOk();
        foreach ($details as $field => $value) {
            $this->assertMatchesRegularExpression('~name="'.$field.'"[^>]*value="'.preg_quote($value, '~').'"~', $edit->getContent(), $field);
        }
        $edit->assertSee('href="'.$prospect->smartLink->htmlPageUrl().'"', false);

        $content = $this->get("/admin/prospects/{$prospect->id}/page")->assertOk()
            ->assertSee('Hello message')->assertSee('Get found by nearby patients')->assertSee('value="15111"', false)->assertSee('value="25222"', false);
        foreach ($answers as $answer) {
            $content->assertSee($answer);
        }
    }

    public function test_a_stored_offer_survives_saving_edit_details(): void
    {
        $this->seed();
        Http::fake(['*' => Http::response('ok')]);
        $this->actingAs(User::firstOrFail());
        $prospect = Prospect::has('smartPage')->firstOrFail();
        $prospect->update(['offer' => 'Old offer']);

        foreach (['/admin/prospects/create', "/admin/prospects/{$prospect->id}/edit"] as $url) {
            $this->get($url)->assertOk()->assertDontSee('name="offer"', false);
        }

        $this->put("/admin/prospects/{$prospect->id}", [
            'business_name' => 'Renamed Business', 'template_id' => $prospect->smartPage->template_id, 'link_url' => 'https://1.1.1.1/demo',
        ])->assertSessionHasNoErrors();

        $prospect->refresh();
        $this->assertSame('Renamed Business', $prospect->business_name);
        $this->assertSame('Old offer', $prospect->offer);
    }
}
