<?php



namespace App\Http\Controllers\Backend\hrm;

use App\Http\Controllers\Controller;
use App\Models\hrm\Department;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

class DepartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $departments = Department::latest()->get();
        // The index view will contain the list and the modal forms
        return view('backend.pages.hrm.departments.index', compact('departments'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:departments,name',
            'description' => 'nullable|string',
        ]);

        Department::create($request->only('name', 'description'));

        return back()->with('success', 'Department created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Department $department)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:departments,name,' . $department->id,
            'description' => 'nullable|string',
        ]);

        $department->update($request->only('name', 'description'));

        return redirect()->route('admin.hrm.departments.index')->with('success', 'Department updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Department $department)
    {
        try {
            $department->delete();
            return back()->with('success', 'Department deleted successfully.');
        } catch (QueryException $e) {
            // Check for Integrity constraint violation (Foreign Key error)
            if ($e->getCode() == 23000) {
                return back()->with('error', 'Cannot delete department. It is linked to existing employees.');
            }
            return back()->with('error', 'Failed to delete department.');
        }
    }

    // The create and edit methods are handled by the single index view (Modal-based CRUD)
    public function create() { return redirect()->route('admin.hrm.departments.index'); }
    public function edit(Department $department) {
        // In a modal-based setup, we usually don't need a separate edit view.
        // For simplicity and quick implementation, we redirect to index.
        return redirect()->route('admin.hrm.departments.index');
    }
}
