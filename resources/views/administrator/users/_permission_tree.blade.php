{{--
    Admin menu permission tree (Add/Edit User and Role forms).
    Needs: $permissionTree (AdminAccessService::permissionTree()), $checked (array of permission names).
--}}
<style>
    .perm-card { border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; padding: 14px 16px; height: 100%; }
    .perm-card__head { display: flex; align-items: center; justify-content: space-between; gap: 8px; border-bottom: 1px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 10px; }
    .perm-card__head label { font-family: "Outfit", sans-serif; font-weight: 700; color: #18225f; font-size: .95rem; margin: 0; cursor: pointer; }
    .perm-card__head i { color: #34939F; width: 18px; text-align: center; }
    .perm-card__count { font-size: .75rem; font-weight: 700; color: #64748b; white-space: nowrap; }
    .perm-card .form-check { margin-bottom: 6px; }
    .perm-card .form-check-label { font-size: .88rem; font-weight: 600; color: #1e293b; cursor: pointer; }
    .perm-card .perm-sub { font-size: .72rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #64748b; margin: 10px 0 6px; }
    .perm-tools { display: flex; gap: 8px; flex-wrap: wrap; }
    #permTree .form-check-input { border: 1.5px solid #94a3b8; opacity: 1; }
    #permTree .form-check-input:checked,
    #permTree .form-check-input:indeterminate { background-color: #34939F !important; border-color: #34939F !important; }
    #permTree .form-check-input:focus { box-shadow: 0 0 0 .2rem rgba(52, 147, 159, .2); }
</style>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="perm-tools">
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-perm-all="1">Select all</button>
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-perm-all="0">Clear all</button>
    </div>
</div>

<div class="row g-3" id="permTree">
    @forelse($permissionTree as $gi => $group)
        @php
            $main = collect($group['items'])->whereNull('requires');
            $actions = collect($group['items'])->whereNotNull('requires');
        @endphp
        <div class="col-md-6 col-xl-4">
            <div class="perm-card" data-perm-group>
                <div class="perm-card__head">
                    <div class="form-check m-0">
                        <input class="form-check-input" type="checkbox" id="perm_group_{{ $gi }}" data-perm-group-toggle>
                        <label for="perm_group_{{ $gi }}"><i class="{{ $group['icon'] ?: 'fa-solid fa-folder' }} me-1"></i> {{ $group['title'] }}</label>
                    </div>
                    <span class="perm-card__count" data-perm-count></span>
                </div>

                @foreach($main as $item)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $item['permission'] }}"
                               id="perm_{{ $gi }}_{{ $loop->index }}" data-perm
                               {{ in_array($item['permission'], $checked, true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="perm_{{ $gi }}_{{ $loop->index }}">{{ $item['label'] }}</label>
                    </div>
                @endforeach

                @if($actions->count())
                    <div class="perm-sub">Actions</div>
                    @foreach($actions as $item)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $item['permission'] }}"
                                   id="perm_{{ $gi }}_a{{ $loop->index }}" data-perm data-requires="{{ $item['requires'] }}"
                                   {{ in_array($item['permission'], $checked, true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="perm_{{ $gi }}_a{{ $loop->index }}">{{ $item['label'] }}</label>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    @empty
        <div class="col-12 text-center text-muted py-4">No admin menus found.</div>
    @endforelse
</div>

<script>
(function () {
    var tree = document.getElementById('permTree');
    if (!tree) return;

    function boxes(scope) { return Array.prototype.slice.call(scope.querySelectorAll('input[data-perm]')); }

    function refresh() {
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
