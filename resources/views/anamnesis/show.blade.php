@extends('layouts.erp')
@section('title', 'Detail Anamnesis')
@section('subtitle', $anamnesis->code)
@section('content')
    <div class="mb-5 flex flex-wrap gap-3 text-sm font-semibold">
        <a href="{{ route('anamnesis.index') }}" class="rounded-xl bg-white px-4 py-3">Kembali</a>
        @if (auth()->user()->canManage()) <a href="{{ route('anamnesis.edit', $anamnesis) }}" class="rounded-xl bg-white px-4 py-3">Edit</a> @endif
        @foreach (['full'=>'Lengkap','customer'=>'Customer A6'] as $format=>$title)
            <div class="flex items-center gap-2">
                <a target="_blank" rel="noopener" href="{{ route('anamnesis.pdf', [$anamnesis,'format'=>$format,'print'=>1]) }}" class="rounded-xl bg-slate-900 px-4 py-3 text-white">Cetak {{ $title }}</a>
                <a href="{{ route('anamnesis.pdf', [$anamnesis,'format'=>$format]) }}" class="rounded-xl bg-red-600 px-4 py-3 text-white">Unduh {{ $title }}</a>
            </div>
        @endforeach
    </div>
    <div class="overflow-x-auto rounded-xl bg-white p-5">
        <div class="min-w-0">
            @include('anamnesis.sheet')
        </div>
    </div>
@endsection
