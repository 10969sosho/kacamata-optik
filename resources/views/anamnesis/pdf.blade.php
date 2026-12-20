<!doctype html>
<html lang="id"><head><meta charset="utf-8">
<style>@page { margin: 18pt } body {margin:0} .sheet {font: {{ $fontSize }}pt 'DejaVu Sans',sans-serif;line-height:1.15}
@if ($fontSize < 8)
    .sheet td, .sheet th {padding:1px 3px !important}
    .sheet .autoref {height:215pt !important}
    .sheet .autoref img {max-height:210pt !important}
    .sheet p {margin:3pt 0}
@endif
@if ($compact)
    @page {margin:12pt}
    .sheet .identity td {padding:4pt 2pt;font-size:0.88em}
    .sheet .numbers {margin-top:10pt}
    .sheet .numbers td,.sheet .numbers th {padding:5pt 1pt;font-size:0.92em}
    .sheet .numbers tr:nth-child(2) th:first-child {width:16%}
@endif
</style>
</head><body>@include('anamnesis.sheet')</body></html>
