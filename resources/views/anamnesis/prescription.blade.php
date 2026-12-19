<table class="section numbers {{ $editing ? 'w-full min-w-[640px] text-center' : '' }}">
    @unless ($editing)
        <tr><th colspan="8" style="text-align:left">{{ strtoupper($heading) }}</th></tr>
    @endunless
    <tr><th rowspan="2"></th><th colspan="3">R</th><th colspan="3">L</th><th>PD</th></tr>
    <tr>
        @foreach (['SPH','CYL','AXIS','SPH','CYL','AXIS',''] as $label)
            <th>{{ $label }}</th>
        @endforeach
    </tr>
    @foreach (['DISTANCE'=>['r_sph','r_cyl','r_axis','l_sph','l_cyl','l_axis','pd'], 'ADD'=>['r_add','r_add_cyl','r_add_axis','l_add','l_add_cyl','l_add_axis','add_pd']] as $row=>$columns)
        <tr>
            <th style="text-align:left">{{ $row }}</th>
            @foreach ($columns as $column)
                @php($key = $prefix.'_'.$column)
                <td>
                    @if ($editing)
                        <input aria-label="{{ $heading }} {{ $row }} {{ strtoupper($column) }}" name="{{ $key }}"
                               type="{{ str_ends_with($column,'pd') ? 'text' : 'number' }}"
                               step="{{ str_ends_with($column,'axis') ? 1 : '0.01' }}" value="{{ old($key,$exam->$key) }}">
                    @else
                        {{ $exam->$key }}
                    @endif
                </td>
            @endforeach
        </tr>
    @endforeach
</table>
