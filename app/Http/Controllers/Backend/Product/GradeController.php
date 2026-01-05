<?php

namespace App\Http\Controllers\Backend\Product;

use App\Http\Controllers\Controller;
use App\Models\Product\Grade;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    public function index()
    {
        $grades = Grade::all();
        return view('backend.pages.product.grade.index', compact('grades'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:grades,name',
        ]);

        $grade = Grade::create($request->all());
        return response()->json(['success' => true, 'message' => 'Grade created successfully.', 'grade' => $grade]);
    }

    public function edit(Grade $grade)
    {
        return response()->json(['success' => true, 'grade' => $grade]);
    }

    public function update(Request $request, Grade $grade)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:grades,name,' . $grade->id,
        ]);

        $grade->update($request->all());
        return response()->json(['success' => true, 'message' => 'Grade updated successfully.', 'grade' => $grade]);
    }

    public function destroy(Grade $grade)
    {
        $grade->delete();
        return response()->json(['success' => true, 'message' => 'Grade deleted successfully.']);
    }
}
