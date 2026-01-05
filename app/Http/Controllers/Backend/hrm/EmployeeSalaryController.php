<?php

namespace App\Http\Controllers\Backend\Hrm;

use App\Http\Controllers\Controller;
use App\Models\hrm\Employee;
use App\Models\hrm\EmployeeSalaryComponent;
use App\Models\hrm\SalaryComponent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EmployeeSalaryController extends Controller
{
    public function getAssignedComponents(Employee $employee)
    {
        $assignedComponentIds = $employee->salaryComponents()
            ->pluck('salary_component_id')
            ->toArray();

        return response()->json([
            'success' => true,
            'assigned_component_ids' => $assignedComponentIds
        ]);
    }




 public function store(Request $request, Employee $employee)
    {
        // Validation
        $request->validate([
            'components' => 'nullable|array',
            'components.*' => 'exists:salary_components,id',
            'amounts' => 'nullable|array',
            'amounts.*' => 'required_with:components.*|numeric|min:0|max:99999999999999999.99',
            'calculation_types' => 'nullable|array',
            'calculation_types.*' => 'nullable|in:fixed,percentage',
        ], [
            'amounts.*.required_with' => 'The amount is required when the component is selected.',
            'amounts.*.numeric' => 'The amount must be a valid number.',
            'amounts.*.max' => 'The amount cannot exceed the maximum allowed value.',
        ]);

        $componentIds = $request->input('components', []);
        $amounts = $request->input('amounts', []);
        $calculationTypes = $request->input('calculation_types', []);

        DB::beginTransaction();
        try {
            // Delete existing components for the employee
            EmployeeSalaryComponent::where('employee_id', $employee->id)->delete();

            // Insert new components
            foreach ($componentIds as $componentId) {
                EmployeeSalaryComponent::create([
                    'employee_id' => $employee->id,
                    'salary_component_id' => $componentId,
                    'amount' => (float) ($amounts[$componentId] ?? 0.00),
                    'calculation_type' => $calculationTypes[$componentId] ?? 'fixed',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => "Salary components assigned successfully for {$employee->name}."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to assign salary components for employee ID {$employee->id}:", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'components' => $componentIds,
                'amounts' => $amounts,
                'calculation_types' => $calculationTypes,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign salary components: ' . $e->getMessage(),
            ], 500);
        }
    }

}
