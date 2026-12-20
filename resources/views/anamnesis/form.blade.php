@extends('layouts.erp')
@section('title', $anamnesis->exists ? 'Edit Anamnesis' : 'Tambah Anamnesis')
@section('subtitle', $anamnesis->code ?? 'Nomor pemeriksaan dibuat saat disimpan')
@push('head')
<style>
#exam fieldset {min-width:0;background:white;border:1px solid #e2e8f0;border-radius:16px;padding:20px}
#exam legend {float:left;width:100%;font-weight:700;font-size:16px;margin-bottom:16px}
#exam legend + * {clear:both}
#exam label {display:block;min-width:0;font-weight:500}
#exam input:not([type=checkbox],[type=hidden]),#exam select,#exam textarea {display:block;width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:9px;margin-top:5px;background:white}
#exam input[type=checkbox] {accent-color:#dc2626;margin-right:6px}
#exam [hidden] {display:none!important}
#exam button {font-weight:600}
#exam input:focus,#exam select:focus {outline:2px solid #fb7185}
@media (pointer: coarse), (min-width: 640px) and (max-width: 1279px) {
    #exam .numbers {table-layout:fixed}
    #exam .numbers input {padding:8px 3px;text-align:center;appearance:textfield}
    #exam .numbers input::-webkit-inner-spin-button {appearance:none}
    #exam .numbers th {padding:5px 0;font-size:13px}
    #exam .numbers tr:first-child th:first-child {width:84px}
    #exam label:has(input[type=checkbox]) {display:flex;align-items:center;min-height:44px}
    #exam input[type=checkbox] {flex:none}
    #exam canvas {max-width:100%}
}
@media (min-width: 640px) and (max-width: 739px) {
    #exam fieldset {padding:12px}
    #exam .numbers {min-width:0}
    #exam .numbers input {padding-inline:1px;font-size:16px}
    #exam .numbers tr:first-child th:first-child {width:76px}
}
</style>
@endpush
@section('content')
@php
    $exam = $anamnesis;
    $selectedCustomer = $customers->first(fn ($customer) => (string) $customer->getKey() === (string) request('customer_id'));
    $storeId = $exam->store_id ?? $selectedCustomer?->store_id ?? (auth()->user()->canManage() ? old('store_id', $stores->first()?->getKey()) : auth()->user()->store_id);
    $customerId = old('customer_id', $exam->customer_id ?? request('customer_id'));
    $labels = ['purpose'=>'Purpose of Visit','glasses_usage'=>'Type of Glasses Currently/Prev. Used','lifestyle'=>'Lifestyle & Usage','health_history'=>'Eye & Health History'];
