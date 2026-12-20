<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerCreator
{
    /** @param array<string,mixed> $data */
    public function create(array $data, User $user): Customer
    {
        $fields = $this->validated($data, $user);

        return DB::transaction(function () use ($fields, $user): Customer {
            $store = Store::query()->where('is_active', true)->lockForUpdate()->findOrFail($fields['store_id']);
            $date = $fields['registered_at'] ?? today()->toDateString();
            $prefix = $store->code.'-C-'.date('ym', strtotime($date)).'-';
            $last = Customer::where('store_id', $store->getKey())->where('member_id', 'like', $prefix.'%')
                ->orderByDesc('member_id')->lockForUpdate()->value('member_id');
            $number = $last ? (int) substr($last, -4) + 1 : 1;
            if ($number > 9999) {
                throw ValidationException::withMessages(['registered_at' => 'Nomor customer bulan ini sudah penuh.']);
            }

            return Customer::create([
                ...$fields,
                'member_id' => $prefix.sprintf('%04d', $number),
                'registered_at' => $date,
                'input_by' => $user->getKey(),
            ]);
        }, 3);
    }

    /**
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    public function validated(array $data, User $user, ?Customer $customer = null): array
    {
        if (! $user->canManage()) {
            abort_unless($user->isStaff() && $user->store_id, 403);
            $data['store_id'] = $user->store_id;
        }
        $data['store_id'] = $customer?->store_id ?? $data['store_id'] ?? null;
        $fields = Validator::make($data, [
            'store_id' => ['required', config('app.business_keys') ? 'string' : 'integer', Rule::exists('stores', (new Store)->getKeyName())->where('is_active', true)],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', 'in:Laki-laki,Perempuan'],
            'address' => ['nullable', 'string', 'max:200'],
            'registered_at' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'in:active,inactive'],
        ])->validate();

        Validator::make($fields, [
            'phone' => [Rule::unique('customers')->where('store_id', $fields['store_id'])->ignore($customer?->getKey(), (new Customer)->getKeyName())],
            'email' => ['nullable', Rule::unique('customers')->where('store_id', $fields['store_id'])->ignore($customer?->getKey(), (new Customer)->getKeyName())],
        ])->validate();

        return $fields;
    }
}
