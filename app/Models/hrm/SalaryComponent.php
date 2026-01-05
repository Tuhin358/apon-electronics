<?php

namespace App\Models\hrm;

use Illuminate\Database\Eloquent\Model;

class SalaryComponent extends Model
{
    //

     protected $table = 'salary_components';

    protected $fillable = [
        'name',
        'type', // 'earning' or 'deduction'
        'sort_order',
        'description',
        'status',
    ];

    // -----------------------------------------------------------------
    // RELATIONSHIPS
    // -----------------------------------------------------------------

    /**
     * Get the employees who are assigned this salary component.
     */
    public function employees()
    {
        return $this->belongsToMany(
            Employee::class,
            'employee_salary_components', // Pivot table name
            'salary_component_id',
            'employee_id'
        )
        // Retrieve the extra pivot columns: amount and calculation_type
        ->withPivot('id', 'amount', 'calculation_type')
        // Use the custom intermediate model for better query access
        ->using(EmployeeSalaryComponent::class);
    }
}
