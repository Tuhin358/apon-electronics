<?php

namespace App\Models\hrm;

use Illuminate\Database\Eloquent\Model;

class EmployeeSalaryComponent extends Model
{
    //

      protected $table = 'employee_salary_components';

    // অ্যাফিলিবল কলামগুলো
    protected $fillable = [
        'employee_id',
        'salary_component_id',
        'amount',
        'calculation_type',
    ];

     protected $casts = [
        'amount' => 'decimal:2',
    ];



    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function salaryComponent()
    {
        return $this->belongsTo(SalaryComponent::class, 'salary_component_id');
    }
}
