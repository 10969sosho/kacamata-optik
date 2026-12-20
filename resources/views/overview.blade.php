@extends('layouts.erp')
@section('title', 'Dashboard')
@section('subtitle', auth()->user()->canManage() ? 'Semua outlet' : auth()->user()->store->name)
@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-xl font-bold">Ringkasan pemeriksaan</h2>
        <a class="rounded-xl bg-red-600 px-5 py-3 text-sm font-semibold text-white hover:bg-red-700" href="{{ route('anamnesis.create') }}">+ Tambah Anamnesis</a>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($counts as $label => $count)
            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="text-sm font-medium text-slate-600">{{ $label }}</h3>
                <p class="mt-3 text-3xl font-bold">{{ number_format($count, 0, ',', '.') }}</p>
            </section>
        @endforeach
    </div>
@endsection
