<?php

namespace App\Models;

use Database\Factories\RefractionistFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refractionist extends Model
{
    /** @use HasFactory<RefractionistFactory> */
    use HasFactory;

    use UsesBusinessKey;

    protected $fillable = ['code', 'name', 'store_id', 'notes', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }
}
