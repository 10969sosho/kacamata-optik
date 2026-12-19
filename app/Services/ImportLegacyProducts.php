<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ImportLegacyProducts
{
    public function run(): void
    {
        $categories = DB::table('product_categories')->get(['id', 'name', 'slug'])->keyBy('id');
        foreach (['lenses' => 'Lens', 'frames' => 'Frame', 'accessories' => 'Other Items'] as $source => $category) {
            DB::table($source)->chunkById(250, function (Collection $rows) use ($categories, $source, $category): void {
                foreach ($rows as $row) {
                    $key = $source.'-'.$row->id;
                    if (DB::table('products')->where('legacy_key', $key)->exists()) {
                        continue;
                    }
                    $code = $row->sku;
                    $suffix = 0;
                    while (DB::table('products')->where('code', $code)->exists()) {
                        $code = mb_substr($row->sku, 0, 200).'-'.$key.'-'.++$suffix;
                    }
                    $type = $row->lens_type ?? $row->model ?? $categories->get($row->category_id ?? null)?->name;
                    $group = $category;
                    if ($source === 'accessories') {
                        $group = match ($categories->get($row->category_id)?->slug) {
                            'softlens', 'soft-lens' => 'Softlens',
                            'case-wadah', 'case', 'cases' => 'Case',
                            default => $category,
                        };
                    }
                    DB::table('products')->insert(['legacy_key' => $key, 'code' => $code, 'name' => $row->name, 'brand' => $row->brand, 'category' => $group, 'type' => $type, 'price' => $row->sell_price, 'notes' => $row->description ?? null, 'is_active' => ($row->status ?? 'active') === 'active', 'created_at' => now(), 'updated_at' => now()]);
                }
            });
        }
    }
}
