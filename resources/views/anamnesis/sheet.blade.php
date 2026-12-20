@php
    $exam = $anamnesis;
    $customer = $exam->customer;
    $autoref = $exam->attachments->firstWhere('file_type', 'autoref');
    $labels = ['purpose'=>'Purpose of Visit','glasses_usage'=>'Type of Glasses Currently/Prev. Used','lifestyle'=>'Lifestyle & Usage','health_history'=>'Eye & Health History'];
@endphp
<style>
.sheet {color:#111;overflow-wrap:anywhere}
.sheet table {width:100%;border-collapse:collapse;table-layout:fixed}
.sheet th,.sheet td {border:1px solid #222;padding:3px 5px;word-wrap:break-word}
.sheet th {background:#eee;text-align:left;font-weight:bold}
.sheet .numbers td,.sheet .numbers th {text-align:center}
.sheet .section {margin-top:5px}
.sheet .plain {border:none;vertical-align:top;padding:0}
.sheet img {display:block;margin:auto}
@if (!isset($images))
.sheet img {max-width:100% !important;object-fit:contain}
@media (min-width: 640px) and (max-width: 1279px) {
    .sheet {font-size:14px}
    .sheet .numbers {table-layout:auto;font-size:13px}
    .sheet .numbers th,.sheet .numbers td {padding:7px 3px;white-space:nowrap}
    .sheet .numbers th[rowspan] {width:84px}
    .sheet .numbers th:not([colspan]):not([rowspan]) {min-width:48px}
}
@media (max-width: 639px) {
    .sheet {font-size:12px}
    .sheet .columns, .sheet .columns > tbody, .sheet .columns > tbody > tr, .sheet .columns > tbody > tr > td {display:block;width:100% !important;padding:0 !important}
    .sheet .columns > tbody > tr > td:first-child {margin-bottom:14px}
    .sheet .autoref {height:auto !important}
    .sheet .autoref img {max-height:200px !important}
    .sheet .numbers td,.sheet .numbers th {padding:4px 0;font-size:10px}
    .sheet .identity td {display:block;width:100% !important}
    .sheet .rx-source {width:60% !important}
    .sheet .identity td + td {border-top:0}
}
@endif
</style>
<div class="sheet">
    <div style="font-size:14pt;font-weight:bold"><img style="float:right;width:20pt" alt="" src="{{ isset($images) ? 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/logo.png'))) : asset('images/logo.png') }}">EYESEEYOU ANAMNESIS</div>
    <div>{{ $exam->code }} &nbsp; / &nbsp; {{ $exam->store->name }} &nbsp; / &nbsp; {{ $customer->member_id }} &nbsp; / &nbsp; Input by {{ $exam->user?->name }}</div>
    <table class="section identity"><tr>
        <td style="width:14%">DATE: &nbsp; {{ $exam->input_date->format('d/m/Y') }}</td>
        <td>NAME: &nbsp; {{ $customer->name }}</td>
        <td style="width:9%">AGE: &nbsp; {{ $customer->birth_date?->diff($exam->input_date)->y ?? '-' }}</td>
        <td style="width:19%">PH./WA: &nbsp; {{ $customer->phone }}</td>
        <td>EMAIL: &nbsp; {{ $customer->email }}</td>
    </tr></table>
    @if ($compact ?? false)
        @include('anamnesis.prescription',['editing'=>false,'prefix'=>'final','heading'=>'FINAL PRESCRIPTION'])
    @else
    <table class="section columns"><tr>
        <td class="plain" style="width:26%;padding-right:8px">
            <table><tr><th>AUTOREF PRE-TEST</th></tr><tr><td class="autoref" style="height:315pt;text-align:center">
                @if ($autoref)
                    <img style="max-width:180pt;max-height:310pt" alt="Autoref" src="{{ isset($images) ? ($images[$autoref->getKey()] ?? '') : route('anamnesis.file', [$exam,$autoref]) }}">
                @else
                    —
                @endif
            </td></tr></table>
            <div style="margin-top:6px">BY PROCEEDING WITH THIS ORDER, THE CUSTOMER AGREES TO USE THE EYESEEYOU FINAL PRESCRIPTION OR THE PRESCRIPTION PROVIDED BY THE CUSTOMER THEMSELVES.</div>
        </td>
        <td class="plain" style="width:74%">
            <table>
                @foreach ($labels as $key => $label)
                    @php($selected = $exam->choices($key))
                    <tr><td><b>{{ strtoupper($label) }}:</b>
                        @if ($key !== 'purpose') <br> @endif
                        @foreach ($exam::OPTIONS[$key] as $option)
                            @if ($key === 'lifestyle' && $loop->iteration === 5) <br> @endif
                            <span style="white-space:nowrap">{{ in_array($option,$selected,true) ? '☑' : '☐' }} {{ strtoupper(str_replace(' / ','/',$option)) }}</span> &nbsp;
                        @endforeach
                    </td></tr>
                    @if ($key === 'glasses_usage')
                        <tr><td><b>DISCOMFORT WITH CURRENT GLASSES (IF ANY):</b> &nbsp; {{ isset($images) && mb_strlen($exam->discomfort ?? '') > 180 ? 'Lihat catatan lengkap di bawah' : ($exam->discomfort ?: '—') }}</td></tr>
                    @endif
                @endforeach
            </table>
            @foreach (['prev'=>'PREVIOUS PRESCRIPTION / LENSOMETER','final'=>'FINAL PRESCRIPTION'] as $prefix=>$title)
                @include('anamnesis.prescription', ['editing'=>false, 'heading'=>$title])
                @if ($prefix === 'prev')
                    <div>PREVIOUS LENS TYPE: @foreach ($exam::LENS_TYPES as $option) {{ $exam->previous_lens_type === $option ? '☑' : '☐' }} {{ strtoupper($option) }} &nbsp; @endforeach &nbsp; &nbsp; USAGE DURATION: &nbsp; {{ $exam->usage_duration ?: '—' }}</div>
                @endif
            @endforeach
            <table class="section">
                <tr><th class="rx-source" style="width:75%">PRESCRIPTION: @foreach ($exam::PRESCRIPTION_TYPES as $option) {{ $exam->prescription_type === $option ? '☑' : '☐' }} {{ strtoupper(str_replace("Own Doctor","Own/Doctor",$option)) }} &nbsp; @endforeach</th><th>PRICE ↓</th></tr>
                <tr><td>FRAME: &nbsp; {{ $exam->frame }}</td><td>@idr($exam->price_frame ?? 0)</td></tr>
                <tr><td>LENS: &nbsp; {{ $exam->product->code }} · {{ $exam->product->name }}</td><td>@idr($exam->price_lens)</td></tr>
                <tr><th>TOTAL:</th><th>@idr($exam->total_price)</th></tr>
            </table>
            <table><tr><td>REFRACTIONIST: &nbsp; {{ $exam->refractionist->name }}</td>
                <td>CUSTOMER SIGN:
                    @if ($exam->customer_signature)
                        <img alt="Tanda tangan" style="max-height:40pt;max-width:160pt" src="{{ $exam->customer_signature }}">
                    @endif
                </td>
            </tr></table>
        </td>
    </tr></table>
    @if (isset($images) && mb_strlen($exam->discomfort ?? '') > 180)
        <p style="word-wrap:break-word"><b>DISCOMFORT WITH CURRENT GLASSES (IF ANY):</b> {{ $exam->discomfort }}</p>
    @endif
    @isset($images)
        @php($extras = $exam->attachments->where('file_type', 'additional'))
        @if ($extras->isNotEmpty())
            <div style="margin-top:4pt">
                <b>LAMPIRAN ({{ $extras->count() }})</b>
                @foreach ($extras->take(15) as $file)
                    <a style="text-decoration:none;color:#222" href="{{ route('anamnesis.file',[$exam,$file]) }}">
                        @if (isset($images[$file->getKey()]))
                            <img style="display:inline;vertical-align:middle;max-width:35pt;max-height:35pt" src="{{ $images[$file->getKey()] }}">
                        @else
                            PDF {{ $loop->iteration }}
                        @endif
                    </a>
                @endforeach
                <a href="{{ route('anamnesis.show',$exam) }}">Lihat semua</a>
            </div>
        @endif
    @else
        @foreach ($exam->attachments as $file)
            <div style="margin-top:12px">
                <a class="font-semibold text-red-700 underline" target="_blank" rel="noopener" href="{{ route('anamnesis.file',[$exam,$file]) }}">{{ $file->file_name }}</a>
                @if ($file->file_type !== 'autoref' && preg_match('/\.(png|jpe?g)$/i',$file->file_name))
                    <img class="max-h-96" alt="{{ $file->file_name }}" src="{{ route('anamnesis.file',[$exam,$file]) }}">
                @endif
            </div>
        @endforeach
    @endisset
    @endif
</div>
