{{-- <x-admin.avatar name="Pawan Rathore" size="lg" tone="soft|teal" /> — shows initials --}}
@props(['name' => '', 'size' => null, 'tone' => null])
@php($axIni = collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode(''))
<span {{ $attributes->class(['ax-avatar', 'ax-avatar--' . $size => $size, 'ax-avatar--' . $tone => $tone]) }} title="{{ $name }}">{{ $axIni ?: '?' }}</span>
