<!-- resources/views/backend/pages/settings/roles/index.blade.php -->

@extends('layouts.main')
@section('title', 'Role Management')

@section('content')
    <div class="py-4">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">Role Management</h4>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#con-close-modal"
                    onclick="openCreateModal()">Create Role</button>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <table class="table table-bordered table-striped table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th width="20%">Role Name</th>
                            <th width="60%">Permissions</th>
                            <th width="20%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roles as $role)
                            <tr>
                                <td class="fw-bold">{{ ucfirst($role->name) }}</td>
                                <td>
                                    @php
                                        $rolePerms = $role->permissions->pluck('name')->toArray();
                                        $totalPerms = $permissions->count();
                                    @endphp

                                    @if (count($rolePerms) === $totalPerms)
                                        <span class="badge bg-success">All Permissions</span>
                                    @elseif (count($rolePerms) === 0)
                                        <span class="badge bg-danger">No Permissions</span>
                                    @else
                                        @foreach ($rolePerms as $perm)
                                            <span class="badge bg-primary">{{ $perm }}</span>
                                        @endforeach
                                    @endif
                                </td>
                                <td>
                                    @if ($role->name !== 'super_admin')
                                        <a href="#"
                                            class="btn btn-sm btn-primary edit-role d-inline-flex align-items-center gap-1"
                                            data-id="{{ $role->id }}">
                                            <span class="btn-text-edit">Edit</span>
                                            <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                                        </a>
                                        <form action="{{ route('backend.settings.roles.destroy', $role->id) }}"
                                            method="POST" class="d-inline delete-role-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    @else
                                        <span class="badge bg-secondary">Protected</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Responsive Modal -->
    <div id="con-close-modal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true" style="display: none;">
        <div class="modal-dialog modal-dialog-scrollable modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="roleModalLabel">Create Role</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form id="roleForm" action="{{ route('backend.settings.roles.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="_method" id="formMethod" value="POST">
                        <input type="hidden" name="id" id="roleId" value="{{ old('id') }}">

                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="roleName" class="form-label">Role Name</label>
                                    <input type="text" class="form-control" id="roleName" name="name"
                                        value="{{ old('name') }}" placeholder="Enter role name" required>
                                </div>
                            </div>
                        </div>


                        <div class="row">
                            <label class="form-label card-title">Permission List</label>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <small class="text-muted"><span id="totalSelected">0</span> of
                                    {{ $permissions->count() }} selected</small>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="toggleAll"
                                        onclick="toggleAllPermissions()">
                                    <label for="toggleAll" class="form-check-label">Select All</label>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            @foreach ($permissions->groupBy('group_name') as $groupName => $groupPermissions)
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="card mb-3">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <span
                                                class="fw-bold">{{ Str::title(str_replace('_', ' ', $groupName)) }}</span>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox"
                                                    id="toggle_{{ $groupName }}"
                                                    onclick="toggleGroupPermissions('{{ $groupName }}')">
                                                <label class="form-check-label small"
                                                    for="toggle_{{ $groupName }}">Select All</label>
                                            </div>
                                        </div>
                                        <div class="card-body p-2">
                                            <small class="text-muted d-block mb-2">
                                                <span id="groupSelected_{{ $groupName }}">0</span> of
                                                {{ $groupPermissions->count() }} selected
                                            </small>
                                            @foreach ($groupPermissions as $permission)
                                                <div class="form-check form-switch mb-1">
                                                    <input
                                                        class="form-check-input permission-checkbox-input {{ $groupName }}"
                                                        type="checkbox" name="permissions[]"
                                                        value="{{ $permission->name }}" id="perm_{{ $permission->id }}"
                                                        {{ in_array($permission->name, old('permissions', [])) ? 'checked' : '' }}>
                                                    <label class="form-check-label small"
                                                        for="perm_{{ $permission->id }}">
                                                        {{ $permission->name }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-cancel waves-effect"
                                data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary waves-effect waves-light" id="saveButton">Save
                                Role</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('css')
    <style>
        .permission-group {
            margin-bottom: 20px;
        }

        .alert {
            margin-bottom: 20px;
        }

        .card,
        .modal-content {
            border-radius: 8px;
        }

        .form-switch .form-check-input {
            width: 2em;
            height: 1em;
        }

        /* Modal responsive adjustments */
        @media (max-width: 767.98px) {
            .modal-dialog {
                margin: 0.5rem;
            }

            .modal-content {
                max-height: 90vh;
            }

            .modal-body {
                padding: 1rem !important;
            }

            .btn {
                font-size: 0.875rem;
            }
        }

        /* Fix close button color */
        .btn-close {
            color: #000 !important;
            opacity: 0.75 !important;
        }

        .btn-close:hover {
            opacity: 1 !important;
        }

        /* Ensure buttons in modal footer are styled consistently */
        .btn-cancel {
            background-color: #6c757d;
            color: #fff;
        }

        .btn-cancel:hover {
            background-color: #5a6268;
        }
    </style>
@endpush

@push('js')
    <!-- Include SweetAlert2 -->
    <script>
        // SweetAlert2 configuration
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        function openCreateModal() {
            document.getElementById('roleModalLabel').innerText = 'Create Role';
            document.getElementById('saveButton').innerText = 'Save Role';
            document.getElementById('roleForm').reset();
            document.getElementById('roleId').value = '';
            document.getElementById('formMethod').value = 'POST';
            document.getElementById('roleForm').action = '{{ route('backend.settings.roles.store') }}';
            document.querySelectorAll('.permission-checkbox-input').forEach(cb => cb.checked = false);
            document.getElementById('toggleAll').checked = false;
            document.querySelectorAll('[id^="toggle_"]').forEach(cb => cb.checked = false);
            updateAllCounts();
            $('#con-close-modal').modal('show');
        }

        document.querySelectorAll('.edit-role').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const roleId = this.getAttribute('data-id');
                const btnText = this.querySelector('.btn-text-edit');
                const spinner = this.querySelector('.spinner-border');

                btnText.classList.add('d-none');
                spinner.classList.remove('d-none');

                fetchRoleData(roleId, () => {
                    btnText.classList.remove('d-none');
                    spinner.classList.add('d-none');
                    $('#con-close-modal').modal('show');
                });
            });
        });

        // Handle delete with SweetAlert2
        document.querySelectorAll('.delete-role-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'Do you want to delete this role?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        this.submit();
                    }
                });
            });
        });

        function fetchRoleData(roleId, callback) {
            fetch(`/admin/settings/roles/get-role/${roleId}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(res => {
                    console.log(res);

                    if (!res.success) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to load role data.',
                        });
                        callback();
                        return;
                    }

                    // Safe DOM element selection
                    const roleLabel = document.getElementById('roleModalLabel');
                    const saveBtn = document.getElementById('saveButton');
                    const roleIdInput = document.getElementById('roleId');
                    const roleNameInput = document.getElementById('roleName');
                    const formMethod = document.getElementById('formMethod');
                    const roleForm = document.getElementById('roleForm');

                    if (!roleLabel || !saveBtn || !roleIdInput || !roleNameInput || !formMethod || !roleForm) {
                        console.error('Modal DOM elements not found!');
                        callback();
                        return;
                    }

                    // Set modal for editing
                    roleLabel.innerText = 'Edit Role';
                    saveBtn.innerText = 'Update Role';
                    roleIdInput.value = res.role.id;
                    roleNameInput.value = res.role.name;
                    formMethod.value = 'PUT';
                    roleForm.action = `/admin/settings/roles/${res.role.id}`;

                    // Update permissions checkboxes
                    document.querySelectorAll('.permission-checkbox-input').forEach(cb => {
                        cb.checked = res.role.permissions.includes(cb.value);
                    });

                    // Update group toggle states
                    document.querySelectorAll('[id^="toggle_"]').forEach(toggle => {
                        const groupName = toggle.id.replace('toggle_', '');
                        const groupCheckboxes = document.querySelectorAll(`.${groupName}`);
                        toggle.checked = Array.from(groupCheckboxes).every(cb => cb.checked);
                    });

                    // Update counts
                    if (typeof updateAllCounts === 'function') updateAllCounts();
                    if (typeof updateToggleAllState === 'function') updateToggleAllState();

                    // Show modal safely
                    if (typeof $ !== 'undefined' && $('#con-close-modal').length) {
                        $('#con-close-modal').modal('show');
                    }

                    callback();
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while fetching role data.',
                    });
                    callback();
                });
        }


        function toggleAllPermissions() {
            const allChecked = document.getElementById('toggleAll').checked;
            document.querySelectorAll('.permission-checkbox-input').forEach(cb => cb.checked = allChecked);
            document.querySelectorAll('[id^="toggle_"]').forEach(cb => cb.checked = allChecked);
            updateAllCounts();
        }

        function toggleGroupPermissions(group) {
            const toggleGroup = document.getElementById(`toggle_${group}`);
            const allChecked = toggleGroup.checked;
            document.querySelectorAll(`.${group}`).forEach(cb => cb.checked = allChecked);
            updateGroupCount(group);
            updateToggleAllState();
            updateTotalCount();
        }

        function updateToggleAllState() {
            const total = document.querySelectorAll('.permission-checkbox-input').length;
            const checked = document.querySelectorAll('.permission-checkbox-input:checked').length;
            document.getElementById('toggleAll').checked = total === checked;
        }

        function updateTotalCount() {
            const checked = document.querySelectorAll('.permission-checkbox-input:checked').length;
            document.getElementById('totalSelected').innerText = checked;
        }

        function updateGroupCount(group) {
            const checked = document.querySelectorAll(`.${group}:checked`).length;
            document.getElementById(`groupSelected_${group}`).innerText = checked;
        }

        function updateAllCounts() {
            updateTotalCount();
            @foreach ($permissions->groupBy('group_name') as $groupName => $groupPermissions)
                updateGroupCount('{{ $groupName }}');
            @endforeach
        }

        document.querySelectorAll('.permission-checkbox-input').forEach(cb => {
            cb.addEventListener('change', function() {
                const group = this.classList[1];
                const groupCheckboxes = document.querySelectorAll(`.${group}`);
                document.getElementById(`toggle_${group}`).checked =
                    groupCheckboxes.length === document.querySelectorAll(`.${group}:checked`).length;
                updateGroupCount(group);
                updateToggleAllState();
                updateTotalCount();
            });
        });

        // Auto open modal if errors
        @if ($errors->any())
            $(document).ready(function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    html: `<ul>${@foreach ($errors->all() as $error)
                        '<li>{{ $error }}</li>'
                    @endforeach}</ul>`,
                }).then(() => {
                    $('#con-close-modal').modal('show');
                });
            });
        @endif
    </script>
@endpush
