{{-- One row of a "rows" setting. Needs $key, $field, $i (index, or __i__ in the template) and $row. --}}
<div class="ax-setrow" data-rows-row>
    <div class="ax-setrow__cells">
        @foreach($field['columns'] as $col => $colLabel)
            @php($name = "{$key}[{$i}][{$col}]")
            @if($col === 'answer')
                <textarea name="{{ $name }}" rows="2" maxlength="1000" class="ax-textarea is-full" placeholder="{{ $colLabel }}" aria-label="{{ $colLabel }}">{{ $row[$col] ?? '' }}</textarea>
            @else
                <input type="text" name="{{ $name }}" maxlength="1000" class="ax-input" placeholder="{{ $colLabel }}" aria-label="{{ $colLabel }}" value="{{ $row[$col] ?? '' }}" autocomplete="off">
            @endif
        @endforeach
    </div>
    <button type="button" class="ax-btn ax-btn--ghost ax-btn--sm" data-rows-del>Remove</button>
</div>
