<?php

namespace App\Http\Controllers\Backend\Product;

use App\Http\Controllers\Controller;
use App\Models\Product\Uom;
use App\Models\Product\UomType;
use Illuminate\Http\Request;

class UomController extends Controller
{
    public function index()
    {
        $uoms = Uom::with(['uomType', 'parent'])->get();
        $uomTypes = UomType::all();
        return view('backend.pages.product.uom.index', compact('uoms', 'uomTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:uoms,name',
            'short_code' => 'required|string|max:10|unique:uoms,short_code',
            'uom_type_id' => 'nullable|exists:uom_types,id',
            'parent_id' => 'nullable|exists:uoms,id|not_in:' . $request->input('id', 0),
            'conversion_factor' => 'required|numeric|min:0',
            'status' => 'required|boolean',
        ]);

        $uom = Uom::create($request->all());
        return response()->json(['success' => true, 'message' => 'UOM created successfully.', 'uom' => $uom]);
    }

    public function edit(Uom $uom)
    {
        return response()->json(['success' => true, 'uom' => $uom]);
    }

    public function update(Request $request, Uom $uom)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:uoms,name,' . $uom->id,
            'short_code' => 'required|string|max:10|unique:uoms,short_code,' . $uom->id,
            'uom_type_id' => 'nullable|exists:uom_types,id',
            'parent_id' => 'nullable|exists:uoms,id|not_in:' . $uom->id,
            'conversion_factor' => 'required|numeric|min:0',
            'status' => 'required|boolean',
        ]);

        $uom->update($request->all());
        return response()->json(['success' => true, 'message' => 'UOM updated successfully.', 'uom' => $uom]);
    }

    public function destroy(Uom $uom)
    {
        try {
            $uom->delete();
            return response()->json(['success' => true, 'message' => 'UOM deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Cannot delete UOM as it is referenced by another UOM.'], 400);
        }
    }
}
