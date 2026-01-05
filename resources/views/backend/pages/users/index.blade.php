@extends('layouts.main')
@section('title', 'User Management')

@section('content')
    <div class="py-4">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">User Management</h4>
                <button class="btn btn-primary btn-sm" onclick="openCreateModal()">Create User</button>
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
                            <th>Name</th>
                            <th>Email</th>
                            <th>Roles</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    @forelse($user->roles as $role)
                                        <span class="badge bg-primary">{{ $role->name }}</span>
                                    @empty
                                        <span class="badge bg-danger">No Roles</span>
                                    @endforelse
                                </td>
                                <td>
                                    <span
                                        class="badge bg-{{ $user->status === 'active' ? 'success' : ($user->status === 'inactive' ? 'warning' : ($user->status === 'pending' ? 'info' : 'danger')) }}">
                                        {{ ucfirst($user->status) }}
                                    </span>
                                </td>
                                <td>

                                    @if (!$user->hasRole('super_admin'))
                                        <a href="#" class="btn btn-sm btn-info edit-user"
                                            data-id="{{ $user->id }}">
                                            <i class="ti ti-edit"></i>
                                        </a>

                                        <form action="{{ route('backend.users.destroy', $user->id) }}" method="POST"
                                            class="d-inline delete-user-form">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-danger">
                                                <i class="ti ti-trash"></i>
                                            </button>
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

    <!-- Modal -->
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="userModalLabel">Create User</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="userForm" method="POST" action="{{ route('backend.users.store') }}">
                        @csrf
                        <input type="hidden" id="formMethod" name="_method" value="POST">
                        <input type="hidden" id="userId" name="id">

                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Name</label>
                                <input type="text" id="name" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" id="email" name="email" class="form-control" required>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-6">
                                <label class="form-label">Username</label>
                                <input type="text" id="username" name="username" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" id="phone" name="phone" class="form-control">
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-6">
                                <label class="form-label">Password</label>
                                <input type="password" id="password" name="password" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" id="password_confirmation" name="password_confirmation"
                                    class="form-control">
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-6">
                                <label class="form-label">Gender</label>
                                <select id="gender" name="gender" class="form-control">
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">DOB</label>
                                <input type="date" id="dob" name="dob" class="form-control">
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-12">
                                <label class="form-label">Bio</label>
                                <textarea id="bio" name="bio" class="form-control"></textarea>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-6">
                                <label class="form-label">Language</label>
                                <input type="text" id="language" name="language" class="form-control"
                                    value="en">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Timezone</label>
                                <input type="text" id="timezone" name="timezone" class="form-control">
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-12">
                                <label class="form-label">Roles</label>
                                <div id="rolesCheckboxes" class="d-flex flex-wrap gap-2">
                                    @foreach ($roles as $role)
                                        <div class="form-check">
                                            <input class="form-check-input role-checkbox" type="checkbox" name="roles[]"
                                                id="role_{{ $role->id }}" value="{{ $role->name }}">
                                            <label class="form-check-label"
                                                for="role_{{ $role->id }}">{{ $role->name }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                        </div>
                        <div class="row mt-2">
                            <div class="col-12">
                                <label class="form-label">Status</label>
                                <select id="user_status" name="status" class="form-control" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="pending">Pending</option>
                                    <option value="banned">Banned</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-3 text-end">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary" id="saveButton">Save User</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection


@push('css')
    <style>
        .alert {
            margin-bottom: 20px;
        }

        .card,
        .modal-content {
            border-radius: 8px;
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

        .btn-cancel {
            background-color: #6c757d;
            color: #fff;
        }

        .btn-cancel:hover {
            background-color: #5a6268;
        }

        /* Style for multiple select */
        select[multiple] {
            width: 100%;
            height: 150px;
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
            document.getElementById('userModalLabel').innerText = 'Create User';
            document.getElementById('saveButton').innerText = 'Save User';
            document.getElementById('userForm').reset();
            document.getElementById('userId').value = '';
            document.getElementById('formMethod').value = 'POST';
            document.getElementById('userForm').action = '{{ route('backend.users.store') }}';


            const roleCheckboxes = document.querySelectorAll('.role-checkbox');
            roleCheckboxes.forEach(cb => {
                cb.checked = false // res.roles should be array of role NAMES
            });

            new bootstrap.Modal(document.getElementById('userModal')).show();
        }

        document.querySelectorAll('.edit-user').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const userId = this.dataset.id;
                fetchUserData(userId);
            });
        });

        function fetchUserData(userId) {
            fetch(`{{ url('admin/users') }}/${userId}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        const u = res.user;
                        document.getElementById('userModalLabel').innerText = 'Edit User';
                        document.getElementById('saveButton').innerText = 'Update User';
                        document.getElementById('userId').value = u.id;
                        document.getElementById('name').value = u.name;
                        document.getElementById('email').value = u.email;
                        document.getElementById('username').value = u.username || '';
                        document.getElementById('phone').value = u.phone || '';
                        document.getElementById('gender').value = u.gender || '';
                        document.getElementById('dob').value = u.dob || '';
                        document.getElementById('bio').value = u.bio || '';
                        document.getElementById('language').value = u.language || 'en';
                        document.getElementById('timezone').value = u.timezone || '';
                        document.getElementById('user_status').value = u.status;


                        // Roles
                        const roleCheckboxes = document.querySelectorAll('.role-checkbox');
                        roleCheckboxes.forEach(cb => {
                            cb.checked = res.roles.includes(cb
                                .value); // res.roles should be array of role NAMES
                        });

                        document.getElementById('formMethod').value = 'PUT';
                        document.getElementById('userForm').action = `{{ url('admin/users') }}/${u.id}`;
                        new bootstrap.Modal(document.getElementById('userModal')).show();
                    } else {
                        Swal.fire('Error', 'Failed to load user data', 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire('Error', 'Something went wrong', 'error');
                });
        }

        // Delete confirmation
        document.querySelectorAll('.delete-user-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Are you sure?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete!'
                }).then(result => {
                    if (result.isConfirmed) form.submit();
                });
            });
        });
    </script>
@endpush
