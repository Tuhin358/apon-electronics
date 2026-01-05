<!--<li class="list-group-item" data-id="{{ $category->id }}">-->
<!--    <div class="d-flex justify-content-between align-items-center">-->
<!--        <div>-->
<!--            <span class="drag-handle">☰</span>-->
<!--            <span class="category-name">{{ $category->name }}</span>-->
<!--        </div>-->

<!--        <div>-->
<!--            <button class="btn btn-sm btn-warning" onclick="openEditModal({{ $category->id }})">Edit</button>-->
<!--            <button class="btn btn-sm btn-danger" onclick="deleteCategory({{ $category->id }})">Delete</button>-->
<!--        </div>-->
<!--    </div>-->

<!--    @if($category->subcategories->count())-->
<!--        <ul class="category-sortable-list">-->
<!--            @include('backend.pages.product.category.recursive_categories', ['categories' => $category->subcategories])-->
<!--        </ul>-->
<!--    @endif-->
<!--</li>-->
