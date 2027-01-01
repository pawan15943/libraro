{{-- Session messages as toasts. Only pages that set @section('ax_flash', '1') use this
     (older pages still print their own alerts, so nothing shows twice). --}}
<div hidden>
    @foreach(['success' => 'success', 'status' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'] as $key => $type)
        @if(session($key) && is_string(session($key)))
            <span data-ax-flash="{{ $type }}">{{ session($key) }}</span>
        @endif
    @endforeach
    @if($errors->any() && ! View::hasSection('ax_flash_no_errors'))
        <span data-ax-flash="error">{{ $errors->count() > 1 ? 'Please fix the highlighted fields.' : $errors->first() }}</span>
    @endif
</div>
