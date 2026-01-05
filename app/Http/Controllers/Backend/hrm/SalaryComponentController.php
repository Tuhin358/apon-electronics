<?php

namespace App\Http\Controllers\Backend\hrm;

use App\Http\Controllers\Controller;
use App\Models\hrm\SalaryComponent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SalaryComponentController extends Controller
{
    public function index()
    {
        $components = SalaryComponent::orderBy('sort_order')->get();
        $types = ['earning', 'deduction'];

        return view('backend.pages.hrm.salary_components.index', compact('components', 'types'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:salary_components,name',
            'type' => 'required|in:earning,deduction',
            'sort_order' => 'nullable|integer',
            'description' => 'nullable|string',
        ]);

        SalaryComponent::create($request->all());

        return back()->with('success', 'Salary Component created successfully.');
    }

    public function update(Request $request, SalaryComponent $salaryComponent)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:salary_components,name,' . $salaryComponent->id,
            'type' => 'required|in:earning,deduction',
            'sort_order' => 'nullable|integer',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $salaryComponent->update($request->all());

        return back()->with('success', 'Salary Component updated successfully.');
    }

    public function destroy(SalaryComponent $salaryComponent)
    {
        try {
            $salaryComponent->delete();
            return back()->with('success', 'Salary Component deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete component. It might be linked to employee records.');
        }
    }


      public function updateOrder(Request $request)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*.id' => 'required|exists:salary_components,id',
            'order.*.sort_order' => 'required|integer|min:0',
        ]);

        try {
            // Bulk update the sort_order
            foreach ($request->order as $item) {
                SalaryComponent::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
            }

            return response()->json(['success' => true, 'message' => 'Sort order updated successfully.'], 200);

        } catch (\Exception $e) {
            // Log the error for debugging
            Log::error('Salary Component Sort Order Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to update sort order.'], 500);
        }
    }
}
