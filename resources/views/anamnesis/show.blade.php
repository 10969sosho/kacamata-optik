@extends('layouts.erp')
@section('title', 'Detail Anamnesis')
@section('subtitle', $anamnesis->code)
@section('content')
    <div class="mb-5 flex flex-wrap gap-3 text-sm font-semibold">
        <a href="{{ route('anamnesis.index') }}" class="rounded-xl bg-white px-4 py-3">Kembali</a>
        <a href="{{ route('anamnesis.edit', $anamnesis) }}" class="rounded-xl bg-white px-4 py-3">Edit</a>
        <a target="_blank" rel="noopener" href="{{ route('anamnesis.pdf', [$anamnesis, 'print'=>1]) }}" class="rounded-xl bg-slate-900 px-4 py-3 text-white">Cetak PDF</a>
        <a href="{{ route('anamnesis.pdf', $anamnesis) }}" class="rounded-xl bg-red-600 px-4 py-3 text-white">Unduh PDF</a>
    </div>
    <div class="overflow-x-auto rounded-xl bg-white p-5">
        <div class="min-w-0">
            @include('anamnesis.sheet')
        </div>
    </div>
@endsection
