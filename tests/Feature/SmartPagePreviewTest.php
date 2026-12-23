<?php

namespace Tests\Feature;

use App\Models\SmartLink\SmartPage;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use App\Services\SmartLink\LinkEmbedChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmartPagePreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Http::preventStrayRequests();
        $this->actingAs(User::firstOrFail());
    }

    private function form(array $extra = []): array
    {
        return $extra + ['essentials_price' => 14999, 'plus_price' => 24999, 'business_name' => 'Bark Bath', 'template_id' => SmartPageTemplate::firstOrFail()->id];
    }

    private function html(string $body = '<h1>Demo</h1>'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('demo.html', '<!DOCTYPE html><html><body>'.$body.'</body></html>');
    }

    public function test_html_page_and_link_are_saved_and_shown_in_every_design(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $this->post('/admin/prospects', $this->form(['html_page' => $this->html(), 'link_url' => 'https://1.1.1.1/demo']))
            ->assertSessionHasNoErrors()->assertRedirect();

        $page = SmartPage::latest('id')->firstOrFail();
        $this->assertTrue($page->link_embeddable);
        $url = $page->smartLink->htmlPageUrl();
        $this->assertStringEndsWith('/'.$page->smart_link_id.'/bark-bath/website-demo', $url);
        $this->get('/'.$page->smart_link_id.'/html/view')->assertRedirect($url);
        $this->get('/'.$page->smart_link_id.'/old-name/website-demo')->assertRedirect($url);
        $response = $this->get($url)->assertOk()->assertSee('<h1>Demo</h1>', false);
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringStartsWith('sandbox', $csp);
        $this->assertStringNotContainsString('allow-same-origin', $csp);

        $this->get($page->smartLink->publicUrl())->assertOk()
            ->assertSee('<iframe class="demo-frame" src="'.$url.'"', false)->assertSee('Open Live Demo')
            ->assertDontSee('https://1.1.1.1/demo');

        $page->update(['status' => 'draft']);
        $this->get($url)->assertNotFound();
    }

    public function test_html_page_or_link_is_required(): void
    {
        $this->post('/admin/prospects', $this->form())->assertSessionHasErrors('html_page');

        Http::fake(['*' => Http::response('ok')]);
        $this->post('/admin/prospects', $this->form(['link_url' => 'https://1.1.1.1/demo']))->assertSessionHasNoErrors();
        $page = SmartPage::latest('id')->firstOrFail();
        $this->get($page->smartLink->publicUrl())->assertOk()
            ->assertSee('<iframe class="demo-frame" src="https://1.1.1.1/demo"', false);

        $page->update(['link_embeddable' => false]);
        $this->get($page->smartLink->publicUrl())->assertDontSee('<iframe', false)->assertSee('Open Live Demo');
    }

    public function test_wrong_file_and_unsafe_links_are_refused(): void
    {
        $before = SmartPage::count();
        $this->post('/admin/prospects', $this->form([
            'html_page' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
            'link_url' => 'javascript:alert(1)',
        ]))->assertSessionHasErrors(['html_page', 'link_url']);
        $this->assertSame($before, SmartPage::count());
    }

    public function test_edit_keeps_replaces_and_clears(): void
    {
        Http::fake(['*' => Http::response('ok', 200, ['X-Frame-Options' => 'DENY'])]);
        $this->post('/admin/prospects', $this->form(['html_page' => $this->html(), 'link_url' => 'https://1.1.1.1']));
        $page = SmartPage::latest('id')->firstOrFail();
        $first = $page->html_path;
        $this->assertFalse($page->link_embeddable);

        $this->put('/admin/prospects/'.$page->prospect_id, $this->form())->assertSessionHasNoErrors();
        $this->assertSame($first, $page->refresh()->html_path);
        $this->assertNull($page->link_url);

        $this->put('/admin/prospects/'.$page->prospect_id, $this->form(['html_page' => $this->html('New')]));
        Storage::disk('local')->assertMissing($first)->assertExists($page->refresh()->html_path);
        $this->get('/admin/prospects/'.$page->prospect_id.'/edit')->assertOk()->assertSee('This page is uploaded');
    }

    public function test_embed_checker_rules(): void
    {
        Http::fake([
            'https://1.1.1.1/csp' => Http::response('', 200, ['Content-Security-Policy' => "frame-ancestors 'self'"]),
            'https://1.1.1.1/local' => Http::response('', 302, ['Location' => 'https://127.0.0.1/']),
            'https://1.1.1.1/moved' => Http::response('', 301, ['Location' => '/open']),
            'https://1.1.1.1/open' => Http::response('ok'),
        ]);
        $checker = app(LinkEmbedChecker::class);
        $this->assertFalse($checker->isEmbeddable('https://1.1.1.1/csp'));
        $this->assertFalse($checker->isEmbeddable('https://1.1.1.1/local'));
        $this->assertFalse($checker->isEmbeddable('https://192.168.1.1/'));
        $this->assertTrue($checker->isEmbeddable('https://1.1.1.1/moved'));
    }
}
