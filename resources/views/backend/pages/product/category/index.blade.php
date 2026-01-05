@extends('layouts.main')
@section('title', 'Category Management')

@section('content')
    <div class="mt-4">
        <div class="card">
            <!--<div class="card-header d-flex justify-content-between align-items-center">-->
            <!--    <h3>Categories</h3>-->
            <!--    <div>-->
            <!--        <a href="{{ route('admin.category.import') }}" class="btn btn-info me-2">-->
            <!--            <i class="fas fa-file-import"></i> Import CSV-->
            <!--        </a>-->
            <!--        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal"-->
            <!--            onclick="openCreateModal()">Add Category</button>-->
            <!--    </div>-->
            <!--</div>-->
            <div class="card-header d-flex justify-content-between align-items-center">
    <h3>Categories</h3>
    <div class="d-flex">
        <input type="text" id="categorySearch" class="form-control me-2"
               placeholder="Search category..." style="width:250px">

        <a href="{{ route('admin.category.import') }}" class="btn btn-info me-2">
            <i class="fas fa-file-import"></i> Import CSV
        </a>

        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal"
            onclick="openCreateModal()">Add Category</button>
    </div>
</div>


            <div class="card-body">
                {{-- ক্যাটাগরি তালিকা: শুধুমাত্র রুট (is_parent == null) ক্যাটাগরিগুলো পাঠানো হচ্ছে --}}
                <ul id="category-list" class="list-group category-sortable-list">
                    @include('backend.pages.product.category.recursive_categories', [
                        'categories' => $categories->whereNull('is_parent'),
                    ])
                </ul>
            </div>
        </div>
    </div>

    <div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoryModalLabel">Add Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="categoryForm">
                        @csrf
                        <input type="hidden" name="id" id="category_id">
                        <div class="mb-3">
                            <label for="name" class="form-label">Category Name</label>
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
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

    <script>
        // --- Helper Function: Update List and Re-initialize Sortable ---
        function updateCategoryList() {
            $.ajax({
                url: '{{ route('admin.category.listHtml') }}', // New AJAX route
                type: 'GET',
                success: function(html) {
                    // Replace the current list content with the new HTML
                    $('#category-list').html(html);

                    // Re-initialize SortableJS on the updated list
                    initSortable($('#category-list'));
                },
                error: function() {
                    alert('Failed to reload category list.');
                }
            });
        }

        // --- SortableJS & Structure Update Logic ---

        // ... (buildStructure function remains the same) ...
        function buildStructure(element) {
            const structure = [];
            element.children('li').each(function() {
                const item = $(this);
                const categoryId = item.data('id');
                const nestedList = item.children('ul.category-sortable-list');
                const children = nestedList.length ? buildStructure(nestedList) : [];

                structure.push({
                    id: categoryId,
                    children: children
                });
            });
            return structure;
        }

        // Initialize SortableJS for a given list
        function initSortable(element) {
            if (!element || !element.length) return;
            if (element.prop('tagName').toLowerCase() !== 'ul') return;

            new Sortable(element[0], {
                group: 'nested',
                animation: 150,
                fallbackOnBody: true,
                swapThreshold: 0.65,
                draggable: '.list-group-item',
                handle: '.drag-handle',

                onEnd: function(evt) {
                    const structure = buildStructure($('#category-list'));

                    $.ajax({
                        url: '{{ route('admin.category.updateStructure') }}',
                        type: 'POST',
                        data: {
                            structure: structure,
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success) {
                                // Success: Update the list without reloading the page
                                updateCategoryList();
                            } else {
                                alert('Failed to update category structure');
                            }
                        },
                        error: function(xhr) {
                            alert('Failed to update category structure. Server error.');
                        }
                    });
                }
            });

            // Recursively initialize Sortable for all nested ul lists
            element.find('ul.category-sortable-list').each(function() {
                initSortable($(this));
            });
        }

        $(document).ready(function() {
            // Initialize Sortable on page load
            initSortable($('#category-list'));
        });

        // --- CRUD Functions (Create, Edit, Delete) ---

        // Open create modal (No change needed)
        function openCreateModal() {
            $('#categoryModalLabel').text('Add Category');
            $('#categoryForm')[0].reset();
            $('#category_id').val('');
            $('#categoryModal').modal('show');
        }

        // Open edit modal (No change needed)
        function openEditModal(id) {
            $.ajax({
                url: '{{ url('admin/category') }}/' + id + '/edit',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#categoryModalLabel').text('Edit Category');
                        $('#category_id').val(response.category.id);
                        $('#name').val(response.category.name);
                        $('#categoryModal').modal('show');
                    }
                },
                error: function() {
                    alert('Failed to fetch category');
                }
            });
        }

        // Handle form submit (Create/Update)
        $('#categoryForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#category_id').val();
            const url = id ? '{{ url('admin/category') }}/' + id : '{{ route('admin.category.store') }}';

            $.ajax({
                url: url,
                type: 'POST',
                data: $(this).serialize() + (id ? '&_method=PUT' : ''),
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        $('#categoryModal').modal('hide');
                        // Use updateCategoryList instead of location.reload()
                        updateCategoryList();
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON
                        .message : 'An unknown error occurred.'));
                }
            });
        });

        // Delete category
        function deleteCategory(id) {
            if (confirm('Are you sure want to delete this category?')) {
                $.ajax({
                    url: '{{ url('admin/category') }}/' + id,
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            // Use updateCategoryList instead of location.reload()
                            updateCategoryList();
                        }
                    },
                    error: function() {
                        alert('Failed to delete category');
                    }
                });
            }
        }
    </script>
    
    <script>
        function filterCategories() {
    let keyword = $('#categorySearch').val().toLowerCase().trim();

    if (keyword === "") {
        // Show everything
        $('#category-list li').show();
        return;
    }

    $('#category-list li').each(function () {
        let item = $(this);
        let name = item.find('.category-name').first().text().toLowerCase();
        let matched = false;

        // Check self
        if (name.includes(keyword)) {
            matched = true;
        }

        // Check children
        item.find('li').each(function () {
            let childName = $(this).find('.category-name').first().text().toLowerCase();
            if (childName.includes(keyword)) {
                matched = true;
            }
        });

        if (matched) {
            item.show();
            item.parents('li').show(); // keep parents visible
        } else {
            item.hide();
        }
    });
}

    </script>
@endpush
