@extends('layouts.main')
@section('title', 'Units of Measure')

@section('content')
    <div class="mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3>Units of Measure</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uomModal"
                    onclick="openCreateModal()">Add
                    UOM</button>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Short Code</th>
                            <th>Type</th>
                            <th>Parent</th>
                            <th>Conversion Factor</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="uom-list">
                        @foreach ($uoms as $uom)
                            <tr data-id="{{ $uom->id }}">
                                <td>{{ $uom->name }}</td>
                                <td>{{ $uom->short_code }}</td>
                                <td>{{ $uom->uomType ? $uom->uomType->name : 'None' }}</td>
                                <td>{{ $uom->parent ? $uom->parent->name : 'None' }}</td>
                                <td>{{ $uom->conversion_factor }}</td>
                                <td>{{ $uom->status ? 'Active' : 'Inactive' }}</td>
                                <td>
                                    <button class="btn btn-sm btn-warning"
                                        onclick="openEditModal({{ $uom->id }})">Edit</button>
                                    <button class="btn btn-sm btn-danger"
                                        onclick="deleteUom({{ $uom->id }})">Delete</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- UOM Modal -->
    <div class="modal fade" id="uomModal" tabindex="-1" aria-labelledby="uomModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="uomModalLabel">Add UOM</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="uomForm">
                        @csrf
                        <input type="hidden" name="id" id="uom_id">
                        <div class="mb-3">
                            <label for="name" class="form-label">UOM Name</label>
                            <input type="text" name="name" id="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="short_code" class="form-label">Short Code</label>
                            <input type="text" name="short_code" id="short_code" class="form-control" maxlength="10"
                                required>
                        </div>
                        <div class="mb-3">
                            <label for="uom_type_id" class="form-label">UOM Type</label>
                            <select name="uom_type_id" id="uom_type_id" class="form-select">
                                <option value="">None</option>
                                @foreach ($uomTypes as $uomType)
                                    <option value="{{ $uomType->id }}">{{ $uomType->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="parent_id" class="form-label">Parent UOM</label>
                            <select name="parent_id" id="parent_id" class="form-select">
                                <option value="">None</option>
                                @foreach ($uoms as $uom)
                                    <option value="{{ $uom->id }}">{{ $uom->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="conversion_factor" class="form-label">Conversion Factor</label>
                            <input type="number" name="conversion_factor" id="conversion_factor" class="form-control"
                                step="0.000001" min="0" value="1" required>
                        </div>
                        <div class="mb-3">
                            <label for="uom_status" class="form-label">Status</label>
                            <select name="status" id="uom_status" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        // Open create modal
        function openCreateModal() {
            $('#uomModalLabel').text('Add UOM');
            $('#uomForm')[0].reset();
            $('#uom_id').val('');
            $('#uom_status').val('1');
            $('#conversion_factor').val('1');
            $('#uomModal').modal('show');
        }

        // Open edit modal
        function openEditModal(id) {
            $.ajax({
                url: '{{ url('admin/uom') }}/' + id + '/edit',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#uomModalLabel').text('Edit UOM');
                        $('#uom_id').val(response.uom.id);
                        $('#name').val(response.uom.name);
                        $('#short_code').val(response.uom.short_code);
                        $('#uom_type_id').val(response.uom.uom_type_id || '');
                        $('#parent_id').val(response.uom.parent_id || '');
                        $('#conversion_factor').val(response.uom.conversion_factor);
                        $('#uom_status').val(response.uom.status ? '1' : '0');
                        $('#uomModal').modal('show');
                    }
                },
                error: function() {
                    alert('Failed to fetch UOM.');
                }
            });
        }

        // Handle form submission
        $('#uomForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#uom_id').val();
            const url = id ? '{{ url('admin/uom') }}/' + id : '{{ route('admin.uom.store') }}';
            const method = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        $('#uomModal').modal('hide');
                        location.reload();
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseJSON.message);
                }
            });
        });

        // Delete UOM
        function deleteUom(id) {
            if (confirm('Are you sure you want to delete this UOM?')) {
                $.ajax({
                    url: '{{ url('admin/uom') }}/' + id,
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        }
                    },
                    error: function(xhr) {
                        alert('Error: ' + xhr.responseJSON.message);
                    }
                });
            }
        }
    </script>
@endpush
