@extends('layouts.main')
{{-- Ensure 'layouts.main' includes Bootstrap 5, jQuery (for AJAX), and the necessary CSS/JS. --}}

@section('title', 'General People Management')

@section('content')
    <div class="mt-4">
        <section class="content">
            <div class="row">
                <div class="col-12">
                    {{-- Changed .box to .card --}}
                    <div class="card">
                        {{-- Updated header for B5 classes --}}
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title">People List</h3>
                            {{-- Data attributes changed to B5 style (if using native JS, but kept for jQuery/Bootstrap 4 compatibility too) --}}
                            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal"
                                data-bs-target="#addEditPeopleModal" id="addNewPersonBtn">
                                <i class="fas fa-plus"></i> Add New Person
                            </button>
                        </div>

                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="people_table" class="table  table-striped table-bordered">
                                    <thead class="table-primary">
                                        <tr>
                                            <th>Name</th>
                                            <th>Father's Name</th>
                                            <th>Phone (Unique)</th>
                                            <th>NID Number</th>
                                            <th>Address</th>
                                            <th>Status</th>
                                            <th style="width:15%">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($people as $person)
                                            <tr data-id="{{ $person->id }}" data-person="{{ json_encode($person) }}">
                                                <td>{{ $person->name }}</td>
                                                <td>{{ $person->father_name ?? 'N/A' }}</td>
                                                <td>{{ $person->phone }}</td>
                                                <td>{{ $person->nid_number ?? 'N/A' }}</td>
                                                <td>{{ Str::limit($person->address, 30) ?? 'N/A' }}</td>
                                                <td>
                                                    {{-- Adjusted badge class prefix for Bootstrap 5 (if using B5 badge styles) --}}
                                                    <span class="badge bg-{{ $person->is_active ? 'success' : 'danger' }}">
                                                        {{ $person->is_active ? 'Active' : 'Inactive' }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-info btn-sm edit-person me-1"
                                                        data-id="{{ $person->id }}" title="Edit">
                                                        <i class="ti ti-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm delete-person"
                                                        data-id="{{ $person->id }}" title="Soft Delete">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="modal fade" id="addEditPeopleModal" tabindex="-1" aria-labelledby="addEditPeopleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add New Person</h5>
                    {{-- Updated close button for B5 --}}
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="peopleForm" method="POST">
                    @csrf
                    <input type="hidden" name="_method" id="methodField" value="POST">
                    <input type="hidden" name="person_id" id="personId">

                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Name *</label>
                            <input type="text" name="name" id="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="father_name" class="form-label">Father's Name</label>
                            <input type="text" name="father_name" id="father_name" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone *</label>
                            <input type="text" name="phone" id="phone" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="nid_number" class="form-label">NID Number</label>
                            <input type="text" name="nid_number" id="nid_number" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea name="address" id="address" class="form-control"></textarea>
                        </div>

                        <div class="form-check" id="activeStatusCheck" style="display:none;">
                            <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1">
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="savePersonBtn">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('js')
    {{-- Include SweetAlert2 --}}

    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            const peopleModal = new bootstrap.Modal(document.getElementById('addEditPeopleModal'));

            // Add New Person
            $('#addNewPersonBtn').on('click', function() {
                $('#modalTitle').text('Add New Person');
                $('#peopleForm').trigger("reset").attr('action', '{{ route('backend.people.store') }}');
                $('#methodField').val('POST');
                $('#personId').val('');
                $('#activeStatusCheck').hide();
            });

            // Edit Person
            $('#people_table').on('click', '.edit-person', function() {
                const personData = $(this).closest('tr').data('person');

                $('#modalTitle').text('Edit Person');
                $('#peopleForm').attr('action', '{{ url('admin/people') }}/' + personData.id);
                $('#methodField').val('PUT');
                $('#personId').val(personData.id);
                $('#activeStatusCheck').show();

                $('#name').val(personData.name);
                $('#father_name').val(personData.father_name);
                $('#phone').val(personData.phone);
                $('#nid_number').val(personData.nid_number);
                $('#address').val(personData.address);
                $('#is_active').prop('checked', personData.is_active == 1);

                peopleModal.show();
            });

            // Save Person
            $('#peopleForm').on('submit', function(e) {
                e.preventDefault();

                const form = $(this);
                const url = form.attr('action');
                const method = $('#methodField').val();

                if (method === 'PUT' && !$('#is_active').is(':checked')) {
                    form.find('input[name="is_active"][type="hidden"]').remove();
                    $('<input>').attr({
                        type: 'hidden',
                        name: 'is_active',
                        value: 0
                    }).appendTo(form);
                }

                $.ajax({
                    url: url,
                    method: method === 'PUT' ? 'POST' : method,
                    data: form.serialize(),
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });

                        peopleModal.hide();
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    },
                    error: function(xhr) {
                        let errorMessage = '';
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            $.each(xhr.responseJSON.errors, function(key, value) {
                                errorMessage += value[0] + '<br>';
                            });
                        } else {
                            errorMessage = xhr.responseJSON.error ||
                                'An unexpected error occurred.';
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            html: errorMessage
                        });
                    }
                });
            });

            // Delete Person
            $('#people_table').on('click', '.delete-person', function() {
                const personId = $(this).data('id');
                const deleteUrl = '{{ url('admin/people') }}/' + personId;

                Swal.fire({
                    title: 'Are you sure?',
                    text: "This person will be soft-deleted.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: deleteUrl,
                            method: 'DELETE',
                            success: function(response) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deleted!',
                                    text: response.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                                setTimeout(() => {
                                    window.location.reload();
                                }, 2000);
                            },
                            error: function(xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Failed',
                                    text: xhr.responseJSON.error ||
                                        'Failed to soft-delete.'
                                });
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
