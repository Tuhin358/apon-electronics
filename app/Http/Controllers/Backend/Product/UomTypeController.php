<?php

namespace App\Http\Controllers\Backend\Product;

use App\Http\Controllers\Controller;
use App\Models\Product\UomType;
use Illuminate\Http\Request;

class UomTypeController extends Controller
{
    public function index()
    {
        $uomTypes = UomType::all();
        return view('backend.pages.product.uom_type.index', compact('uomTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:uom_types,name',
        ]);

        $uomType = UomType::create($request->all());
        return response()->json(['success' => true, 'message' => 'UOM Type created successfully.', 'uomType' => $uomType]);
    }

    public function edit(UomType $uomType)
    {
        return response()->json(['success' => true, 'uomType' => $uomType]);
    }

    public function update(Request $request, UomType $uomType)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:uom_types,name,' . $uomType->id,
        ]);

        $uomType->update($request->all());
        return response()->json(['success' => true, 'message' => 'UOM Type updated successfully.', 'uomType' => $uomType]);
    }

    public function destroy(UomType $uomType)
    {
        try {
            $uomType->delete();
            return response()->json(['success' => true, 'message' => 'UOM Type deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Cannot delete UOM Type as it is referenced by a UOM.'], 400);
        }
    }
}
