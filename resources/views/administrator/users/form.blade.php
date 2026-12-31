@extends('layouts.admin')

@section('content')

<style>
    .form-card {
        background: #ffffff !important;
        border-radius: 16px !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 4px 20px rgba(24, 34, 95, 0.05) !important;
        overflow: hidden !important;
    }

    .form-card-header {
        background: #18225f !important;
        color: #ffffff !important;
        padding: 1rem 1.5rem !important;
        font-family: "Outfit", sans-serif !important;
        font-weight: 700 !important;
        font-size: 1.05rem !important;
    }

    .form-label {
        font-family: "Outfit", sans-serif !important;
        font-weight: 700 !important;
        color: #334155 !important;
        font-size: 0.83rem !important;
        margin-bottom: 0.35rem !important;
    }

    .form-control, .form-select {
        font-family: "Mulish", sans-serif !important;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        padding: 0.6rem 0.9rem !important;
        font-size: 0.9rem !important;
    }

    .form-control:focus, .form-select:focus {
        border-color: #34939F !important;
        box-shadow: 0 0 0 0.25rem rgba(52, 147, 159, 0.18) !important;
    }

    .permission-group-card {
        border: 1px solid #e2e8f0 !important;
        border-radius: 12px !important;
        background: #f8fafc !important;
        margin-bottom: 1rem !important;
        padding: 1rem !important;
    }

    .permission-group-title {
        font-family: "Outfit", sans-serif !important;
        font-weight: 700 !important;
        color: #18225f !important;
        font-size: 0.92rem !important;
        text-transform: capitalize !important;
        border-bottom: 1px solid #cbd5e1 !important;
        padding-bottom: 0.4rem !important;
        margin-bottom: 0.65rem !important;
    }
</style>

<div class="container-fluid px-0 py-2">
    <!-- Top Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0" style="color: #18225f; font-family: 'Outfit', sans-serif;">
            {{ $user ? 'Edit Admin User Account' : 'Add New Admin User Account' }}
        </h4>
        <a href="{{ route('admin.users') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Users List
        </a>
    </div>

    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="form-card">
                <div class="form-card-header d-flex align-items-center justify-content-between">
                    <span><i class="fa-solid fa-user-gear me-2"></i> Admin User Setup & Direct Menu Access</span>
                </div>
                <div class="p-4">
                    @if($errors->has('error'))
                        <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first('error') }}</div>
                    @endif
                    <form action="{{ route('admin.users.store', $user->id ?? null) }}" method="POST" autocomplete="off">
                        @csrf

                        <div class="row g-3 mb-4">
                            <!-- Full Name -->
                            <div class="col-md-6">
                                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input 
                                    type="text" 
                                    id="name" 
                                    name="name" 
                                    class="form-control @error('name') is-invalid @enderror" 
                                    value="{{ old('name', $user->name ?? '') }}" 
                                    placeholder="Enter full name..." required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Email Address -->
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email" 
                                    class="form-control @error('email') is-invalid @enderror" 
                                    value="{{ old('email', $user->email ?? '') }}" 
                                    placeholder="name@example.com" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <!-- Password -->
                            <div class="col-md-6">
                                <label for="password" class="form-label">
                                    Password {!! $user ? '<span class="text-muted fw-normal">(leave blank to keep the current one)</span>' : '<span class="text-danger">*</span>' !!}
                                </label>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    placeholder="{{ $user ? '••••••••' : 'At least 6 characters' }}"
                                    autocomplete="new-password"
                                    {{ $user ? '' : 'required' }}>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Status -->
                            <div class="col-md-6">
                                <label for="status" class="form-label">Status</label>
                                <select name="status" id="status" class="form-select" {{ $isSelf ? 'disabled' : '' }}>
                                    <option value="1" {{ (string) old('status', $user->status ?? 1) === '1' ? 'selected' : '' }}>Active – can log in</option>
                                    <option value="0" {{ (string) old('status', $user->status ?? 1) === '0' ? 'selected' : '' }}>Inactive – cannot log in</option>
                                </select>
                                @if($isSelf)
                                    <small class="text-muted">You cannot deactivate your own account.</small>
                                @endif
                            </div>
                        </div>

                        <div class="row g-3 mb-2">
                            <!-- Role (template) -->
                            <div class="col-md-6">
                                <label for="role" class="form-label">Role</label>
                                <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" {{ $isSelf ? 'disabled' : '' }}>
                                    <option value="">-- No role --</option>
                                    @foreach($roles as $r)
                                        <option value="{{ $r->name }}" {{ (old('role', $userRole ?? '') == $r->name) ? 'selected' : '' }}>
                                            {{ $r->name === 'superadmin' ? 'Super Admin (full access)' : $r->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('role')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted d-block mt-1">
                                    @if($isSelf)
                                        You cannot change your own role.
                                    @else
                                        Picking a role ticks its menus below. You can still tick or untick any menu.
                                    @endif
                                </small>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div id="superadminNote" class="alert alert-info d-none">
                            <i class="fa-solid fa-shield-halved me-1"></i> Super Admin can open every admin page. No menu selection is needed.
                        </div>

                        <div id="permSection">
                            <h5 class="fw-bold mb-1" style="color: #18225f; font-family: 'Outfit', sans-serif;">
                                <i class="fa-solid fa-key me-2" style="color: #34939F;"></i> Menu Access
                            </h5>
                            <p class="text-muted small mb-3">This user will see only the ticked menus in the sidebar and can open only those pages.</p>

                            @error('permissions')
                                <div class="alert alert-danger py-2"><i class="fa-solid fa-circle-exclamation me-1"></i> {{ $message }}</div>
                            @enderror

                            @include('administrator.users._permission_tree', ['checked' => old('permissions', $userPermissions ?? [])])
                        </div>

                        <script>
                        (function () {
                            var templates = @json($roleTemplates);
                            var role = document.getElementById('role');
                            var note = document.getElementById('superadminNote');
                            var section = document.getElementById('permSection');

                            function showForRole() {
                                var isSuper = role.value === 'superadmin';
                                note.classList.toggle('d-none', !isSuper);
                                section.classList.toggle('d-none', isSuper);
                            }

                            role.addEventListener('change', function () {
                                if (templates[role.value] && window.libraroSetPermissions) {
                                    window.libraroSetPermissions(templates[role.value]);
                                }
                                showForRole();
                            });
                            showForRole();
                        })();
                        </script>

                        <hr class="my-4">

                        <!-- Submit Buttons -->
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.users') }}" class="btn btn-outline-secondary px-4 py-2 rounded-pill fw-bold font-outfit">Cancel</a>
                            <button type="submit" class="btn btn-primary button px-4 py-2 rounded-pill fw-bold font-outfit">
                                <i class="fa-solid fa-save me-1"></i> {{ $user ? 'Update Admin Account & Access' : 'Create Admin Account' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
