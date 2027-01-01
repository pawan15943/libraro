{{-- Page title row. <x-admin.page-head title="Users" subtitle="…" :crumbs="['Dashboard' => route('home')]"><x-slot:actions>…</x-slot:actions></x-admin.page-head> --}}
{{-- :lib="$library->library_name" shows that name bold and in capitals wherever it stands in the breadcrumb / subtitle --}}
@props(['title' => null, 'subtitle' => null, 'crumbs' => [], 'lib' => null])
<div {{ $attributes->class(['ax-pagehead']) }}>
    <div style="min-width:0">
        @if(! empty($crumbs) && count($crumbs) > 1)
            <ol class="ax-crumbs" aria-label="Breadcrumb">
                @foreach($crumbs as $name => $link)
                    <li><a href="{{ $link }}" @class(['ax-lib' => filled($lib) && (string) $name === (string) $lib])>{{ $name }}</a></li>
                    @if(! $loop->last)<li aria-hidden="true"><x-admin.icon name="chevron-right" /></li>@endif
                @endforeach
            </ol>
        @endif
        @if($title)<h1 class="ax-h1">{{ $title }}</h1>@endif
        @if($subtitle)<p class="ax-small" style="margin-top:4px">@if(filled($lib)){!! str_replace(e($lib), '<b class="ax-lib">' . e($lib) . '</b>', e($subtitle)) !!}@else{{ $subtitle }}@endif</p>@endif
    </div>
    @isset($actions)<div class="ax-row">{{ $actions }}</div>@endisset
</div>
