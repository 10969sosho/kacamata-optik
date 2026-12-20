@extends('layouts.erp')

@section('title', 'Customer')
@section('subtitle', 'Daftar pelanggan')

@push('head')
<style>
@media (max-width: 1279px) {
    .customer-list, .customer-list tbody {display:block}
    .customer-list thead {position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
    .customer-list tbody tr {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;padding:18px}
    .customer-list tbody td {padding:0;min-width:0;overflow-wrap:anywhere}
    .customer-list td[data-label]::before {content:attr(data-label);display:block;color:#64748b;font:500 12px/1.8 sans-serif}
    .customer-list td:last-child {grid-column:1/-1;min-width:0}
}
@media (max-width: 479px) {
    .customer-list td:last-child > div {grid-template-columns:1fr 1fr}
}
</style>
@endpush
@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('customers.index') }}" class="flex flex-1 flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama / HP / Customer ID..."
                   class="w-full max-w-xs rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/20 sm:w-72">
            <select name="status" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none">
                <option value="">Semua Status</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
            </select>
            @if (auth()->user()->canManage() && ! config('app.legacy_sales'))
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="unassigned" value="1" @checked($filters['unassigned'] ?? false)>
                    Belum ada outlet
                </label>
            @endif
            <button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
        </form>
        <a href="{{ route('customers.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-700">
            <i data-lucide="user-plus" class="h-4 w-4"></i> Customer Baru
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="customer-list w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Customer ID</th>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Kontak</th>
                        @if (config('app.legacy_sales'))
                        <th class="px-5 py-3 text-center">Transaksi</th>
                        <th class="px-5 py-3 text-right">Total Belanja</th>
                        @endif
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-slate-50">
                            <td data-label="Customer ID" class="px-5 py-3 font-mono text-xs font-bold text-red-700">{{ $customer->member_id }}</td>
                            <td data-label="Nama" class="px-5 py-3 font-semibold text-slate-900">{{ $customer->name }}
                                <span class="block text-xs text-slate-500">{{ $customer->store?->name ?? 'Belum ada outlet' }}</span></td>
                            <td data-label="Kontak" class="px-5 py-3 text-slate-600">
                                <p>{{ $customer->phone }}</p>
                                <p class="text-xs text-slate-400">{{ $customer->email ?: '-' }}</p>
                            </td>
                            @if (config('app.legacy_sales'))
                            <td class="px-5 py-3 text-center text-slate-600">
                                <p class="font-semibold">{{ $customer->transactions_count }}</p>
                                <p class="text-[11px] text-slate-400">
                                    {{ $customer->last_transaction_at ? \Illuminate\Support\Carbon::parse($customer->last_transaction_at)->format('d/m/Y') : 'belum ada' }}
                                </p>
                            </td>
                            <td class="px-5 py-3 text-right font-semibold text-slate-900">@idr($customer->total_spending ?? 0)</td>
                            @endif
                            <td data-label="Status" class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $customer->status === 'active' ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ strtoupper($customer->status) }}
                                </span>
                                @if (config('app.legacy_sales'))
                                @if ($customer->needs_exam_reminder)
                                    <span class="mt-1 block w-fit rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-700" title="Belum periksa lebih dari 1 tahun">
                                        Perlu Reminder Periksa
                                    </span>
                                @endif
                                @endif
                            </td>
                            <td class="min-w-[260px] px-5 py-3">
                                <div class="grid grid-cols-2 gap-2">
                                    <a href="{{ route('customers.show', $customer) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">Detail</a>
                                    @if ($customer->store_id)
                                        <a href="{{ route('anamnesis.create', ['customer_id' => $customer->getKey()]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-red-600 px-3 text-center text-xs font-semibold text-white hover:bg-red-700">Buat Anamnesis</a>
                                    @else
                                        <span aria-disabled="true" title="Tentukan outlet customer terlebih dahulu" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-slate-100 px-3 text-center text-xs font-semibold text-slate-400">Buat Anamnesis</span>
                                    @endif
                                    @if (auth()->user()->canManage())
                                        <a href="{{ route('customers.edit', $customer) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                                    @endif
                                    @if (auth()->user()->isAdmin())
                                        <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Hapus customer?')">
                                            @csrf @method('DELETE')
                                            <button class="min-h-11 w-full rounded-lg border border-red-200 px-3 text-xs font-semibold text-red-700 hover:bg-red-50">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ config('app.legacy_sales') ? 7 : 5 }}" class="px-5 py-10 text-center text-slate-400">Tidak ada customer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $customers->links() }}</div>
    </div>
@endsection
