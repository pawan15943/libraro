{{-- Category fields (MasterController::storeOrUpdateCategory). $category = PermissionCategory or null. --}}
<x-admin.field label="Category name" name="name" required help="Must be unique, e.g. “Reports”.">
    <input type="text" id="cat_name" name="name" maxlength="191" class="ax-input @error('name') is-invalid @enderror" value="{{ old('name', $category->name ?? '') }}" autocomplete="off">
</x-admin.field>
