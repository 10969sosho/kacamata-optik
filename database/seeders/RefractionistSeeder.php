<?php

namespace Database\Seeders;

use App\Models\Refractionist;
use App\Models\Store;
use Illuminate\Database\Seeder;

class RefractionistSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (Store::where('is_active', true)->get() as $store) {
            if (! Refractionist::whereBelongsTo($store)->exists()) {
                Refractionist::factory()->for($store)->create();
            }
        }
    }
}
