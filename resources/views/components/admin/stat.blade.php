{{-- KPI card. Value animates (count-up) when numeric.
     <x-admin.stat label="Revenue" :value="125000" prefix="₹" :decimals="0" icon="indian-rupee" tone="teal"
                   delta="+12%" trend="up|down|flat" hint="vs last month" href="…" :spark="[3,5,2,8]" accent /> --}}
@props(['label', 'value' => 0, 'prefix' => '', 'suffix' => '', 'decimals' => 0, 'icon' => null, 'tone' => 'navy',
        'delta' => null, 'trend' => 'up', 'hint' => null, 'href' => null, 'spark' => null, 'accent' => false])
@php
    $numeric = is_numeric($value);
    $display = $numeric ? $prefix . number_format((float) $value, (int) $decimals) . $suffix : $value;
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->class(['ax-card ax-card--hover ax-stat', 'ax-stat--accent' => $accent]) }} @if($href) style="text-decoration:none" @endif>
    <div class="ax-stat__top">
        <span class="ax-stat__label">{{ $label }}</span>
        @if($icon)<span class="ax-tile ax-tone-{{ $tone }}"><x-admin.icon :name="$icon" /></span>@endif
    </div>
    <div class="ax-stat__mid">
        <div class="ax-stat__value" @if($numeric) data-ax-count="{{ (float) $value }}" data-decimals="{{ (int) $decimals }}" data-prefix="{{ $prefix }}" data-suffix="{{ $suffix }}" @endif>{{ $display }}</div>
        @if(is_array($spark) && count($spark) > 1)
            <x-admin.sparkline :points="$spark" class="ax-stat__spark" />
        @endif
    </div>
    @if($delta || $hint || ! $slot->isEmpty())
        <div class="ax-stat__foot">
            @if($delta)
                <span class="ax-delta ax-delta--{{ $trend }}"><x-admin.icon :name="$trend === 'down' ? 'arrow-down-right' : ($trend === 'flat' ? 'arrow-right' : 'arrow-up-right')" />{{ $delta }}</span>
            @endif
            @if($hint)<span>{{ $hint }}</span>@endif
            {{ $slot }}
        </div>
    @endif
</{{ $tag }}>
