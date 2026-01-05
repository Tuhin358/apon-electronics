@extends('layouts.main')
@section('title', 'Brand Management')

@section('content')
    <div class="mt-4">
        <div class="card">
            {{-- resources/views/backend/pages/product/brand/index.blade.php --}}
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3>Brands</h3>
                <div>
                    <a href="{{ route('admin.brand.import') }}" class="btn btn-info me-2">
                        <i class="fas fa-file-import"></i> Import CSV
                    </a>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#brandModal"
                        onclick="openCreateModal()">Add Brand</button>
                </div>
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
                    <tbody id="brand-list">
                        @foreach ($brands as $brand)
                            <tr data-id="{{ $brand->id }}">
                                <td>{{ $brand->name }}</td>
                                <td>
                                    <button class="btn btn-sm btn-warning"
                                        onclick="openEditModal({{ $brand->id }})">Edit</button>
                                    <button class="btn btn-sm btn-danger"
                                        onclick="deleteBrand({{ $brand->id }})">Delete</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Brand Modal -->
    <div class="modal fade" id="brandModal" tabindex="-1" aria-labelledby="brandModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="brandModalLabel">Add Brand</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="brandForm">
                        @csrf
                        <input type="hidden" name="id" id="brand_id">
                        <div class="mb-3">
                            <label for="name" class="form-label">Brand Name</label>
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
            $('#brandModalLabel').text('Add Brand');
            $('#brandForm')[0].reset();
            $('#brand_id').val('');
            $('#brandModal').modal('show');
        }

        // Open edit modal
        function openEditModal(id) {
            $.ajax({
                url: '{{ url('admin/brand') }}/' + id + '/edit',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#brandModalLabel').text('Edit Brand');
                        $('#brand_id').val(response.brand.id);
                        $('#name').val(response.brand.name);
                        $('#brandModal').modal('show');
                    }
                },
                error: function() {
                    alert('Failed to fetch brand.');
                }
            });
        }

        // Handle form submission
        $('#brandForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#brand_id').val();
            const url = id ? '{{ url('admin/brand') }}/' + id : '{{ route('admin.brand.store') }}';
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
                        $('#brandModal').modal('hide');
                        location.reload();
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseJSON.message);
                }
            });
        });

        // Delete brand
        function deleteBrand(id) {
            if (confirm('Are you sure you want to delete this brand?')) {
                $.ajax({
                    url: '{{ url('admin/brand') }}/' + id,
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
                        alert('Failed to delete brand.');
                    }
                });
            }
        }
    </script>
@endpush
