<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOutletTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_can_only_work_with_assigned_customers(): void
    {
        $store = Store::create(['code' => 'ABC', 'name' => 'Outlet A']);
        $other = Store::create(['code' => 'DEF', 'name' => 'Outlet B']);
        $sales = User::factory()->create(['status' => 'active', 'role' => 'staff', 'store_id' => $store->id]);
        $admin = User::factory()->create(['status' => 'active', 'role' => 'admin']);
        $old = Customer::create(['member_id' => 'KCM-111', 'name' => 'Legacy', 'phone' => '1234', 'registered_at' => today()]);
        $this->actingAs($sales)->get('/customers')->assertOk()->assertDontSee('KCM-111');
        $this->get('/customers/'.$old->id)->assertNotFound();
        $this->actingAs($admin)->get('/customers?unassigned=1')->assertOk()->assertSee('KCM-111');
        $this->get('/customers/'.$old->id.'/edit')->assertOk()->assertSee('Pilih outlet');
        $this->put('/customers/'.$old->id, ['store_id' => $other->id, 'name' => 'Legacy', 'phone' => '1234'])->assertSessionHasNoErrors();
        $this->get('/customers?unassigned=1')->assertDontSee('KCM-111');
        $this->assertEquals($other->id, $old->refresh()->store_id);
        $this->actingAs($sales)->get('/customers/'.$old->id.'/edit')->assertNotFound();
        $this->put('/customers/'.$old->id, [])->assertNotFound();
        $this->travelTo(now()->setDate(2026, 12, 1));
        foreach (['0001', '0002'] as $number) {
            $this->post('/customers', ['store_id' => $other->id, 'name' => 'Baru', 'phone' => $number])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('customers', ['store_id' => $store->id, 'member_id' => 'ABC-C-2612-'.$number, 'input_by' => $sales->id]);
        }
        $this->travel(1)->months();
        $this->post('/customers', ['name' => 'Baru', 'phone' => '0003'])->assertSessionHasNoErrors();
        $customer = Customer::where('member_id', 'ABC-C-2701-0001')->firstOrFail();
        $this->get('/customers/'.$customer->id)->assertOk()->assertDontSee('Total Belanja');
    }
}
