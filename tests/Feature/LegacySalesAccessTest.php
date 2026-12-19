<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacySalesAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_pages_and_writes_are_disabled(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('WhatsApp OTP');
        $this->get('/login/wa')->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        foreach (['/pos', '/transactions', '/reports', '/reports/export', '/promotions', '/portal'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->post('/pos')->assertNotFound();
        $this->get('/dashboard')->assertOk()->assertDontSee('Transaksi')->assertSee('Total Produk');
        $this->get('/customers')->assertOk()->assertDontSee('Total Belanja');
    }
}
