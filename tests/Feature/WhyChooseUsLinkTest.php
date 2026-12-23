<?php

namespace Tests\Feature;

use App\Models\SmartLink\SmartPage;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhyChooseUsLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markTestSkipped('Settings > Why Choose Us Page is switched off for now.');
    }

    public function test_footer_link_follows_the_setting_in_every_design(): void
    {
        $this->seed();
        $this->actingAs(User::firstOrFail());
        $page = SmartPage::firstOrFail();

        $this->put('/admin/settings/why-choose-us', ['why_choose_us_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('why_choose_us_url');

        foreach (['https://example.com/why', null] as $url) {
            $this->put('/admin/settings/why-choose-us', ['why_choose_us_url' => $url])->assertSessionHasNoErrors();

            foreach (SmartPageTemplate::DESIGNS as $design) {
                $page->template->update(['design' => $design]);
                $response = $this->get($page->smartLink->publicUrl())->assertOk();
                $url
                    ? $response->assertSee('href="'.$url.'"', false)->assertSee('Why Choose Us')
                    : $response->assertDontSee('Why Choose Us');
            }
        }
    }

    public function test_written_page_is_validated_shown_and_linked_from_the_footer(): void
    {
        $this->seed();
        $this->actingAs(User::firstOrFail());
        $url = '/admin/settings/why-choose-us';
        $client = SmartPage::firstOrFail()->smartLink->publicUrl();

        $this->get('/why-choose-us')->assertNotFound();
        $this->put($url, ['points' => [['title' => '', 'text' => 'Only details']]])
            ->assertSessionHasErrors(['heading', 'points.0.title']);

        $this->put($url, [
            'heading' => 'Built around you', 'intro' => '<script>x</script>',
            'points' => [['title' => '', 'text' => ''], ['title' => 'Local team', 'text' => 'In Pune']],
            'why_choose_us_url' => 'https://example.com/why',
        ])->assertSessionHasNoErrors();

        $this->get($url)->assertOk()->assertSee('Built around you')->assertSee('Local team');
        $this->get('/why-choose-us')->assertOk()->assertSee('Local team')->assertDontSee('<script>x', false);
        $this->get($client)->assertSee('href="'.route('why-choose-us').'"', false);

        User::firstOrFail()->update(['role' => 'salesperson']);
        $this->actingAs(User::firstOrFail()->fresh());
        $this->assertNotSame(200, $this->get($url)->status());
        $this->assertNotSame(200, $this->get('/admin/settings/whatsapp-scan')->status());
    }
}
