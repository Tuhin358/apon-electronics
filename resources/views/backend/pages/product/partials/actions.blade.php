{{-- resources/views/backend/pages/product/partials/actions.blade.php --}}
@php
    $editUrl = route('admin.product.edit', ['product' => $p->id, 'page' => request('page', 1)]);
    $deleteUrl = route('admin.product.destroy', $p->id);
    $restoreUrl = route('admin.product.restore', $p->id);
@endphp

<a href="{{ $editUrl }}" class="btn btn-sm btn-primary">Edit</a>

@if($p->is_active)
    <form action="{{ $deleteUrl }}" method="POST" style="display:inline">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-sm btn-danger"
                onclick="return confirm('Delete?')">Delete</button>
    </form>
@else
    <form action="{{ $restoreUrl }}" method="POST" style="display:inline">
        @csrf
        <button type="submit" class="btn btn-sm btn-success"
                onclick="return confirm('Restore?')">Restore</button>
    </form>
@endif