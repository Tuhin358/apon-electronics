<?php

namespace App\Models\hrm;

use App\Models\branch\Branch;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    //
      protected $table = 'employees';

    protected $fillable = [
        'branch_id',
        'employee_id',
        'name',
        'designation',
        'employee_type',
        'department_id',
        'date_of_joining',
        'basic_salary', // <--- Included
        'bank_account_no',
        'status',
    ];

    // Relationships
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }









    public function salaryComponents()
    {
        // One Employee has many EmployeeSalaryComponent records
        return $this->hasMany(EmployeeSalaryComponent::class, 'employee_id');
    }



      public function getTotalSalaryAttribute()
    {
        $total = (float) $this->basic_salary;

        // Calculate additional amounts from salary components
        $this->salaryComponents->each(function ($component) use (&$total) {
            $amount = (float) $component->amount;
            if ($component->calculation_type === 'percentage') {
                // Percentage-based: amount is a percentage of basic_salary
                $total += ($this->basic_salary * $amount) / 100;
            } else {
                // Fixed: add amount directly
                $total += $amount;
            }
        });

        return number_format($total, 2, '.', '');
    }
}
