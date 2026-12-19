<!doctype html>
<html lang="id"><head><meta charset="utf-8">
<style>@page { margin: 18pt } body {margin:0} .sheet {font: {{ $fontSize }}pt 'DejaVu Sans',sans-serif;line-height:1.15}
@if ($fontSize < 8)
    .sheet td, .sheet th {padding:1px 3px !important}
    .sheet .autoref {height:215pt !important}
    .sheet .autoref img {max-height:210pt !important}
    .sheet p {margin:3pt 0}
@endif
</style>
</head><body>@include('anamnesis.sheet')</body></html>
