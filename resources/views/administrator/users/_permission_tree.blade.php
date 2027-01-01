{{--
    Admin menu permission tree (Add/Edit User and Role forms).
    Needs: $permissionTree (AdminAccessService::permissionTree()), $checked (array of permission names).
--}}
<div class="ax-permbar">
    <span class="ax-small" style="flex:1"><b data-perm-total>0</b> selected</span>
    <x-admin.button variant="ghost" size="sm" data-perm-all="1">Select all</x-admin.button>
    <x-admin.button variant="ghost" size="sm" data-perm-all="0">Clear</x-admin.button>
</div>

<div class="ax-permgrid" id="permTree">
    @forelse($permissionTree as $gi => $group)
        @php
            $main = collect($group['items'])->whereNull('requires');
            $actions = collect($group['items'])->whereNotNull('requires');
        @endphp
        <section class="ax-permgroup" data-perm-group>
            <header class="ax-permgroup__head">
                <label class="ax-check"><input type="checkbox" data-perm-group-toggle><span>{{ $group['title'] }}</span></label>
                <span class="ax-small" data-perm-count></span>
            </header>
            <div class="ax-permgroup__list" style="max-height:none">
                @foreach($main as $item)
                    <label class="ax-check ax-permitem"><input type="checkbox" name="permissions[]" value="{{ $item['permission'] }}" data-perm @checked(in_array($item['permission'], $checked, true))><span>{{ $item['label'] }}</span></label>
                @endforeach
                @if($actions->count())
                    <p class="ax-caption" style="margin:8px 0 4px">Actions</p>
                    @foreach($actions as $item)
                        <label class="ax-check ax-permitem"><input type="checkbox" name="permissions[]" value="{{ $item['permission'] }}" data-perm data-requires="{{ $item['requires'] }}" @checked(in_array($item['permission'], $checked, true))><span>{{ $item['label'] }}</span></label>
                    @endforeach
                @endif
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

    // An action needs its module's view permission: ticking it ticks that one; unticking
    // the view permission unticks its actions.
    function applyRequires(changed) {
        if (changed.checked && changed.dataset.requires) {
            boxes(tree).forEach(function (b) { if (b.value === changed.dataset.requires) b.checked = true; });
        }
        if (!changed.checked) {
            boxes(tree).forEach(function (b) { if (b.dataset.requires === changed.value) b.checked = false; });
        }
    }

    tree.addEventListener('change', function (e) {
        var t = e.target;
        if (t.matches('[data-perm-group-toggle]')) {
            boxes(t.closest('[data-perm-group]')).forEach(function (b) { b.checked = t.checked; });
        } else if (t.matches('input[data-perm]')) {
            applyRequires(t);
        }
        refresh();
    });

    document.querySelectorAll('[data-perm-all]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var on = btn.dataset.permAll === '1';
            boxes(tree).forEach(function (b) { b.checked = on; });
            refresh();
        });
    });

    // Used by the user form when a role template is picked.
    window.libraroSetPermissions = function (names) {
        boxes(tree).forEach(function (b) { b.checked = names.indexOf(b.value) !== -1; });
        refresh();
    };

    refresh();
})();
</script>