@endphp
<form id="exam" method="post" enctype="multipart/form-data" class="space-y-5 text-sm" action="{{ $exam->exists ? route('anamnesis.update',$exam) : route('anamnesis.store') }}">
    @csrf
    @if ($exam->exists) @method('PUT') @endif
    <fieldset>
        <legend>Informasi Customer</legend>
        <div class="grid gap-4 sm:grid-cols-2">
            <label>Tanggal pemeriksaan<input required type="date" name="input_date" value="{{ old('input_date', $exam->input_date?->toDateString() ?? today()->toDateString()) }}"></label>
            <label>Outlet
                <select required id="outlet" name="store_id" @disabled($exam->exists || !auth()->user()->canManage())>
                    @foreach ($stores as $store)
                        <option value="{{ $store->getKey() }}" @selected($storeId == $store->getKey())>{{ $store->code }} · {{ $store->name }}</option>
                    @endforeach
                </select>
            </label>

            <div id="existing" class="space-y-3">
                <label>Cari customer<input type="search" id="search" placeholder="Nama, ID atau nomor telepon"></label>
                <div id="matches" aria-label="Daftar customer" class="max-h-52 overflow-y-auto rounded-xl border divide-y"></div>

                <div hidden>
                    <select name="customer_id" id="customer">
                        <option value="">Pilih customer</option>
                        @foreach ($customers as $person)
                            <option value="{{ $person->getKey() }}" data-store="{{ $person->store_id }}" data-birth="{{ $person->birth_date?->toDateString() }}" data-email="{{ $person->email }}" data-phone="{{ $person->phone }}" @selected($customerId == $person->getKey())>{{ $person->member_id }} · {{ $person->name }} · {{ $person->phone }}</option>
                        @endforeach
                    </select>
                </div>
                <p id="contact" class="text-slate-600"></p>
            </div>
            <label>Refractionist
                <select id="refractionist" required name="refractionist_id">
                    <option value="">Pilih refractionist</option>
                    @foreach ($refractionists as $person)
                        <option data-store="{{ $person->store_id }}" value="{{ $person->getKey() }}" @selected(old('refractionist_id',$exam->refractionist_id)==$person->getKey())>{{ $person->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </fieldset>
    <fieldset>
        <legend>Anamnesis</legend>
        <div class="space-y-5">
            @foreach ($exam::OPTIONS as $key=>$options)
                @php($selected = session()->hasOldInput() ? (array) old($key,[]) : $exam->choices($key))
                <div>
                    <h3 class="mb-2 font-semibold">{{ $labels[$key] }}</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($options as $option)
                            <label class="cursor-pointer rounded-lg border px-3 py-2 has-[:checked]:border-red-400 has-[:checked]:bg-red-50"><input type="checkbox" name="{{ $key }}[]" value="{{ $option }}" @checked(in_array($option,$selected,true))>{{ $option }}</label>
                        @endforeach
                    </div>
                </div>
                @if ($key === 'glasses_usage')
                    <label>Discomfort with Current Glasses (if any)<textarea name="discomfort" rows="2">{{ old('discomfort',$exam->discomfort) }}</textarea></label>
                @endif
            @endforeach
        </div>
    </fieldset>
    @foreach (['prev'=>'Previous Prescription / Lensometer','final'=>'Final Prescription'] as $prefix=>$heading)
        <fieldset>
            <legend>{{ $heading }}</legend>
            <div class="space-y-4">
                <div class="overflow-x-auto">
                    @include('anamnesis.prescription', ['editing'=>true])
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    @php($key = $prefix==='prev' ? 'previous_lens_type' : 'prescription_type')
                    <label>{{ $prefix==='prev' ? 'Previous Lens Type' : 'Prescription' }}
                        <select name="{{ $key }}"><option value="">—</option>
                            @foreach (($prefix==='prev' ? $exam::LENS_TYPES : $exam::PRESCRIPTION_TYPES) as $option)
                                <option @selected(old($key,$exam->$key)===$option) value="{{ $option }}">{{ str_replace("Own Doctor","Own/Doctor",$option) }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if ($prefix==='prev')
                        <label>Usage Duration<input name="usage_duration" value="{{ old('usage_duration',$exam->usage_duration) }}"></label>
                    @endif
                </div>
            </div>
        </fieldset>
    @endforeach
    <fieldset>
        <legend>Frame &amp; Lens</legend>
        <div class="grid gap-4 sm:grid-cols-2">
            <label>Frame<input name="frame" value="{{ old('frame',$exam->frame) }}"></label>
            <label>Harga frame<input name="price_frame" type="number" min="0" step="0.01" value="{{ old('price_frame',$exam->price_frame) }}"></label>
            <label>Lens<select name="product_id" required>
                <option value="">Pilih lensa</option>
                @foreach ($products as $product)
                    <option data-price="{{ $product->price }}" value="{{ $product->getKey() }}" @selected(old('product_id',$exam->product_id)==$product->getKey())>{{ $product->code }} · {{ $product->name }}</option>
                @endforeach
            </select></label>
            <label>Harga lensa<input name="price_lens" type="number" min="0" step="0.01" value="{{ old('price_lens',$exam->price_lens) }}"></label>
            <p class="font-bold">Total &nbsp; <output id="total"></output></p>
        </div>
    </fieldset>
    <fieldset>
        <legend>Foto &amp; lampiran</legend>
        <p class="mb-4 text-slate-500">JPG atau PNG, maksimal 8 MB per berkas. Lampiran tambahan juga menerima PDF.</p>
        @if ($exam->exists)
            @foreach ($exam->attachments as $file)
                <div class="mb-3 flex flex-wrap gap-4">
                    <a target="_blank" class="underline" href="{{ route('anamnesis.file',[$exam,$file]) }}">{{ $file->file_name }}</a>
                    @if(auth()->user()->isAdmin()) <label><input type="checkbox" name="remove_attachments[]" value="{{ $file->getKey() }}">Hapus saat disimpan</label> @endif
                </div>
            @endforeach
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label>Autoref Pre-Test<input type="file" accept="image/jpeg,image/png" name="autoref" @disabled($exam->exists && !auth()->user()->isAdmin() && $exam->attachments->contains('file_type', 'autoref'))></label><div></div></div>
            <div><label>Additional Attachments<input multiple type="file" accept="image/jpeg,image/png,application/pdf" name="attachments[]"></label><div></div></div>
        </div>
    </fieldset>
    <fieldset>
        <legend>Customer Signature</legend>
        <p class="mb-3">Dengan melanjutkan pesanan, pelanggan menyetujui penggunaan resep akhir Eye See You atau resep yang dibawa sendiri.</p>
        <canvas width="900" height="260" class="w-full max-w-xl touch-none rounded-xl border bg-white" aria-label="Tanda tangan pelanggan"></canvas>
        <input type="hidden" name="customer_signature" value="{{ old('customer_signature') }}">
        <input type="hidden" name="clear_signature" value="{{ old('clear_signature',0) }}">
        <button class="mt-3 text-red-700" id="clear" type="button" @disabled($exam->exists && $exam->customer_signature && !auth()->user()->isAdmin())>Bersihkan tanda tangan</button>
    </fieldset>
    <div class="flex justify-end gap-4">
        <a class="p-3" href="{{ route('anamnesis.index') }}">Batal</a>
        <button class="rounded-xl bg-red-600 px-6 py-3 text-white hover:bg-red-700">Simpan Anamnesis</button>
    </div>
</form>
@endsection
@push('scripts')
<script>
(() => {
    const form = document.querySelector('#exam'), field = form.elements;
    const select = id => document.getElementById(id);
    const customer = select('customer');
    const search = select('search'), matches = select('matches');
    function renderMatches() {
        matches.replaceChildren();
        for (const option of customer.querySelectorAll('option[data-store]:not(:disabled)')) {
            const row = document.createElement('button');
            row.type = 'button';
            row.className = 'block w-full px-3 py-3 text-left hover:bg-slate-50';
            row.textContent = option.text;
            row.setAttribute('aria-pressed', String(option.selected));
            if (option.selected) row.classList.add('bg-red-50','text-red-700');
            row.onclick = () => {
                customer.value = option.value;
                search.value = option.text;
                refresh();
            };
            matches.append(row);
        }
        if (!matches.childElementCount) {
            matches.innerHTML = '<p class="p-3 text-slate-500">Customer tidak ditemukan. Tambahkan customer melalui menu Customer.</p>';
        }
        search.setCustomValidity(customer.value ? '' : 'Pilih customer dari daftar.');
    }
    search.onkeydown = event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            matches.querySelector('button')?.click();
        }
    };
    function refresh() {
        for (const list of [customer,select('refractionist')]) {
            for (const option of list.querySelectorAll('[data-store]')) {
                const hide = option.dataset.store !== select('outlet').value ||
                    (list === customer && !option.text.toLowerCase().includes(select('search').value.trim().toLowerCase()));
                if (hide && option.selected) list.value = '';
                option.disabled = option.hidden = hide;
            }
        }
        renderMatches();
        const info = customer.selectedOptions[0]?.dataset;
        const date = field.input_date.value, birth = info?.birth;
        const age = birth && date ? Number(date.slice(0,4))-Number(birth.slice(0,4))-Number(date.slice(5)<birth.slice(5)) : null;
        select('contact').textContent = [age === null ? '' : age+' tahun',info?.phone,info?.email].filter(Boolean).join(' · ');
    }
    search.oninput = () => { customer.value = ''; refresh(); };
    select('outlet').onchange = () => { search.value = ''; customer.value = ''; refresh(); };
    field.input_date.oninput = refresh;
    if (customer.value) search.value = customer.selectedOptions[0].text;
    refresh();
    function total() {
        select('total').value = (Number(field.price_frame.value)+Number(field.price_lens.value)).toLocaleString('id-ID',{style:'currency',currency:'IDR'});
    }
    field.product_id.onchange = () => {
        field.price_lens.value = field.product_id.selectedOptions[0]?.dataset.price || '';
        total();
    };
    field.price_frame.oninput = field.price_lens.oninput = total;
    total();
    for (const input of form.querySelectorAll('[type=file]')) {
        const box = input.closest('label').nextElementSibling;
        input.onchange = () => {
            box.querySelectorAll('img').forEach(image => URL.revokeObjectURL(image.src));
            box.replaceChildren();
            Array.from(input.files).forEach((file,index) => {
                const row = document.createElement('div');
                row.className = 'mt-3 break-all';
                row.textContent = file.name;
                if (file.type.startsWith('image/')) {
                    const preview = new Image();
                    preview.src = URL.createObjectURL(file);
                    preview.className = 'max-h-48 rounded-lg';
                    row.append(preview);
                }
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'ml-2 text-red-700';
                remove.textContent = 'Hapus';
                remove.onclick = () => {
                    const files = new DataTransfer();
                    Array.from(input.files).forEach((item,i) => { if (index !== i) files.items.add(item); });
                    input.files = files.files;
                    input.onchange();
                };
                row.append(remove);
                box.append(row);
            });
        };
    }
    const canvas = form.querySelector('canvas'), pen = canvas.getContext('2d');
    pen.lineWidth = 4;
    pen.lineCap = 'round';
    const previous = field.customer_signature.value || @js($exam->customer_signature);
    if (previous?.startsWith('data:image/png;base64,') && field.clear_signature.value !== '1') {
        const image = new Image();
        image.onload = () => pen.drawImage(image,0,0,canvas.width,canvas.height);
        image.src = previous;
    }
    function point(event) {
        const rect = canvas.getBoundingClientRect();
        return [(event.clientX-rect.left)*canvas.width/rect.width,(event.clientY-rect.top)*canvas.height/rect.height];
    }
    canvas.onpointerdown = event => {
        canvas.setPointerCapture(event.pointerId);
        pen.beginPath();
        pen.moveTo(...point(event));
    };
    canvas.onpointermove = event => {
        if (!canvas.hasPointerCapture(event.pointerId)) return;
        pen.lineTo(...point(event));
        pen.stroke();
    };
    canvas.onlostpointercapture = () => {
        field.customer_signature.value = canvas.toDataURL();
        field.clear_signature.value = '0';
    };
    select('clear').onclick = () => {
        pen.clearRect(0,0,canvas.width,canvas.height);
        field.customer_signature.value = '';
        field.clear_signature.value = '1';
    };
})();
</script>
@endpush
