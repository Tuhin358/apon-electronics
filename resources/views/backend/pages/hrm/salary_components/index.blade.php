{{-- resources/views/backend/pages/hrm/salary_components/index.blade.php --}}

@extends('layouts.main')

@section('title', 'Salary Components')

@section('content')
    <div class="mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Salary Component List (Earning/Deduction)</h5>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                            data-bs-target="#createComponentModal">
                            <i class="fas fa-plus"></i> Add New Component
                        </button>
                    </div>

                    <div class="card-body">
                        <p class="text-muted">Drag & Drop rows directly in this table to reorder salary components.</p>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 70px;">#</th>
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th style="width: 180px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="sortable-component-list">
                                    @forelse ($components as $component)
                                        <tr data-id="{{ $component->id }}" style="cursor: grab;">
                                            <td>
                                                <i class="fas fa-grip-vertical handle-icon me-2 text-muted"></i>
                                                {{ $loop->iteration }}
                                            </td>
                                            <td>{{ $component->name }}</td>
                                            <td>
                                                <span
                                                    class="badge bg-{{ $component->type == 'earning' ? 'success' : 'danger' }}">
                                                    {{ Str::title($component->type) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge bg-{{ $component->status == 'active' ? 'primary' : 'secondary' }}">
                                                    {{ Str::title($component->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-info edit-btn"
                                                    data-bs-toggle="modal" data-bs-target="#editComponentModal"
                                                    data-component-data="{{ json_encode($component) }}">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>

                                                <form
                                                    action="{{ route('admin.hrm.salary-components.destroy', $component->id) }}"
                                                    method="POST" class="d-inline"
                                                    onsubmit="return confirm('Are you sure you want to delete {{ $component->name }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No salary components found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== CREATE MODAL ==================== --}}
    <div class="modal fade" id="createComponentModal" tabindex="-1" aria-labelledby="createComponentModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Component</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('admin.hrm.salary-components.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Component Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required value="{{ old('name') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Type <span class="text-danger">*</span></label>
                            <select class="form-select" name="type" required>
                                <option value="">Select Type</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type }}" {{ old('type') == $type ? 'selected' : '' }}>
                                        {{ Str::title($type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description">{{ old('description') }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Component</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ==================== EDIT MODAL ==================== --}}
    <div class="modal fade" id="editComponentModal" tabindex="-1" aria-labelledby="editComponentModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Salary Component</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editComponentForm" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="edit_component_id_hidden" name="id">

                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Component Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="edit_type" name="type" required>
                                @foreach ($types as $type)
                                    <option value="{{ $type }}">{{ Str::title($type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="edit_status" name="status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" id="edit_description" name="description"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-warning">Update Component</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // ===== 1. Edit Modal Population =====
            const editModal = document.getElementById('editComponentModal');
            const editForm = document.getElementById('editComponentForm');
            const routeTemplate = "{{ route('admin.hrm.salary-components.update', ':id') }}";

            editModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const component = JSON.parse(button.getAttribute('data-component-data'));

                editForm.action = routeTemplate.replace(':id', component.id);
                document.getElementById('edit_component_id_hidden').value = component.id;
                document.getElementById('edit_name').value = component.name;
                document.getElementById('edit_type').value = component.type;
                document.getElementById('edit_status').value = component.status;
                document.getElementById('edit_description').value = component.description || '';
            });

            // ===== 2. Drag-and-Drop Table Sorting =====
            const sortableList = document.getElementById('sortable-component-list');

            if (sortableList) {
                new Sortable(sortableList, {
                    animation: 150,
                    handle: 'tr', // পুরো row drag করা যাবে
                    ghostClass: 'bg-light',
                    onEnd: function() {
                        const newOrder = [];
                        sortableList.querySelectorAll('tr').forEach((row, index) => {
                            newOrder.push({
                                id: row.dataset.id,
                                sort_order: index + 1
                            });
                            row.querySelector('td:first-child').innerHTML =
                                `<i class="fas fa-grip-vertical handle-icon me-2 text-muted"></i> ${index + 1}`;
                        });
                        updateSortOrder(newOrder);
                    }
                });
            }

            function updateSortOrder(orderArray) {
                const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                fetch("{{ route('admin.hrm.salary-components.update-order') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf
                        },
                        body: JSON.stringify({
                            order: orderArray
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            console.log('✅ Order updated successfully');
                        } else {
                            console.error('❌ Error updating order:', data.message);
                        }
                    })
                    .catch(err => {
                        console.error('AJAX Error:', err);
                    });
            }

        });
    </script>
@endpush
