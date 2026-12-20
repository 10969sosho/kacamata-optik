<?php

namespace Tests\Feature;

use App\Models\Anamnesis;
use App\Models\Product;
use App\Models\Refractionist;
use App\Models\Store;
use App\Models\User;
use App\Services\CustomerCreator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicalPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_roles_and_customer_history_workflow(): void
    {
        $store = Store::where('code', 'ESY001')->firstOrFail();
        $other = Store::where('code', 'ESY002')->firstOrFail();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $supervisor = User::factory()->create(['role' => 'supervisor', 'status' => 'active']);
        $sales = User::factory()->create(['role' => 'staff', 'status' => 'active', 'store_id' => $store->getKey()]);
        $customer = app(CustomerCreator::class)->create(['name' => 'Tester', 'phone' => '0812345'], $sales);
        $another = app(CustomerCreator::class)->create(['name' => 'Other', 'phone' => '0877777', 'store_id' => $other->getKey()], $admin);
        $product = Product::factory()->create();
        $refractionist = Refractionist::factory()->create(['store_id' => $store->getKey()]);
        $data = ['customer_id' => $customer->getKey(), 'refractionist_id' => $refractionist->getKey(), 'product_id' => $product->getKey(), 'input_date' => '2026-12-20'];
        $this->actingAs($sales)->get('/customers')->assertOk()->assertSee('Buat Anamnesis')->assertDontSee('Other');
        $this->get(route('anamnesis.create', ['customer_id' => $customer->getKey()]))->assertOk()->assertDontSee('Add New')->assertSee('Tester');
        $this->post('/anamnesis', $data + ['new_customer' => ['name' => 'No']])->assertSessionHasErrors('new_customer');
        $this->post('/anamnesis', $data)->assertSessionHasNoErrors();
        $exam = Anamnesis::sole();
        $this->get(route('customers.show', $customer))->assertOk()->assertSee('Riwayat Anamnesis')->assertSee($exam->code);
        $this->get(route('customers.edit', $customer))->assertForbidden();
        $this->put(route('customers.update', $customer), [])->assertForbidden();
        $this->get(route('anamnesis.edit', $exam))->assertForbidden();
        $this->put(route('anamnesis.update', $exam), $data)->assertForbidden();
        $this->delete(route('customers.destroy', $customer))->assertForbidden();
        $this->actingAs($supervisor)->get('/outlets')->assertOk();
        $this->get(route('customers.edit', $another))->assertOk();
        $this->get(route('anamnesis.edit', $exam))->assertOk();
        $this->delete(route('customers.destroy', $customer))->assertForbidden();
        $this->delete(route('products.destroy', $product))->assertForbidden();
        $this->actingAs($admin)->delete(route('customers.destroy', $customer))->assertSessionHasErrors('delete');
        $this->delete(route('products.destroy', $product))->assertSessionHasErrors('delete');
        $this->delete(route('refractionists.destroy', $refractionist))->assertSessionHasErrors('delete');
        $this->delete(route('outlets.destroy', $store))->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('customers', ['id' => $customer->getKey()]);
    }
}
