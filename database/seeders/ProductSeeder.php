<?php

namespace Database\Seeders;

use App\Services\ImportLegacyProducts;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        (new ImportLegacyProducts)->run();
    }
}
