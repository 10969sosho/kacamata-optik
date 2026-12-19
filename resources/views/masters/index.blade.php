@extends('layouts.erp')
@section('title', $title)
@section('subtitle', 'Master data Eye See You')
@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau {{ $section === 'sales' ? 'email' : 'kode' }}" class="rounded-xl border border-slate-200 px-4 py-2 text-sm">
            @if ($section === 'products')
                <select name="category" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Semua kategori</option>
                    @foreach (App\Models\Product::CATEGORIES as $category)
                        <option @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            @endif
            <button class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Cari</button>
        </form>
        @if (auth()->user()->isAdmin())
            <a class="rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700" href="{{ route($section.'.create') }}">Tambah {{ $title }}</a>
        @endif
    </div>
    <div class="mb-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="p-4">{{ $title }}</th>
                    <th class="p-4">{{ match($section) { 'products'=>'Kategori / Harga', 'outlets'=>'Kontak', default=>'Outlet' } }}</th>
                    <th class="p-4">Status</th>
                    @if (auth()->user()->isAdmin())<th class="p-4">Aksi</th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($records as $record)
                    <tr>
                        <td class="p-4">
                            <strong>{{ $record->name }}</strong>
                            <p class="text-xs text-slate-500">{{ $record->code ?? $record->email }}</p>
                            @if ($section === 'products') {{ $record->brand }} {{ $record->type }} @endif
                            @if ($section === 'outlets') {{ $record->address }} @endif
                            @if ($section === 'sales') {{ $record->phone }} @endif
                            <p class="max-w-md break-words text-xs">{{ $record->notes }}</p>
                        </td>
                        <td class="p-4">
                            @if ($section === 'products')
                                {{ $record->category }} <br>@idr($record->price)
                            @elseif ($section === 'outlets')
                                {{ $record->phone }} <br>{{ $record->email }}
                            @else
                                {{ $record->store?->name ?? 'Belum ditentukan' }}
                            @endif
                        </td>
                        <td class="p-4">{{ ($section === 'sales' ? $record->status === 'active' : $record->is_active) ? 'Aktif' : 'Nonaktif' }}</td>
                        @if (auth()->user()->isAdmin())
                            <td class="p-4"><a class="font-semibold text-red-700" href="{{ route($section.'.edit', $record->getKey()) }}">Edit</a></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-8 text-center text-slate-500">Data tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
@endsection
