{{--
    Admin menu permission tree (Add/Edit Role form).
    Needs: $permissionTree (AdminAccessService::permissionTree()), $checked (array of permission names),
    $grantable (names the signed-in admin may change, null = all; the rest are shown locked and stay as they are).
    Bold = the menu (opens the page); under it = what the person may do on that page.
--}}
@php
    $locked = fn ($name) => ($grantable ?? null) !== null && ! in_array($name, $grantable, true);
    $lockNote = 'You can only change permissions you have yourself';
@endphp
<div class="ax-permbar">
    <span class="ax-small" style="flex:1"><b data-perm-total>0</b> selected</span>
    <x-admin.button variant="ghost" size="sm" data-perm-all="1">Select all</x-admin.button>
    <x-admin.button variant="ghost" size="sm" data-perm-all="0">Clear</x-admin.button>
</div>

<div class="ax-permgrid" id="permTree">
    @forelse($permissionTree as $group)
        <section class="ax-permgroup" data-perm-group>
            <header class="ax-permgroup__head">
                <label class="ax-check"><input type="checkbox" data-perm-group-toggle><span>{{ $group['title'] }}</span></label>
                <span class="ax-small" data-perm-count></span>
            </header>
            <div class="ax-permgroup__list">
                @foreach($group['items'] as $item)
                    <div class="ax-permrow">
                        <label class="ax-check ax-permitem ax-permitem--menu" @if($locked($item['permission'])) title="{{ $lockNote }}" @endif><input type="checkbox" name="permissions[]" value="{{ $item['permission'] }}" data-perm @if($item['requires']) data-requires="{{ $item['requires'] }}" @endif @checked(in_array($item['permission'], $checked, true)) @disabled($locked($item['permission']))><span>{{ $item['label'] }}</span></label>
                        @if($item['actions'])
                            <div class="ax-permacts {{ count($item['actions']) > 3 ? 'ax-permacts--list' : '' }}" role="group" aria-label="What they can do in {{ $item['label'] }}">
                                @foreach($item['actions'] as $name => $label)
                                    <label class="ax-check ax-permitem" @if($locked($name)) title="{{ $lockNote }}" @endif><input type="checkbox" name="permissions[]" value="{{ $name }}" data-perm data-requires="{{ $item['permission'] }}" @checked(in_array($name, $checked, true)) @disabled($locked($name))><span>{{ $label }}</span></label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <x-admin.empty icon="key-round" title="No admin menus found" />
    @endforelse
</div>

<script>
(function () {
    var tree = document.getElementById('permTree');
    if (!tree) return;

    function boxes(scope) { return Array.prototype.slice.call(scope.querySelectorAll('input[data-perm]')); }

    function refresh() {
        var total = document.querySelector('[data-perm-total]');
        if (total) total.textContent = boxes(tree).filter(function (b) { return b.checked; }).length;
        tree.querySelectorAll('[data-perm-group]').forEach(function (card) {
            var list = boxes(card), on = list.filter(function (b) { return b.checked; }).length;
            var toggle = card.querySelector('[data-perm-group-toggle]');
            toggle.checked = list.length > 0 && on === list.length;
            toggle.indeterminate = on > 0 && on < list.length;
            card.querySelector('[data-perm-count]').textContent = on + ' / ' + list.length;
        });
    }

    // An action needs its menu: ticking it ticks the menu, unticking the menu unticks its actions.
    function applyRequires(changed) {
        boxes(tree).forEach(function (b) {
            if (b.disabled || b.checked === changed.checked) return;
            if (changed.checked ? b.value === changed.dataset.requires : b.dataset.requires === changed.value) {
                b.checked = changed.checked;
                applyRequires(b); // the one above / below it as well
            }
        });
    }

    tree.addEventListener('change', function (e) {
        var t = e.target;
        if (t.matches('[data-perm-group-toggle]')) {
            boxes(t.closest('[data-perm-group]')).forEach(function (b) { if (!b.disabled) b.checked = t.checked; });
        } else if (t.matches('input[data-perm]')) {
            applyRequires(t);
        }
        refresh();
    });

    document.querySelectorAll('[data-perm-all]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var on = btn.dataset.permAll === '1';
            boxes(tree).forEach(function (b) { if (!b.disabled) b.checked = on; });
            refresh();
        });
    });

    refresh();
})();
</script>
