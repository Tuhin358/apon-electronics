<?php

namespace App\Http\Controllers\Backend\Product;

use App\Http\Controllers\Controller;
use App\Models\Product\Color;
use Illuminate\Http\Request;

class ColorController extends Controller
{
    public function index()
    {
        $colors = Color::all();
        return view('backend.pages.product.color.index', compact('colors'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:colors,name',
        ]);

        $color = Color::create($request->all());
        return response()->json(['success' => true, 'message' => 'Color created successfully.', 'color' => $color]);
    }

    public function edit(Color $color)
    {
        return response()->json(['success' => true, 'color' => $color]);
    }

    public function update(Request $request, Color $color)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:colors,name,' . $color->id,
        ]);

        $color->update($request->all());
        return response()->json(['success' => true, 'message' => 'Color updated successfully.', 'color' => $color]);
    }

    public function destroy(Color $color)
    {
        $color->delete();
        return response()->json(['success' => true, 'message' => 'Color deleted successfully.']);
    }
}
