{{-- Tiny area chart drawn in SVG (animated stroke). <x-admin.sparkline :points="[1,4,2,6]" color="#34939F" /> --}}
@props(['points' => [], 'color' => '#34939F'])
@php
    $pts = array_values(array_map('floatval', $points));
    $n = count($pts); $w = 160; $h = 48; $pad = 4;
    $max = max($pts ?: [1]); $min = min($pts ?: [0]);
    $span = ($max - $min) ?: 1;
    $coords = [];
    foreach ($pts as $i => $v) {
        $x = $n > 1 ? round($i * $w / ($n - 1), 2) : 0;
        $y = round($h - $pad - (($v - $min) / $span) * ($h - $pad * 2), 2);
        $coords[] = $x . ',' . $y;
    }
    $line = 'M' . implode(' L', $coords);
    $area = $line . " L{$w},{$h} L0,{$h} Z";
    $gid = 'axg' . substr(md5($line . $color), 0, 8);
@endphp
<svg {{ $attributes }} viewBox="0 0 {{ $w }} {{ $h }}" preserveAspectRatio="none" aria-hidden="true">
    <defs><linearGradient id="{{ $gid }}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{{ $color }}" stop-opacity=".22"/><stop offset="1" stop-color="{{ $color }}" stop-opacity="0"/></linearGradient></defs>
    <path d="{{ $area }}" fill="url(#{{ $gid }})"/>
    <path d="{{ $line }}" fill="none" stroke="{{ $color }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" class="ax-spark-line" style="--len:600"/>
</svg>
