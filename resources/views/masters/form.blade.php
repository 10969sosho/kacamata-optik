@extends('layouts.erp')
@section('title', ($record->exists ? 'Edit ' : 'Tambah ').$title)
@section('subtitle', 'Master data Eye See You')
@section('content')
    @php
        $input = 'mt-1 block w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal focus:border-red-500';
        $fields = match($section) {
            'products'=>['code'=>'Kode Produk','brand'=>'Merek','type'=>'Tipe','price'=>'Harga (Rp)'],
            'outlets'=>['code'=>'Kode Outlet','address'=>'Alamat','phone'=>'Telepon','email'=>'Email'],
            'sales','supervisors'=>['email'=>'Email','phone'=>'Telepon','password'=>$record->exists ? 'Password baru (opsional)' : 'Password'],
            default=>[],
        };
        $active = !$record->exists || (in_array($section, ['sales', 'supervisors'], true) ? $record->status === 'active' : $record->is_active);
    @endphp
    <form method="POST" action="{{ $record->exists ? route($section.'.update', $record->getKey()) : route($section.'.store') }}"
          class="grid max-w-4xl gap-5 rounded-2xl border border-slate-200 bg-white p-6 text-sm font-semibold sm:grid-cols-2">
        @csrf
        @if ($record->exists) @method('PUT') @endif
        @if (in_array($section, ['sales', 'supervisors'], true))
            <p class="col-span-full">ID {{ $section === 'supervisors' ? 'Supervisor' : 'Sales Person' }} · {{ $record->user_id ?? 'Otomatis saat disimpan' }}</p>
        @endif
        @if ($errors->any())
            <ul class="col-span-full text-red-700">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        @foreach (['name'=>'Nama '.$title] + $fields as $key=>$label)
            <label>{{ $label }}
                <input name="{{ $key }}" class="{{ $input }}" type="{{ match($key){'password'=>'password','email'=>'email','price'=>'number',default=>'text'} }}"
                       value="{{ $key === 'password' ? '' : old($key, $record->$key) }}"
                       @if ($section === 'outlets' && $key === 'code') maxlength="6" placeholder="ESY003" @endif
                       @if ($key === 'price') min="0" step="0.01" @endif
                       @if ($key === 'password') autocomplete="new-password" @endif
                       @readonly($section === 'outlets' && $key === 'code' && $record->exists)
                       @required(in_array($key,['name','code','price']) || (in_array($section, ['sales', 'supervisors'], true) && ($key === 'email' || ($key === 'password' && !$record->exists))))>
            </label>
        @endforeach
        @if ($section === 'products')
            <label>Kategori
                <select class="{{ $input }}" name="category" required>
                    @foreach (App\Models\Product::CATEGORIES as $category)
                        <option @selected(old('category',$record->category) === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        @if (in_array($section,['sales','supervisors','refractionists']))
            <label>Outlet
                <select class="{{ $input }}" name="store_id" required>
                    <option value="">Pilih outlet</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->getKey() }}" @selected(old('store_id',$record->store_id) == $store->getKey())>{{ $store->code }} · {{ $store->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label>Status
            <select class="{{ $input }}" name="is_active">
                <option value="1">Aktif</option>
                <option value="0" @selected(!old('is_active',$active))>Nonaktif</option>
            </select>
        </label>
        @if (in_array($section,['products','refractionists']))
            <label class="col-span-full">Catatan<textarea class="{{ $input }}" name="notes">{{ old('notes',$record->notes) }}</textarea></label>
        @endif
        <div class="col-span-full flex items-center gap-5">
            <button class="rounded-xl bg-red-600 px-5 py-2.5 text-white hover:bg-red-700">Simpan</button>
            <a href="{{ route($section.'.index') }}">Batal</a>
        </div>
    </form>
@endsection
