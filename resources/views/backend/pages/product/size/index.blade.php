@extends('layouts.main')
@section('title', 'Size Management')

@section('content')
    <div class="mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3>Sizes</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sizeModal"
                    onclick="openCreateModal()">Add
                    Size</button>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="size-list">
                        @foreach ($sizes as $size)
                            <tr data-id="{{ $size->id }}">
                                <td>{{ $size->name }}</td>
                                <td>{{ $size->status ? 'Active' : 'Inactive' }}</td>
                                <td>
                                    <button class="btn btn-sm btn-warning"
                                        onclick="openEditModal({{ $size->id }})">Edit</button>
                                    <button class="btn btn-sm btn-danger"
                                        onclick="deleteSize({{ $size->id }})">Delete</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    </div>
    <!-- Size Modal -->
    <div class="modal fade" id="sizeModal" tabindex="-1" aria-labelledby="sizeModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="sizeModalLabel">Add Size</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="sizeForm">
                        @csrf
                        <input type="hidden" name="id" id="size_id">
                        <div class="mb-3">
                            <label for="name" class="form-label">Size Name</label>
                            <input type="text" name="name" id="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="size_status" class="form-label">Status</label>
                            <select name="status" id="size_status" class="form-select">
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
            $('#sizeModalLabel').text('Add Size');
            $('#sizeForm')[0].reset();
            $('#size_id').val('');
            $('#size_status').val('1');
            $('#sizeModal').modal('show');
        }

        // Open edit modal
        function openEditModal(id) {
            $.ajax({
                url: '{{ url('admin/size') }}/' + id + '/edit',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#sizeModalLabel').text('Edit Size');
                        $('#size_id').val(response.size.id);
                        $('#name').val(response.size.name);
                        $('#size_status').val(response.size.status ? '1' : '0');
                        $('#sizeModal').modal('show');
                    }
                },
                error: function() {
                    alert('Failed to fetch size.');
                }
            });
        }

        // Handle form submission
        $('#sizeForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#size_id').val();
            const url = id ? '{{ url('admin/size') }}/' + id : '{{ route('admin.size.store') }}';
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
                        $('#sizeModal').modal('hide');
                        location.reload();
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseJSON.message);
                }
            });
        });

        // Delete size
        function deleteSize(id) {
            if (confirm('Are you sure you want to delete this size?')) {
                $.ajax({
                    url: '{{ url('admin/size') }}/' + id,
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        }
                    },
                    error: function() {
                        alert('Failed to delete size.');
                    }
                });
            }
        }
    </script>
@endpush
