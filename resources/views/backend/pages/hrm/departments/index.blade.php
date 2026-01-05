{{-- resources/views/backend/pages/hrm/departments/index.blade.php --}}

@extends('layouts.main')

@section('title', 'Department Management')

@section('content')
<div class="mt-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Department List</h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createDepartmentModal">
                        <i class="fas fa-plus"></i> Add New Department
                    </button>
                </div>

                <div class="card-body">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width: 10px">ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th style="width: 150px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($departments as $dept)
                            <tr>
                                <td>{{ $dept->id }}</td>
                                <td>{{ $dept->name }}</td>
                                <td>{{ $dept->description ?? '—' }}</td>
                                <td>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-info edit-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editDepartmentModal"
                                        data-id="{{ $dept->id }}"
                                        data-name="{{ $dept->name }}"
                                        data-description="{{ $dept->description }}"
                                    >
                                        Edit
                                    </button>

                                    <form action="{{ route('admin.hrm.departments.destroy', $dept->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete {{ $dept->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center">No departments found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="createDepartmentModal" tabindex="-1" aria-labelledby="createDepartmentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createDepartmentModalLabel">Create New Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.hrm.departments.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="create_name" class="form-label">Department Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="create_name" name="name" required value="{{ old('name') }}">
                        @error('name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="create_description" class="form-label">Description (Optional)</label>
                        <textarea class="form-control" id="create_description" name="description" rows="3">{{ old('description') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editDepartmentModal" tabindex="-1" aria-labelledby="editDepartmentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editDepartmentModalLabel">Edit Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editDepartmentForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Department Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description (Optional)</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-warning">Update Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const editModal = document.getElementById('editDepartmentModal');
        const editDepartmentForm = document.getElementById('editDepartmentForm');

        editModal.addEventListener('show.bs.modal', function (event) {
            // Button that triggered the modal
            const button = event.relatedTarget;

            // Extract info from data-* attributes
            const id = button.getAttribute('data-id');
            const name = button.getAttribute('data-name');
            const description = button.getAttribute('data-description');

            // Update the modal's content and form action
            const modalTitle = editModal.querySelector('.modal-title');
            const route = "{{ route('admin.hrm.departments.update', ':id') }}";

            modalTitle.textContent = 'Edit Department: ' + name;
            editDepartmentForm.action = route.replace(':id', id);

            editModal.querySelector('#edit_name').value = name;
            editModal.querySelector('#edit_description').value = description;
        });

        // Optional: If validation fails on 'create' (unique constraint, etc.), show the modal again.
        @if ($errors->has('name') && old('name') && !old('_method'))
            var createModal = new bootstrap.Modal(document.getElementById('createDepartmentModal'));
            createModal.show();
        @endif
    });
</script>
@endpush
@endsection
