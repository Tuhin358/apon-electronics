@if($categories->isEmpty())
    <li class="list-group-item text-center text-muted">
        No categories found matching your search.
    </li>
@else
    @foreach($categories as $category)
        <li class="list-group-item" data-id="{{ $category->id }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold">{{ $category->name }}</span>
                    @if($category->parent)
                        <small class="text-muted ms-2">(Parent: {{ $category->parent->name }})</small>
                    @endif
                </div>
                <div class="btn-group">
                    <button class="btn btn-sm btn-outline-primary" onclick="openEditModal({{ $category->id }})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteCategory({{ $category->id }})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        </li>
    @endforeach
@endif