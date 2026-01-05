@extends('layouts.main')
@section('title', 'Color Management')

@section('content')
    <div class="mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3>Colors</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#colorModal"
                    onclick="openCreateModal()">Add Color</button>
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
                    <tbody id="color-list">
                        @foreach ($colors as $color)
                            <tr data-id="{{ $color->id }}">
                                <td>{{ $color->name }}</td>
                                <td>
                                    <button class="btn btn-sm btn-warning"
                                        onclick="openEditModal({{ $color->id }})">Edit</button>
                                    <button class="btn btn-sm btn-danger"
                                        onclick="deleteColor({{ $color->id }})">Delete</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Color Modal -->
    <div class="modal fade" id="colorModal" tabindex="-1" aria-labelledby="colorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="colorModalLabel">Add Color</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="colorForm">
                        @csrf
                        <input type="hidden" name="id" id="color_id">
                        <div class="mb-3">
                            <label for="name" class="form-label">Color Name</label>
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
        function openCreateModal() {
            $('#colorModalLabel').text('Add Color');
            $('#colorForm')[0].reset();
            $('#color_id').val('');
            $('#colorModal').modal('show');
        }

        function openEditModal(id) {
            $.ajax({
                url: '/admin/color/' + id + '/edit',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#colorModalLabel').text('Edit Color');
                        $('#color_id').val(response.color.id);
                        $('#name').val(response.color.name);
                        $('#colorModal').modal('show');
                    }
                },
                error: function() {
                    alert('Failed to fetch color.');
                }
            });
        }

        $('#colorForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#color_id').val();
            const url = id ? '/admin/color/' + id : '/admin/color';
            const method = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        $('#colorModal').modal('hide');
                        location.reload();
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseJSON.message);
                }
            });
        });

        function deleteColor(id) {
            if (confirm('Are you sure you want to delete this color?')) {
                $.ajax({
                    url: '/admin/color/' + id,
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        }
                    },
                    error: function() {
                        alert('Failed to delete color.');
                    }
                });
            }
        }
    </script>
@endpush
