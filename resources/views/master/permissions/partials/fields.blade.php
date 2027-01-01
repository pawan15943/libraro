{{-- Permission fields (same names as MasterController::storeOrUpdatePermission). $p = Permission or null. --}}
<x-admin.field label="Permission name" name="name" required help="What the library owner sees, e.g. “Add Expense”.">
    <input type="text" id="perm_name" name="name" maxlength="191" class="ax-input @error('name') is-invalid @enderror" value="{{ old('name', $p->name ?? '') }}" data-slug-source autocomplete="off">
</x-admin.field>
<x-admin.field label="Slug" name="slug" help="Made from the name; used as the key in code.">
    <input type="text" id="perm_slug" name="slug" class="ax-input ax-mono @error('slug') is-invalid @enderror" value="{{ old('slug', $p->slug ?? '') }}" readonly data-slug-target>
</x-admin.field>
<x-admin.field label="Category" name="permission_category_id" required>
    <select id="perm_cat" name="permission_category_id" class="ax-select @error('permission_category_id') is-invalid @enderror">
        <option value="">Choose a category</option>
        @foreach($categories as $cat)
            <option value="{{ $cat->id }}" @selected((string) old('permission_category_id', $p->permission_category_id ?? '') === (string) $cat->id)>{{ $cat->name }}</option>
        @endforeach
    </select>
</x-admin.field>
<x-admin.field label="Guard" name="guard_name" required help="Library = library panel and subscription plans.">
    <select id="perm_guard" name="guard_name" class="ax-select @error('guard_name') is-invalid @enderror">
        @foreach(['library' => 'Library (panel & plans)', 'web' => 'Web (admin panel)', 'learner' => 'Learner'] as $g => $l)
            <option value="{{ $g }}" @selected(old('guard_name', $p->guard_name ?? 'library') === $g)>{{ $l }}</option>
        @endforeach
    </select>
</x-admin.field>
<x-admin.field label="Description" name="description">
    <textarea id="perm_desc" name="description" rows="3" maxlength="255" class="ax-textarea @error('description') is-invalid @enderror" placeholder="What this permission unlocks">{{ old('description', $p->description ?? '') }}</textarea>
</x-admin.field>
<script>
(function () {
    // slug follows the name (same rule as before: lower case, spaces → dashes, other symbols dropped)
    var src = document.querySelector('[data-slug-source]'), dst = document.querySelector('[data-slug-target]');
    if (src && dst && !src.__axSlug) {
        src.__axSlug = true;
        src.addEventListener('input', function () { dst.value = src.value.toLowerCase().replace(/ /g, '-').replace(/[^\w-]+/g, ''); });
    }
})();
</script>
