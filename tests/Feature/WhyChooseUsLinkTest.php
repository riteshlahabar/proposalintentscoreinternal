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

    public function test_footer_link_follows_the_setting_in_every_design(): void
    {
        $this->seed();
        $this->actingAs(User::firstOrFail());
        $page = SmartPage::firstOrFail();
        $form = ['company_name' => 'Acme', 'header_display' => 'both', 'header_logo_height' => 72];

        $this->put('/admin/settings', $form + ['why_choose_us_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('why_choose_us_url');

        foreach (['https://example.com/why', null] as $url) {
            $this->put('/admin/settings', $form + ['why_choose_us_url' => $url])->assertSessionHasNoErrors();

            foreach ([null, ...SmartPageTemplate::DESIGNS] as $design) {
                $page->template->update(['design' => $design]);
                $response = $this->get($page->smartLink->publicUrl())->assertOk();
                $url
                    ? $response->assertSee('href="'.$url.'"', false)->assertSee('Why Choose Us')
                    : $response->assertDontSee('Why Choose Us');
            }
        }
    }
}
