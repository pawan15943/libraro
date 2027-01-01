@php $n = "floors[$i]"; $k = "floors.$i"; @endphp
<div class="ax-floor" data-floor>
    <input type="hidden" name="{{ $n }}[id]" value="{{ $f['id'] ?? '' }}">
    <div class="ax-field ax-floor__name">
        <label class="ax-label" for="floor_{{ $i }}_name">Floor name <span class="ax-req">*</span></label>
        <input type="text" id="floor_{{ $i }}_name" name="{{ $n }}[name]" maxlength="255" class="ax-input {{ $errors->has("$k.name") ? 'is-invalid' : '' }}" value="{{ $f['name'] ?? '' }}" placeholder="e.g. Ground floor" autocomplete="off">
        @if($errors->has("$k.name"))<span class="ax-help ax-help--error">{{ $errors->first("$k.name") }}</span>@endif
    </div>
    @foreach(['from' => ['Seat from', '1'], 'to' => ['Seat to', '50']] as $c => [$l, $ph])
        <div class="ax-field">
            <label class="ax-label" for="floor_{{ $i }}_{{ $c }}">{{ $l }} <span class="ax-req">*</span></label>
            <input type="number" min="1" id="floor_{{ $i }}_{{ $c }}" name="{{ $n }}[{{ $c }}]" class="ax-input {{ $errors->has("$k.$c") ? 'is-invalid' : '' }}" value="{{ $f[$c] ?? '' }}" placeholder="{{ $ph }}">
            @if($errors->has("$k.$c"))<span class="ax-help ax-help--error">{{ $errors->first("$k.$c") }}</span>@endif
        </div>
    @endforeach
    <button type="button" class="ax-iconbtn ax-floor__rm" data-floor-rm title="Remove floor" aria-label="Remove floor"><x-admin.icon name="trash-2" /></button>
</div>
