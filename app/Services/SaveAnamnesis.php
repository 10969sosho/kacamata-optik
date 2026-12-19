<?php

namespace App\Services;

use App\Models\Anamnesis;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Refractionist;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveAnamnesis
{
    public function __construct(private CustomerCreator $customers) {}

    /** @param array<string,mixed> $data */
    public function save(Anamnesis $exam, array $data, User $user): Anamnesis
    {
        $uploaded = [];
        $removed = [];
        try {
            DB::transaction(function () use ($exam, $data, $user, &$uploaded, &$removed): void {
                $store = Store::where('is_active', true)->lockForUpdate()->findOrFail($data['store_id']);
                if (! $exam->exists) {
                    $exam->store_id = $store->getKey();
                    $exam->input_by = $user->getKey();
                    $prefix = $store->code.'-AN-'.date('ymd', strtotime($data['input_date'])).'-';
                    $last = Anamnesis::withTrashed()->where('store_id', $store->getKey())->where('code', 'like', $prefix.'%')->orderByDesc('code')->lockForUpdate()->value('code');
                    $number = $last ? (int) substr($last, -3) + 1 : 1;
                    if ($number > 999) {
                        throw ValidationException::withMessages(['input_date' => 'Nomor anamnesis hari ini sudah penuh.']);
                    }
                    $exam->code = $prefix.sprintf('%03d', $number);
                }
                $lens = Product::where('category', 'Lens')->lockForUpdate()->findOrFail($data['product_id']);
                $refractionist = Refractionist::where('store_id', $store->getKey())->lockForUpdate()->findOrFail($data['refractionist_id']);
                if (! $lens->is_active && $exam->product_id != $lens->getKey()) {
                    throw ValidationException::withMessages(['product_id' => 'Lensa tidak aktif.']);
                }
                if (! $refractionist->is_active && $exam->refractionist_id != $refractionist->getKey()) {
                    throw ValidationException::withMessages(['refractionist_id' => 'Refractionist tidak aktif.']);
                }
                if (empty($data['customer_id'])) {
                    $data['customer_id'] = $this->customers->create([...$data['new_customer'], 'store_id' => $store->getKey()], $user)->getKey();
                } else {
                    Customer::where('store_id', $store->getKey())->lockForUpdate()->findOrFail($data['customer_id']);
                }
                $exam->fill(Arr::except($data, [...array_keys(Anamnesis::OPTIONS), 'store_id', 'new_customer', 'autoref', 'attachments', 'remove_attachments', 'customer_signature', 'clear_signature']));
                $exam->price_frame = $data['price_frame'] ?? 0;
                $exam->price_lens = $data['price_lens'] ?? $lens->price;
                $exam->total_price = number_format($exam->price_frame + $exam->price_lens, 2, '.', '');
                if (! empty($data['customer_signature']) || ! empty($data['clear_signature'])) {
                    $exam->customer_signature = $data['customer_signature'] ?? null;
                }
                $exam->save();
                $exam->replaceChoices($data);
                foreach ($exam->attachments()->get() as $attachment) {
                    if (in_array($attachment->getKey(), $data['remove_attachments'] ?? []) || ($attachment->file_type === 'autoref' && isset($data['autoref']))) {
                        $removed[] = $attachment->file_path;
                        $attachment->delete();
                    }
                }
                foreach (['autoref' => isset($data['autoref']) ? [$data['autoref']] : [], 'additional' => $data['attachments'] ?? []] as $type => $files) {
                    foreach ($files as $file) {
                        $path = $file->store('anamnesis/'.$exam->getKey(), 'local');
                        if (! $path) {
                            throw ValidationException::withMessages(['attachments' => 'Lampiran gagal disimpan.']);
                        }
                        $uploaded[] = $path;
                        $exam->attachments()->create(['file_path' => $path, 'file_type' => $type, 'file_name' => mb_substr($file->getClientOriginalName(), 0, 191)]);
                    }
                }
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($uploaded);
            throw $error;
        }
        Storage::disk('local')->delete($removed);

        return $exam;
    }
}
