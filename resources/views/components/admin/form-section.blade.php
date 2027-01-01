{{-- One section of a form page: title + description on the left, fields on the right.
     <x-admin.form-section title="Basics" description="What people see first"> <div class="ax-fgrid">…</div> </x-admin.form-section> --}}
@props(['title', 'description' => null])
<div {{ $attributes->class(['ax-fsec']) }}>
    <div class="ax-fsec__head"><h3>{{ $title }}</h3>@if($description)<p>{{ $description }}</p>@endif</div>
    <div style="min-width:0">{{ $slot }}</div>
</div>
