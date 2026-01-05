<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\branch\Branch;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    //

     public function index()
    {
        $branches = Branch::all();
        return view('backend.pages.branches.index', compact('branches'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'  => 'required|string|max:255',
            'code'  => 'nullable|string|unique:branches,code',
            'phone' => 'nullable|string|max:50',
        ]);

        Branch::create([
            'name'       => $request->name,
            'code'       => $request->code,
            'phone'      => $request->phone,
            'address'    => $request->address,
            'is_primary' => false, // never primary in store
        ]);

        return response()->json(['success' => true, 'message' => 'Branch created successfully']);
    }

    public function show($id)
    {
        $branch = Branch::findOrFail($id);
        return response()->json(['success' => true, 'branch' => $branch]);
    }

    public function update(Request $request, $id)
    {
        $branch = Branch::findOrFail($id);

        $request->validate([
            'name'  => 'required|string|max:255',
            'code'  => 'nullable|string|unique:branches,code,' . $branch->id,
            'phone' => 'nullable|string|max:50',
        ]);

        $branch->update($request->only(['name', 'code', 'phone', 'address']));

        return response()->json(['success' => true, 'message' => 'Branch updated successfully']);
    }

    public function destroy($id)
    {
        $branch = Branch::findOrFail($id);

        if ($branch->is_primary) {
            return response()->json(['success' => false, 'message' => 'Primary branch cannot be deleted']);
        }

        $branch->delete();
        return response()->json(['success' => true, 'message' => 'Branch deleted successfully']);
    }
}
