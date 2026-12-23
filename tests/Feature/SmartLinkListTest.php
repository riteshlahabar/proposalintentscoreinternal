<?php

namespace Tests\Feature;

use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartLinkListTest extends TestCase
{
    use RefreshDatabase;

    private function createLink(string $name): Prospect
    {
        $this->post('/admin/prospects', ['link_url' => 'https://127.0.0.1', 'essentials_price' => 14999, 'plus_price' => 24999, 'business_name' => $name, 'template_id' => SmartPageTemplate::firstOrFail()->id])
            ->assertSessionHasNoErrors();

        return Prospect::latest('id')->firstOrFail();
    }

    public function test_list_search_sort_and_moved_buttons(): void
    {
        $this->seed();
        $this->actingAs(User::firstOrFail());
        $zed = $this->createLink('Zed Salon');
        $this->createLink('Alpha Spa');

        foreach (['business_name', 'salesperson', 'template', 'page_status', 'created_at', 'id;drop'] as $sort) {
            $this->get('/admin/smart-links?direction=asc&sort='.urlencode($sort))->assertOk();
        }
        $this->get('/admin/smart-links?sort=business_name&direction=desc')->assertSeeInOrder(['Zed Salon', 'Alpha Spa'])
            ->assertSee('Edit Details')->assertSee('Edit Page Content');
        $this->get('/admin/smart-links?q=Zed')->assertSee('Zed Salon')->assertDontSee('Alpha Spa');
        $this->get('/admin/prospects/'.$zed->id)->assertOk()->assertDontSee('/admin/prospects/'.$zed->id.'/edit')
            ->assertDontSee('Edit Smart Page');
    }

    public function test_delete_removes_row_and_takes_public_page_offline(): void
    {
        $this->seed();
        $this->actingAs(User::firstOrFail());
        $prospect = $this->createLink('Zed Salon');
        $url = $prospect->smartLink->publicUrl();
        $this->get($url)->assertOk();

        $this->delete('/admin/prospects/'.$prospect->id)->assertRedirect('/admin/smart-links');
        $this->get('/admin/smart-links')->assertOk()->assertDontSee('/admin/prospects/'.$prospect->id.'/edit');
        $this->get($url)->assertNotFound();
        $this->assertSoftDeleted($prospect);
    }

    public function test_salesperson_sees_and_deletes_only_own_links(): void
    {
        $this->seed();
        $this->actingAs(User::firstOrFail());
        $other = $this->createLink('Admin Client');
        $seller = User::factory()->create(['role' => 'salesperson', 'status' => 'active']);
        $this->actingAs($seller);
        $this->createLink('Seller Client');

        $this->get('/admin/smart-links')->assertOk()->assertSee('Seller Client')->assertDontSee('Admin Client');
        $this->delete('/admin/prospects/'.$other->id)->assertForbidden();
    }

    public function test_address_is_saved_validated_and_searchable(): void
    {
        $this->seed();
        $this->actingAs(User::firstOrFail());
        $prospect = $this->createLink('Zed Salon');
        $url = '/admin/prospects/'.$prospect->id;
        $form = ['business_name' => 'Zed Salon', 'template_id' => SmartPageTemplate::firstOrFail()->id, 'link_url' => 'https://127.0.0.1'];
        $address = ['address' => 'Shop 4', 'area' => 'Kothrud', 'city' => 'Pune', 'landmark' => 'Near Bus Stand', 'district' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411038'];

        $this->put($url, $form + ['pincode' => '4110'])->assertSessionHasErrors('pincode');
        $this->put($url, $form + $address)->assertSessionHasNoErrors();

        $this->get($url.'/edit')->assertOk()->assertSee('Near Bus Stand');
        $this->get('/admin/smart-links?q=Kothrud&sort=address')->assertOk()
            ->assertSee('Shop 4, Kothrud, Pune, Near Bus Stand, Pune, Maharashtra, 411038');
    }
}
