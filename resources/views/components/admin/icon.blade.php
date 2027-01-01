{{-- Lucide icon from public/img/admin-icons.svg
     <x-admin.icon name="users" />  <x-admin.icon name="bell" size="sm|lg|xl" class="…" /> --}}
@props(['name', 'size' => null])
@php($axSprite = asset('public/img/admin-icons.svg') . '?v=' . @filemtime(public_path('img/admin-icons.svg')))
<svg {{ $attributes->class(['ax-i', 'ax-i--' . $size => $size]) }} aria-hidden="true" focusable="false"><use href="{{ $axSprite }}#i-{{ $name }}"/></svg>
