<?php

namespace App\Http\Requests;

use App\Models\Anamnesis;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Refractionist;
use App\Models\Store;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAnamnesisRequest extends FormRequest
{
    public function authorize(): bool
    {
        $this->route('anamnesis')?->authorizeAccess($this->user());
        if ($this->route('anamnesis') && ! $this->user()->isAdmin() && ($this->filled('remove_attachments') || $this->boolean('clear_signature') || ($this->hasFile('autoref') && $this->route('anamnesis')->attachments()->where('file_type', 'autoref')->exists()))) {
            abort(403, 'Penghapusan lampiran dan tanda tangan hanya untuk Super Admin.');
        }

        return $this->user()->canManage() || ($this->user()->isStaff() && $this->user()->store_id);
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('anamnesis') || ! $this->user()->canManage()) {
            $this->merge(['store_id' => $this->route('anamnesis')?->store_id ?? $this->user()->store_id]);
        }
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $store = $this->input('store_id');
        $rules = [
            'store_id' => ['bail', 'required', config('app.business_keys') ? 'string' : 'integer', Rule::exists('stores', (new Store)->getKeyName())],
            'customer_id' => ['bail', 'required', config('app.business_keys') ? 'string' : 'integer', Rule::exists('customers', (new Customer)->getKeyName())->where('store_id', $store)],
            'new_customer' => ['prohibited'],
            'refractionist_id' => ['bail', 'required', config('app.business_keys') ? 'string' : 'integer', Rule::exists('refractionists', (new Refractionist)->getKeyName())->where('store_id', $store)],
            'product_id' => ['bail', 'required', config('app.business_keys') ? 'string' : 'integer', Rule::exists('products', (new Product)->getKeyName())->where('category', 'Lens')],
            'input_date' => ['required', 'date_format:Y-m-d'],
            'discomfort' => ['nullable', 'string', 'max:4000'],
            'previous_lens_type' => ['nullable', Rule::in(Anamnesis::LENS_TYPES)],
            'usage_duration' => ['nullable', 'string', 'max:191'],
            'prescription_type' => ['nullable', Rule::in(Anamnesis::PRESCRIPTION_TYPES)],
            'frame' => ['nullable', 'string', 'max:191'],
            'price_frame' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'price_lens' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'autoref' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:8192', 'dimensions:max_width=6000,max_height=6000'],
            'attachments' => ['nullable', 'array', 'max:15'],
            'attachments.*' => ['bail', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:8192', function (string $attribute, mixed $file, Closure $fail): void {
                if ($file->getMimeType() === 'application/pdf') {
                    return;
                }
                $size = @getimagesize($file->getRealPath());
                if (! $size || $size[0] > 6000 || $size[1] > 6000) {
                    $fail('Ukuran gambar maksimal 6000 × 6000 piksel.');
                }
            }],
            'remove_attachments' => ['nullable', 'array'],
            'remove_attachments.*' => [config('app.business_keys') ? 'string' : 'integer'],
            'clear_signature' => ['nullable', 'boolean'],
            'customer_signature' => ['bail', 'nullable', 'string', 'max:1000000', function (string $attribute, mixed $value, Closure $fail): void {
                $prefix = 'data:image/png;base64,';
                $bytes = str_starts_with($value, $prefix) ? base64_decode(substr($value, strlen($prefix)), true) : false;
                $size = $bytes ? @getimagesizefromstring($bytes) : false;
                if (! $size || $size[2] !== IMAGETYPE_PNG || $size[0] > 4096 || $size[1] > 4096) {
                    $fail('Tanda tangan tidak valid.');
                }
            }],
        ];
        foreach (Anamnesis::OPTIONS as $group => $options) {
            $rules[$group] = ['array', 'max:'.count($options)];
            $rules[$group.'.*'] = ['string', 'distinct', Rule::in($options)];
        }
        foreach (['prev', 'final'] as $stage) {
            $rules[$stage.'_add_pd'] = $rules[$stage.'_pd'] = ['nullable', 'string', 'max:32'];
            foreach (['r', 'l'] as $eye) {
                foreach (['sph', 'cyl', 'add', 'add_cyl'] as $field) {
                    $rules["{$stage}_{$eye}_{$field}"] = ['nullable', 'numeric', 'decimal:0,2', 'between:-9999,9999'];
                }
                $rules["{$stage}_{$eye}_add_axis"] = $rules["{$stage}_{$eye}_axis"] = ['nullable', 'integer', 'between:0,180'];
            }
        }

        return $rules;
    }
}
