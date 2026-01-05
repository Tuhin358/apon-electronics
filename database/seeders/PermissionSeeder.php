<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //

          $roles = ["super_admin", "admin"];

        foreach ($roles as $role) {
            Role::findOrCreate($role);
        }

              $permissions = [
    // Dashboard
    ["name" => "view_dashboard", "guard_name" => "web", "group_name" => "dashboard_permissions"],

    // Sale
    ["name" => "view_pos", "guard_name" => "web", "group_name" => "sale_permissions"],
    ["name" => "view_sales", "guard_name" => "web", "group_name" => "sale_permissions"],
    ["name" => "create_sales", "guard_name" => "web", "group_name" => "sale_permissions"],
    ["name" => "view_sale_returns", "guard_name" => "web", "group_name" => "sale_permissions"],
    ["name" => "create_sale_returns", "guard_name" => "web", "group_name" => "sale_permissions"],

    // Payment
    ["name" => "view_payments", "guard_name" => "web", "group_name" => "payment_permissions"],
    ["name" => "create_payments", "guard_name" => "web", "group_name" => "payment_permissions"],

    // Products
    ["name" => "view_products", "guard_name" => "web", "group_name" => "product_permissions"],
    ["name" => "create_products", "guard_name" => "web", "group_name" => "product_permissions"],
    ["name" => "view_categories", "guard_name" => "web", "group_name" => "product_permissions"],
    ["name" => "view_brands", "guard_name" => "web", "group_name" => "product_permissions"],
    ["name" => "view_uom_types", "guard_name" => "web", "group_name" => "product_permissions"],
    ["name" => "view_units", "guard_name" => "web", "group_name" => "product_permissions"],
    ["name" => "view_sizes", "guard_name" => "web", "group_name" => "product_permissions"],
    ["name" => "view_colors", "guard_name" => "web", "group_name" => "product_permissions"],
    ["name" => "view_grades", "guard_name" => "web", "group_name" => "product_permissions"],

    // Customer
    ["name" => "view_customers", "guard_name" => "web", "group_name" => "customer_permissions"],
    ["name" => "create_customers", "guard_name" => "web", "group_name" => "customer_permissions"],

    // Suppliers
    ["name" => "view_suppliers", "guard_name" => "web", "group_name" => "supplier_permissions"],
    ["name" => "create_suppliers", "guard_name" => "web", "group_name" => "supplier_permissions"],
    ["name" => "view_product_compares", "guard_name" => "web", "group_name" => "supplier_permissions"],

    // Purchase
    ["name" => "view_purchases", "guard_name" => "web", "group_name" => "purchase_permissions"],
    ["name" => "create_purchases", "guard_name" => "web", "group_name" => "purchase_permissions"],
    ["name" => "view_purchase_returns", "guard_name" => "web", "group_name" => "purchase_permissions"],
    ["name" => "create_purchase_returns", "guard_name" => "web", "group_name" => "purchase_permissions"],

    // Damage
    ["name" => "view_damages", "guard_name" => "web", "group_name" => "damage_permissions"],
    ["name" => "create_damages", "guard_name" => "web", "group_name" => "damage_permissions"],

    // Adjustment
    ["name" => "view_stock_adjustments", "guard_name" => "web", "group_name" => "adjustment_permissions"],
    ["name" => "create_stock_adjustments", "guard_name" => "web", "group_name" => "adjustment_permissions"],

    // Accounts
    ["name" => "view_accounts", "guard_name" => "web", "group_name" => "account_permissions"],

    // Expense
    ["name" => "view_expenses", "guard_name" => "web", "group_name" => "expense_permissions"],
    ["name" => "view_expense_heads", "guard_name" => "web", "group_name" => "expense_permissions"],

    // Owners
    ["name" => "view_owners", "guard_name" => "web", "group_name" => "owner_permissions"],

    // Loan Management
    ["name" => "view_people", "guard_name" => "web", "group_name" => "loan_permissions"],
    ["name" => "view_loans", "guard_name" => "web", "group_name" => "loan_permissions"],

    // HRM
    ["name" => "view_employees", "guard_name" => "web", "group_name" => "hrm_permissions"],
    ["name" => "view_departments", "guard_name" => "web", "group_name" => "hrm_permissions"],
    ["name" => "view_salary_components", "guard_name" => "web", "group_name" => "hrm_permissions"],
    ["name" => "view_payrolls", "guard_name" => "web", "group_name" => "hrm_permissions"],

    // Report
    ["name" => "view_stock_report", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_profit_loss", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_summary", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_sales_vat", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_customer_ledger", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_supplier_ledger", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_customer_due", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_supplier_due", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_purchase_report", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_top_product_report", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_low_stock_report", "guard_name" => "web", "group_name" => "report_permissions"],
    ["name" => "view_cashbook_report", "guard_name" => "web", "group_name" => "report_permissions"],

    // Users
    ["name" => "manage_users", "guard_name" => "web", "group_name" => "user_permissions"],
    ["name" => "get_user", "guard_name" => "web", "group_name" => "user_permissions"],
    ["name" => "create_user", "guard_name" => "web", "group_name" => "user_permissions"],
    ["name" => "update_user", "guard_name" => "web", "group_name" => "user_permissions"],
    ["name" => "delete_user", "guard_name" => "web", "group_name" => "user_permissions"],

    // Roles
    ["name" => "manage_roles", "guard_name" => "web", "group_name" => "role_permissions"],
    ["name" => "get_role", "guard_name" => "web", "group_name" => "role_permissions"],
    ["name" => "create_role", "guard_name" => "web", "group_name" => "role_permissions"],
    ["name" => "update_role", "guard_name" => "web", "group_name" => "role_permissions"],
    ["name" => "delete_role", "guard_name" => "web", "group_name" => "role_permissions"],

    // Branches
    ["name" => "view_branch", "guard_name" => "web", "group_name" => "branch_permissions"],
    ["name" => "create_branch", "guard_name" => "web", "group_name" => "branch_permissions"],
    ["name" => "edit_branch", "guard_name" => "web", "group_name" => "branch_permissions"],
    ["name" => "delete_branch", "guard_name" => "web", "group_name" => "branch_permissions"],
];


       foreach ($permissions as $permission) {
           Permission::findOrCreate($permission['name'], $permission['guard_name'], $permission['group_name']);
        }

        // Assign permissions to roles
        $superAdminRole = Role::findByName('super_admin');

        $superAdminRole->givePermissionTo(Permission::all());
    }
}
