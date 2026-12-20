@extends('layouts.erp')
@section('title', 'Anamnesis')
@section('subtitle', 'Riwayat pemeriksaan pelanggan')
@push('head')
<style>
@media (max-width: 1439px) {
    .exam-list, .exam-list tbody {display:block}
    .exam-list thead {position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
    .exam-list tbody tr {display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;padding:18px}
    .exam-list tbody td {padding:0;white-space:normal;overflow-wrap:anywhere}
    .exam-list td[data-label]::before {content:attr(data-label);display:block;font:500 12px/1.8 sans-serif;color:#475569}
    .exam-list td:last-child {grid-column:1/-1}
    .exam-list td:last-child div {gap:12px}
    .exam-list td:last-child :is(a,button) {display:flex;align-items:center;justify-content:center;min-height:44px;padding:0 18px;border-radius:10px;background:#f1f5f9;font-size:14px}
    .exam-list td:last-child a:first-child {background:#0f172a;color:white}
}
@media (max-width: 639px) {
    .exam-list tbody tr {grid-template-columns:repeat(2,minmax(0,1fr))}
    .exam-list td:first-child {grid-column:1/-1}
    .exam-list td:last-child :is(a,button) {padding:0 12px}
}
</style>
@endpush
@section('content')
    @php($admin = auth()->user()->canManage())
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <form method="GET" action="{{ route('anamnesis.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ request()->string('q') }}" placeholder="ID atau nama customer" aria-label="Cari pemeriksaan" class="w-64 rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <input type="date" name="date" value="{{ request()->string('date') }}" aria-label="Tanggal pemeriksaan" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
            @foreach (['customer_id'=>['Customer',$customers], 'refractionist_id'=>['Refractionist',$refractionists], 'store_id'=>['Outlet',$stores]] as $key=>[$title,$options])
                @continue($key==='store_id' && !$admin)
                <select name="{{ $key }}" aria-label="{{ $title }}" class="max-w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm sm:max-w-56">
                    <option value="">Semua {{ $title }}</option>
                    @foreach ($options as $option)
                        <option value="{{ $option->getKey() }}" @selected(request()->input($key)==$option->getKey())>{{ $option->name }} · {{ $option->member_id ?? $option->code }}</option>
                    @endforeach
                </select>
            @endforeach
            <button class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white">Filter</button>
            <a class="p-2 text-sm" href="{{ route('anamnesis.index') }}">Reset</a>
        </form>
        <a href="{{ route('anamnesis.create') }}" class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-700">+ Tambah Anamnesis</a>
    </div>
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="exam-list w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    @foreach (['ID Anamnesis','Tanggal','ID Customer','Nama Customer','Telepon','Refractionist', ...($admin ? ['Outlet'] : []),'Aksi'] as $label)
                        <th class="whitespace-nowrap px-4 py-3">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($exams as $exam)
                    <tr>
                        <td data-label="ID Anamnesis" class="whitespace-nowrap px-4 py-4 font-mono font-bold text-red-700">{{ $exam->code }}</td>
                        <td data-label="Tanggal" class="px-4">{{ $exam->input_date->format('d/m/Y') }}</td>
                        <td data-label="ID Customer" class="whitespace-nowrap px-4">{{ $exam->customer->member_id }}</td>
                        <td data-label="Nama Customer" class="px-4">{{ $exam->customer->name }}</td>
                        <td data-label="Telepon" class="px-4">{{ $exam->customer->phone }}</td>
                        <td data-label="Refractionist" class="px-4">{{ $exam->refractionist->name }}</td>
                        @if($admin)<td data-label="Outlet" class="px-4">{{ $exam->store->name }}</td>@endif
                        <td class="px-4">
                            <div class="flex gap-3 text-xs font-bold">
                                <a href="{{ route('anamnesis.show',$exam) }}">Detail</a>
                                @if(auth()->user()->canManage())<a href="{{ route('anamnesis.edit',$exam) }}">Edit</a>@endif
                                @if(auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('anamnesis.destroy',$exam) }}" onsubmit="return confirm('Hapus pemeriksaan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-red-700">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $admin ? 8 : 7 }}" class="p-10 text-center text-slate-500">Tidak ada pemeriksaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $exams->links() }}</div>
@endsection
