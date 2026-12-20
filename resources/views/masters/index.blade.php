@extends('layouts.erp')
@section('title', $title)
@section('subtitle', 'Master data Eye See You')
@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <form class="flex flex-wrap gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau {{ in_array($section, ['sales', 'supervisors'], true) ? 'email / ID' : 'kode' }}" class="rounded-xl border border-slate-200 px-4 py-2 text-sm">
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
        @if (auth()->user()->canManage())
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
                    @if (auth()->user()->canManage())<th class="p-4">Aksi</th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($records as $record)
                    <tr>
                        <td class="p-4">
                            @if (in_array($section, ['sales', 'supervisors'], true)) <p class="font-mono text-xs text-red-700">{{ $record->user_id }}</p> @endif
                            <strong>{{ $record->name }}</strong>
                            @if (in_array($section, ['sales', 'supervisors'], true)) <p>{{ $record->role === 'supervisor' ? 'Supervisor Toko' : 'Sales Person' }}</p> @endif
                            <p class="text-xs text-slate-500">{{ $record->code ?? $record->email }}</p>
                            @if ($section === 'products') {{ $record->brand }} {{ $record->type }} @endif
                            @if ($section === 'outlets') {{ $record->address }} @endif
                            @if (in_array($section, ['sales', 'supervisors'], true)) {{ $record->phone }} @endif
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
                        <td class="p-4">{{ (in_array($section, ['sales', 'supervisors'], true) ? $record->status === 'active' : $record->is_active) ? 'Aktif' : 'Nonaktif' }}</td>
                        @if (auth()->user()->canManage())
                            <td class="p-4"><a class="font-semibold text-red-700" href="{{ route($section.'.edit', $record->getKey()) }}">Edit</a> @if(auth()->user()->isAdmin()) <form method="POST" action="{{ route($section.'.destroy', $record->getKey()) }}" onsubmit="return confirm('Hapus data?')">@csrf @method('DELETE')<button class="text-red-700">Hapus</button></form> @endif</td>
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
