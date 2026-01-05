@extends('layouts.main')
@section('title', 'Grade Management')

@section('content')
<div class="mt-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Grades</h3>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#gradeModal" onclick="openCreateModal()">Add Grade</button>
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
                <tbody id="grade-list">
                    @foreach ($grades as $grade)
                        <tr data-id="{{ $grade->id }}">
                            <td>{{ $grade->name }}</td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="openEditModal({{ $grade->id }})">Edit</button>
                                <button class="btn btn-sm btn-danger" onclick="deleteGrade({{ $grade->id }})">Delete</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Grade Modal -->
<div class="modal fade" id="gradeModal" tabindex="-1" aria-labelledby="gradeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="gradeModalLabel">Add Grade</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="gradeForm">
                    @csrf
                    <input type="hidden" name="id" id="grade_id">
                    <div class="mb-3">
                        <label for="name" class="form-label">Grade Name</label>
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
        $('#gradeModalLabel').text('Add Grade');
        $('#gradeForm')[0].reset();
        $('#grade_id').val('');
        $('#gradeModal').modal('show');
    }

    function openEditModal(id) {
        $.ajax({
            url: '/admin/grade/' + id + '/edit',
            type: 'GET',
            success: function (response) {
                if (response.success) {
                    $('#gradeModalLabel').text('Edit Grade');
                    $('#grade_id').val(response.grade.id);
                    $('#name').val(response.grade.name);
                    $('#gradeModal').modal('show');
                }
            },
            error: function () {
                alert('Failed to fetch grade.');
            }
        });
    }

    $('#gradeForm').on('submit', function (e) {
        e.preventDefault();
        const id = $('#grade_id').val();
        const url = id ? '/admin/grade/' + id : '/admin/grade';
        const method = id ? 'PUT' : 'POST';

        $.ajax({
            url: url,
            type: method,
            data: $(this).serialize(),
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function (response) {
                if (response.success) {
                    $('#gradeModal').modal('hide');
                    location.reload();
                }
            },
            error: function (xhr) {
                alert('Error: ' + xhr.responseJSON.message);
            }
        });
    });

    function deleteGrade(id) {
        if (confirm('Are you sure you want to delete this grade?')) {
            $.ajax({
                url: '/admin/grade/' + id,
                type: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function (response) {
                    if (response.success) {
                        location.reload();
                    }
                },
                error: function () {
                    alert('Failed to delete grade.');
                }
            });
        }
    }
</script>
@endpush
