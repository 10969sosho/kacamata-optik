<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Refractionist;
use App\Models\Store;
use App\Models\User;
use App\Services\ImportLegacyProducts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClinicalMastersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_deactivate_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $store = Store::where('code', 'ESY001')->firstOrFail();
        foreach ([
            'outlets' => [Store::class, ['code' => 'ESY003']],
            'sales' => [User::class, ['email' => 'user@example.org', 'password' => '12345678', 'store_id' => $store->id]],
            'products' => [Product::class, ['code' => 'L-1', 'category' => 'Lens', 'price' => 90000]],
            'refractionists' => [Refractionist::class, ['store_id' => $store->id]],
        ] as $section => [$model,$fields]) {
            $data = $fields + ['name' => 'Tester', 'is_active' => 1];
            $this->get("/$section/create")->assertOk();
            $this->post("/$section", $data)->assertSessionHasNoErrors()->assertRedirect("/$section");
            $record = $model::where('name', 'Tester')->firstOrFail();
            $this->get("/$section")->assertOk()->assertSee('Tester');
            $this->get("/$section/$record->id/edit")->assertOk();
            if ($section === 'sales') {
                $this->assertSame('ESY-SP-'.now()->format('y').'-001', $record->user_id);
                $this->get('/sales?q='.$record->user_id)->assertSee('Sales Person')->assertSee($record->user_id);
            }
            $data['is_active'] = 0;
            unset($data['password']);
            $this->put("/$section/$record->id", $data)->assertSessionHasNoErrors()->assertRedirect("/$section");
            $record->refresh();
            $this->assertFalse($section === 'sales' ? $record->status === 'active' : $record->is_active);
        }
        $this->post('/sales', ['name' => 'No Outlet'])->assertSessionHasErrors('store_id');
        $this->put('/sales/'.auth()->id(), [])->assertNotFound();
    }

    public function test_sales_can_only_browse_active_products(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'staff', 'status' => 'active', 'store_id' => Store::firstOrFail()->id]));
        Product::factory()->create(['name' => 'Visible Lens']);
        Product::factory()->create(['name' => 'Hidden Lens', 'is_active' => false]);
        $this->get('/products')->assertOk()->assertSee('Visible Lens')->assertDontSee('Hidden Lens');
        foreach (['sales', 'outlets', 'refractionists', 'products/create'] as $path) {
            $this->get('/'.$path)->assertForbidden();
        }
        $this->post('/products')->assertForbidden();
    }

    public function test_import_preserves_duplicate_skus_across_tables_and_can_be_repeated(): void
    {
        $data = ['sku' => 'SAME', 'brand' => 'Example', 'name' => 'Sample', 'sell_price' => 125000, 'buy_price' => 100000];
        DB::table('frames')->insert($data);
        DB::table('lenses')->insert($data + ['lens_type' => 'Single']);
        $import = new ImportLegacyProducts;
        $import->run();
        $import->run();
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseHas('products', ['code' => 'SAME', 'category' => 'Lens', 'type' => 'Single', 'price' => 125000]);
        $this->assertDatabaseHas('frames', ['sku' => 'SAME']);
    }
}
