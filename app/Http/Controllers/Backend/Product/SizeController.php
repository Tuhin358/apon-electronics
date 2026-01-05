<?php

namespace App\Http\Controllers\Backend\Product;

use App\Http\Controllers\Controller;
use App\Models\Product\Size;
use Illuminate\Http\Request;

class SizeController extends Controller
{
    public function index()
    {
        $sizes = Size::all();
        return view('backend.pages.product.size.index', compact('sizes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:sizes,name',
            'status' => 'required|boolean',
        ]);

        $size = Size::create($request->all());
        return response()->json(['success' => true, 'message' => 'Size created successfully.', 'size' => $size]);
    }

    public function edit(Size $size)
    {
        return response()->json(['success' => true, 'size' => $size]);
    }

    public function update(Request $request, Size $size)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:sizes,name,' . $size->id,
            'status' => 'required|boolean',
        ]);

        $size->update($request->all());
        return response()->json(['success' => true, 'message' => 'Size updated successfully.', 'size' => $size]);
    }

    public function destroy(Size $size)
    {
        $size->delete();
        return response()->json(['success' => true, 'message' => 'Size deleted successfully.']);
    }
}
