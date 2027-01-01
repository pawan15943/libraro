{{-- Form field wrapper: label + control (slot) + help / validation error.
     <x-admin.field label="Page title" name="page_title" required help="Shown in the browser tab" class="is-full">
         <input class="ax-input @error('page_title') is-invalid @enderror" id="page_title" name="page_title" value="{{ old('page_title') }}">
     </x-admin.field> --}}
@props(['label' => null, 'name' => null, 'for' => null, 'required' => false, 'help' => null, 'errorKey' => null])
@php
    $axFor = $for ?? $name;
    $axKey = $errorKey ?? ($name ? str_replace(['[', ']'], ['.', ''], $name) : null);
@endphp
<div {{ $attributes->class(['ax-field']) }}>
    @if($label)<label class="ax-label" @if($axFor) for="{{ $axFor }}" @endif>{{ $label }}@if($required) <span class="ax-req">*</span>@endif</label>@endif
    {{ $slot }}
    @if($axKey && $errors->has($axKey))
        <span class="ax-help ax-help--error">{{ $errors->first($axKey) }}</span>
    @elseif($help)
        <span class="ax-help">{{ $help }}</span>
    @endif
</div>
