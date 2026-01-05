@extends('layouts.main')
@section('title', 'UOM Types')

@section('content')
    <div class="mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3>UOM Types</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uomTypeModal"
                    onclick="openCreateModal()">Add UOM Type</button>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="uom-type-list">
                        @foreach ($uomTypes as $uomType)
                            <tr data-id="{{ $uomType->id }}">
                                <td>{{ $uomType->name }}</td>
                                <td>
                                    <button class="btn btn-sm btn-warning"
                                        onclick="openEditModal({{ $uomType->id }})">Edit</button>
                                    <button class="btn btn-sm btn-danger"
                                        onclick="deleteUomType({{ $uomType->id }})">Delete</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- UOM Type Modal -->
    <div class="modal fade" id="uomTypeModal" tabindex="-1" aria-labelledby="uomTypeModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="uomTypeModalLabel">Add UOM Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="uomTypeForm">
                        @csrf
                        <input type="hidden" name="id" id="uom_type_id">
                        <div class="mb-3">
                            <label for="name" class="form-label">UOM Type Name</label>
                            <input type="text" name="name" id="name" class="form-control" required>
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
            $('#uomTypeModalLabel').text('Add UOM Type');
            $('#uomTypeForm')[0].reset();
            $('#uom_type_id').val('');
            $('#uomTypeModal').modal('show');
        }

        // Open edit modal
        function openEditModal(id) {
            $.ajax({
                url: '{{ url('admin/uom-type') }}/' + id + '/edit',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#uomTypeModalLabel').text('Edit UOM Type');
                        $('#uom_type_id').val(response.uomType.id);
                        $('#name').val(response.uomType.name);
                        $('#uomTypeModal').modal('show');
                    }
                },
                error: function() {
                    alert('Failed to fetch UOM Type.');
                }
            });
        }

        // Handle form submission
        $('#uomTypeForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#uom_type_id').val();
            const url = id ? '{{ url('admin/uom-type') }}/' + id : '{{ route('admin.uom-type.store') }}';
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
                        $('#uomTypeModal').modal('hide');
                        location.reload();
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseJSON.message);
                }
            });
        });

        // Delete UOM Type
        function deleteUomType(id) {
            if (confirm('Are you sure you want to delete this UOM Type?')) {
                $.ajax({
                    url: '{{ url('admin/uom-type') }}/' + id,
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
