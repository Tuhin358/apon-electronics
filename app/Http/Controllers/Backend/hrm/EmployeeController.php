<?php

namespace App\Http\Controllers\Backend\hrm;

use App\Http\Controllers\Controller;
use App\Models\hrm\Employee;
use App\Models\hrm\Department;
use App\Models\branch\Branch;
use App\Models\hrm\SalaryComponent; // Add this for salary components
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index()
    {
        // Eager-load employees with their salary components
        $employees = Employee::with(['department', 'branch', 'salaryComponents'])
            ->latest()
            ->get();


            // return $employees;

        // Fetch all salary components (for the modal dropdowns)
        $allComponents = SalaryComponent::orderBy('sort_order')->get();

        // Data for Dropdowns
        $departments = Department::all();
        $branches = Branch::all();
        $employeeTypes = ['permanent', 'probationary', 'contractual'];

        return view('backend.pages.hrm.employees.index', compact(
            'employees',
            'departments',
            'branches',
            'employeeTypes',
            'allComponents' // Pass all salary components to the view
        ));
    }

    // Other methods (store, update, destroy) remain unchanged
    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|string|unique:employees,employee_id',
            'name' => 'required|string|max:255',
            'designation' => 'required|string',
            'employee_type' => 'required|in:permanent,probationary,contractual',
            'department_id' => 'required|exists:departments,id',
            'branch_id' => 'required|exists:branches,id',
            'date_of_joining' => 'required|date',
            'basic_salary' => 'required|numeric|min:0',
            'bank_account_no' => 'nullable|string|max:255',
        ]);

        Employee::create($request->all());

        return back()->with('success', 'Employee added successfully.');
    }

    public function update(Request $request, Employee $employee)
    {
        $request->validate([
            'employee_id' => 'required|string|unique:employees,employee_id,' . $employee->id,
            'name' => 'required|string|max:255',
            'designation' => 'required|string',
            'employee_type' => 'required|in:permanent,probationary,contractual',
            'department_id' => 'required|exists:departments,id',
            'branch_id' => 'required|exists:branches,id',
            'date_of_joining' => 'required|date',
            'basic_salary' => 'required|numeric|min:0',
            'bank_account_no' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $employee->update($request->all());

        return back()->with('success', 'Employee updated successfully.');
    }

    public function destroy(Employee $employee)
    {
        try {
            $employee->delete();
            return back()->with('success', 'Employee record deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete employee record.');
        }
    }
}
