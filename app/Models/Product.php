<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use UsesBusinessKey;

    protected $fillable = ['code', 'name', 'category', 'brand', 'type', 'price', 'notes', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public const CATEGORIES = ['Frame', 'Lens', 'Softlens', 'Case', 'Other Items'];
}
