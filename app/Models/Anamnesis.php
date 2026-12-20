<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Anamnesis extends Model
{
    use SoftDeletes;
    use UsesBusinessKey;

    public const OPTIONS = [
        'purpose' => ['New Glasses', 'Replace Old Glasses', 'RX Sunglasses'],
        'glasses_usage' => ['Distance', 'Reading', 'Progressive', 'Sunglasses', 'Computer', 'Never'],
        'lifestyle' => ['Everyday Wear', 'Computer / Work', 'Phone / TV / Screens', 'Outdoor / Sunlight', 'Sports', 'Reading', 'Night Driving'],
        'health_history' => ['Eye Surgery', 'Diabetes', 'Hypertension', 'Glaucoma', 'Cataract', 'None'],
    ];

    public const LENS_TYPES = ['Distance', 'Reading', 'Progressive', 'Bifocal'];

    public const PRESCRIPTION_TYPES = ['In-Store', "Customer's Own Doctor"];

    private const DETAILS = ['purpose' => 'purpose', 'glasses_usage' => 'glasses_type', 'lifestyle' => 'lifestyle_type', 'health_history' => 'health_history'];

    protected $table = 'anamneses';

    protected $guarded = ['id', 'code', 'input_by', 'store_id'];

    protected $casts = [
        'input_date' => 'date',
        'prev_r_axis' => 'integer',
        'prev_l_axis' => 'integer',
        'final_r_axis' => 'integer',
        'final_l_axis' => 'integer',
    ];

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->canManage()) {
            return $query;
        }
        abort_unless($user->isStaff() && $user->store_id, 403);

        return $query->where('store_id', $user->store_id);
    }

    public function authorizeAccess(User $user): void
    {
        abort_unless($user->canManage() || ($user->isStaff() && $user->store_id && (string) $user->store_id === (string) $this->store_id), 403);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input_by');
    }

    public function refractionist(): BelongsTo
    {
        return $this->belongsTo(Refractionist::class, 'refractionist_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(AnamnesisAttachment::class, 'anamnesis_id');
    }

    /** @return list<string> */
    public function choices(string $group): array
    {
        if (! $this->exists) {
            return [];
        }

        return DB::table('anamnesis_'.$group)->where('anamnesis_id', $this->getKey())->orderBy(self::DETAILS[$group])->pluck(self::DETAILS[$group])->all();
    }

    /** @param array<string,mixed> $data */
    public function replaceChoices(array $data): void
    {
        foreach (self::DETAILS as $group => $column) {
            $table = DB::table('anamnesis_'.$group);
            $table->where('anamnesis_id', $this->getKey())->delete();
            foreach ($data[$group] ?? [] as $choice) {
                $table->insert(['anamnesis_id' => $this->getKey(), $column => $choice]);
            }
        }
    }
}
