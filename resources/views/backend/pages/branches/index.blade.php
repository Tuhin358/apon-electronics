@extends('layouts.main')
@section('title', 'Branches')

@section('content')
    <div class=" py-4">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">Branches</h4>
                <button class="btn btn-primary btn-sm" onclick="openBranchModal()">Add Branch</button>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Primary</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="branchTableBody">
                        @foreach ($branches as $branch)
                            <tr data-id="{{ $branch->id }}">
                                <td>{{ $branch->name }}</td>
                                <td>{{ $branch->code }}</td>
                                <td>{{ $branch->phone }}</td>
                                <td>{{ $branch->address }}</td>
                                <td>
                                    @if ($branch->is_primary)
                                        <span class="badge bg-success">Primary</span>
                                    @else
                                        <span class="badge bg-secondary">Normal</span>
                                    @endif
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-info edit-branch" data-id="{{ $branch->id }}">

                                        <i class="ti ti-edit"></i></button>
                                    @if (!$branch->is_primary)
                                        <button class="btn btn-sm btn-danger delete-branch" data-id="{{ $branch->id }}">
                                            <i class="ti ti-trash"></i>
                                        </button>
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

    <!-- Branch Modal -->
    <div class="modal fade" id="branchModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="branchModalLabel">Add Branch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="branchForm">
                        @csrf
                        <input type="hidden" name="_method" id="formMethod" value="POST">
                        <input type="hidden" id="branchId">
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Code</label>
                            <input type="text" id="code" name="code" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" id="phone" name="phone" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea id="address" name="address" class="form-control"></textarea>
                        </div>
                        <div class="text-end">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary" id="saveBranchBtn">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        function openBranchModal() {
            document.getElementById('branchModalLabel').innerText = 'Add Branch';
            document.getElementById('saveBranchBtn').innerText = 'Save Branch';
            document.getElementById('formMethod').value = 'POST';
            document.getElementById('branchId').value = '';
            document.getElementById('branchForm').reset();
            new bootstrap.Modal(document.getElementById('branchModal')).show();
        }

        // Save & Update
        document.getElementById('branchForm').addEventListener('submit', function(e) {
            e.preventDefault();
            let id = document.getElementById('branchId').value;
            let url = id ? `/admin/branches/${id}` : `/admin/branches`;
            let method = id ? 'PUT' : 'POST';

            fetch(url, {
                    method: method,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        name: document.getElementById('name').value,
                        code: document.getElementById('code').value,
                        phone: document.getElementById('phone').value,
                        address: document.getElementById('address').value
                    })
                }).then(res => res.json())
                .then(res => {
                    if (res.success) {
                        location.reload();
                    } else {
                        Swal.fire('Error', res.message || 'Something went wrong', 'error');
                    }
                })
        });

        // Edit
        document.querySelectorAll('.edit-branch').forEach(btn => {
            btn.addEventListener('click', function() {
                fetch(`/admin/branches/${this.dataset.id}`)
                    .then(res => res.json())
                    .then(res => {
                        if (res.success) {
                            const b = res.branch;
                            document.getElementById('branchModalLabel').innerText = 'Edit Branch';
                            document.getElementById('saveBranchBtn').innerText = 'Update Branch';
                            document.getElementById('formMethod').value = 'PUT';
                            document.getElementById('branchId').value = b.id;
                            document.getElementById('name').value = b.name;
                            document.getElementById('code').value = b.code || '';
                            document.getElementById('phone').value = b.phone || '';
                            document.getElementById('address').value = b.address || '';
                            new bootstrap.Modal(document.getElementById('branchModal')).show();
                        }
                    });
            });
        });

        // Delete
        document.querySelectorAll('.delete-branch').forEach(btn => {
            btn.addEventListener('click', function() {
                let id = this.dataset.id;
                Swal.fire({
                    title: 'Are you sure?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete!'
                }).then(result => {
                    if (result.isConfirmed) {
                        fetch(`/admin/branches/${id}`, {
                                method: 'DELETE',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector(
                                        'input[name="_token"]').value
                                }
                            }).then(res => res.json())
                            .then(res => {
                                if (res.success) {
                                    location.reload();
                                } else {
                                    Swal.fire('Error', res.message || 'Something went wrong',
                                        'error');
                                }
                            });
                    }
                });
            });
        });
    </script>
@endpush
