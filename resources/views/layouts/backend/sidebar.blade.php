<div class="sidenav-menu">


    @php
        use App\Models\Settings\GeneralSetting;
        $settings = GeneralSetting::firstOrCreate([]);
    @endphp
    <!-- Brand Logo -->
    <a href="{{ route('dashboard') }}" class="logo">
        <span class="logo-light">
            <span class="logo-lg">
                <img src="{{ $settings->logo ? Storage::url($settings->logo) : asset('assets/images/logo.png') }}"
                    alt="logo" style="height:20px;">
            </span>
            <span class="logo-sm">
                <img src="{{ $settings->logo_sm ? Storage::url($settings->logo_sm) : asset('assets/images/logo-sm.png') }}"
                    alt="small logo">
            </span>
        </span>
        <span class="logo-dark">
            <span class="logo-lg">
                <img src="{{ $settings->logo_dark ? Storage::url($settings->logo_dark) : asset('assets/images/logo-dark.png') }}"
                    alt="dark logo" style="height:20px;">
            </span>
            <span class="logo-sm">
                <img src="{{ $settings->logo_sm ? Storage::url($settings->logo_sm) : asset('assets/images/logo-sm.png') }}"
                    alt="small logo">
            </span>
        </span>
    </a>
    <!-- Sidebar Hover Menu Toggle Button -->
    <button class="button-sm-hover">
        <i class="ti ti-circle align-middle"></i>
    </button>

    <!-- Full Sidebar Menu Close Button -->
    <button class="button-close-fullsidebar">
        <i class="ti ti-x align-middle"></i>
    </button>

    <div data-simplebar>
        <!--- Sidenav Menu -->
        <ul class="side-nav">
            <li class="side-nav-title">Navigation</li>

            @can('view_dashboard')
                <li class="side-nav-item">
                    <a href="{{ route('dashboard') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-dashboard"></i></span>
                        <span class="menu-text"> Dashboard </span>
                    </a>
                </li>
            @endcan

            @canany(['view_pos', 'view_sales', 'create_sales', 'view_sale_returns', 'create_sale_returns'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#saleSidebar" aria-expanded="false" aria-controls="saleSidebar"
                        class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-receipt-2"></i></span>
                        <span class="menu-text"> Sale</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="saleSidebar">
                        <ul class="sub-menu">
                           
                             @can('create_sales')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.sales.create') }}" class="side-nav-link">
                                        <span class="menu-text">Add Sale</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_sales')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.sales.index') }}" class="side-nav-link">
                                        <span class="menu-text">Sale list</span>
                                    </a>
                                </li>
                            @endcan
                          
                            @can('view_sale_returns')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.sale_returns.index') }}" class="side-nav-link">
                                        <span class="menu-text">Sale Return list</span>
                                    </a>
                                </li>
                            @endcan
                            @can('create_sale_returns')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.sale_returns.create') }}" class="side-nav-link">
                                        <span class="menu-text">Add Sale Return</span>
                                    </a>
                                </li>
                            @endcan



                            @can('view_sale_returns')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.direct_sale_returns.index') }}" class="side-nav-link">
                                        <span class="menu-text">Direct Return list</span>
                                    </a>
                                </li>
                            @endcan


                            @can('create_sale_returns')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.direct_sale_returns.create') }}" class="side-nav-link">
                                        <span class="menu-text">Add Direct Return</span>
                                    </a>
                                </li>
                            @endcan

                        </ul>
                    </div>
                </li>
            @endcanany

            @canany(['view_payments', 'create_payments'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#paymentSidebar" aria-expanded="false" aria-controls="paymentSidebar"
                        class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-wallet"></i></span>
                        <span class="menu-text">Payment</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="paymentSidebar">
                        <ul class="sub-menu">
                            @can('view_payments')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.payments.index') }}" class="side-nav-link">
                                        <span class="menu-text">Payment List</span>
                                    </a>
                                </li>
                            @endcan
                            @can('create_payments')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.payments.create') }}" class="side-nav-link">
                                        <span class="menu-text">Add Payment</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @canany(['view_products', 'create_products', 'view_categories', 'view_brands', 'view_uom_types',
                'view_units', 'view_sizes', 'view_colors', 'view_grades'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#productSidebar" aria-expanded="false" aria-controls="productSidebar"
                        class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-box"></i></span>
                        <span class="menu-text">Products</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="productSidebar">
                        <ul class="sub-menu">
                            @can('view_products')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.product.index') }}" class="side-nav-link">
                                        <span class="menu-text">Product List</span>
                                    </a>
                                </li>
                            @endcan
                            @can('create_products')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.product.create') }}" class="side-nav-link">
                                        <span class="menu-text">Product Create</span>
                                    </a>
                                </li>
                            @endcan

                            @can('create_products')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.product.bulk-upload') }}" class="side-nav-link">
                                        <span class="menu-text">Bulk Upload</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_categories')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.category.index') }}" class="side-nav-link">
                                        <span class="menu-text">Categories</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_brands')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.brand.index') }}" class="side-nav-link">
                                        <span class="menu-text">Brand</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_uom_types')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.uom-type.index') }}" class="side-nav-link">
                                        <span class="menu-text">UOM Types</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_units')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.uom.index') }}" class="side-nav-link">
                                        <span class="menu-text">Units</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_sizes')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.size.index') }}" class="side-nav-link">
                                        <span class="menu-text">Sizes</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_colors')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.color.index') }}" class="side-nav-link">
                                        <span class="menu-text">Colors</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_grades')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.grade.index') }}" class="side-nav-link">
                                        <span class="menu-text">Grade</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @canany(['view_customers', 'create_customers'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#customerSidebar" aria-expanded="false"
                        aria-controls="customerSidebar" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-id"></i></span>
                        <span class="menu-text"> Customer</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="customerSidebar">
                        <ul class="sub-menu">
                            @can('view_customers')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.customers.index') }}" class="side-nav-link">
                                        <span class="menu-text">Customers</span>
                                    </a>
                                </li>
                            @endcan
                            @can('create_customers')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.customers.create') }}" class="side-nav-link">
                                        <span class="menu-text">Create Customer</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @canany(['view_suppliers', 'create_suppliers', 'view_product_compares'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#supplierSidebar" aria-expanded="false"
                        aria-controls="supplierSidebar" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-truck"></i></span>
                        <span class="menu-text"> Suppliers</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="supplierSidebar">
                        <ul class="sub-menu">
                            @can('view_suppliers')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.supplier.index') }}" class="side-nav-link">
                                        <span class="menu-text">Suppliers</span>
                                    </a>
                                </li>
                            @endcan
                            @can('create_suppliers')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.supplier.create') }}" class="side-nav-link">
                                        <span class="menu-text">Create Suppliers</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_product_compares')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.product.compare') }}" class="side-nav-link">
                                        <span class="menu-text">Compares</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @canany(['view_purchases', 'create_purchases', 'create_purchase_returns', 'view_purchase_returns'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#purchaseSidenar" aria-expanded="false"
                        aria-controls="purchaseSidenar" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-shopping-cart"></i></span>
                        <span class="menu-text">Purchase</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="purchaseSidenar">
                        <ul class="sub-menu">
                            @can('view_purchases')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.purchase.index') }}" class="side-nav-link">
                                        <span class="menu-text">Purchase</span>
                                    </a>
                                </li>
                            @endcan
                            @can('create_purchases')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.purchase.create') }}" class="side-nav-link">
                                        <span class="menu-text">Create Purchase</span>
                                    </a>
                                </li>
                            @endcan
                            @can('create_purchase_returns')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.purchase.return.create') }}" class="side-nav-link">
                                        <span class="menu-text">Purchase Return</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_purchase_returns')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.purchase.return.index') }}" class="side-nav-link">
                                        <span class="menu-text">Return List</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @canany(['view_damages', 'create_damages'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#damageSidebar" aria-expanded="false"
                        aria-controls="damageSidebar" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-alert-triangle"></i></span>
                        <span class="menu-text"> Damage</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="damageSidebar">
                        <ul class="sub-menu">
                            @can('view_damages')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.damage.index') }}" class="side-nav-link">
                                        <span class="menu-text">Damage List</span>
                                    </a>
                                </li>
                            @endcan
                            @can('create_damages')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.damage.create') }}" class="side-nav-link">
                                        <span class="menu-text">Add to Damage</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @canany(['view_stock_adjustments', 'create_stock_adjustments'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#adjustmentSidebar" aria-expanded="false"
                        aria-controls="adjustmentSidebar" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-adjustments-horizontal"></i></span>
                        <span class="menu-text">Adjustment</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="adjustmentSidebar">
                        <ul class="sub-menu">
                            @can('view_stock_adjustments')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.stock-adjustments.index') }}" class="side-nav-link">
                                        <span class="menu-text">Adjustment List</span>
                                    </a>
                                </li>
                            @endcan
                            @can('create_stock_adjustments')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.stock-adjustments.create') }}" class="side-nav-link">
                                        <span class="menu-text">Add Adjustment</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @can('view_accounts')
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#accountingSidebar" aria-expanded="false"
                        aria-controls="accountingSidebar" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-wallet"></i></span>
                        <span class="menu-text"> Accounts</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="accountingSidebar">
                        <ul class="sub-menu">
                            @can('view_accounts')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.accounts.index') }}" class="side-nav-link">
                                        <span class="menu-text">Accounts</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcan

            @canany(['view_expenses', 'view_expense_heads'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#expenseSidebar" aria-expanded="false"
                        aria-controls="expenseSidebar" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-cash"></i></span>
                        <span class="menu-text">Expense</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="expenseSidebar">
                        <ul class="sub-menu">
                            @can('view_expenses')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.expenses.index') }}" class="side-nav-link">
                                        <span class="menu-text">Expense</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_expense_heads')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.expense-heads.index') }}" class="side-nav-link">
                                        <span class="menu-text">Expense Head</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @can('view_owners')
                <li class="side-nav-item">
                    <a href="{{ route('backend.owners.index') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-id-badge"></i></span>
                        <span class="menu-text"> Owners </span>
                    </a>
                </li>
            @endcan

            @canany(['view_people', 'view_loans'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#loanSidebar" aria-expanded="false" aria-controls="loanSidebar"
                        class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-briefcase"></i></span>
                        <span class="menu-text">Loan Management</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="loanSidebar">
                        <ul class="sub-menu">
                            @can('view_people')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.people.index') }}" class="side-nav-link">
                                        <span class="menu-text">People</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_loans')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.loans.index') }}" class="side-nav-link">
                                        <span class="menu-text">Loan</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @canany(['view_employees', 'view_departments', 'view_salary_components', 'view_payrolls'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#hrmSidebar" aria-expanded="false" aria-controls="hrmSidebar"
                        class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-id"></i></span>
                        <span class="menu-text">HRM</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="hrmSidebar">
                        <ul class="sub-menu">
                            @can('view_employees')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.hrm.employees.index') }}" class="side-nav-link">
                                        <span class="menu-text">Employees</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_departments')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.hrm.departments.index') }}" class="side-nav-link">
                                        <span class="menu-text">Department</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_salary_components')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.hrm.salary-components.index') }}" class="side-nav-link">
                                        <span class="menu-text">Salary Component</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_payrolls')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.hrm.payrolls.index') }}" class="side-nav-link">
                                        <span class="menu-text">Payroll</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @canany(['view_stock_report', 'view_profit_loss', 'view_summary', 'view_sales_vat', 'view_customer_ledger',
                'view_supplier_ledger', 'view_customer_due', 'view_supplier_due', 'view_purchase_report',
                'view_top_product_report', 'view_low_stock_report', 'view_cashbook_report'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#reportSidebar" aria-expanded="false"
                        aria-controls="reportSidebar" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-chart-bar"></i></span>
                        <span class="menu-text"> Report</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="reportSidebar">
                        <ul class="sub-menu">
                            @can('view_stock_report')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.stock_report') }}" class="side-nav-link">
                                        <span class="menu-text">Stock Report</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_profit_loss')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.profit_loss') }}" class="side-nav-link">
                                        <span class="menu-text">Profit & Loss</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_summary')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.summary') }}" class="side-nav-link">
                                        <span class="menu-text">Summary</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_sales_vat')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.sales_vat') }}" class="side-nav-link">
                                        <span class="menu-text">Sales VAT</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_customer_ledger')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.customer_ledger') }}" class="side-nav-link">
                                        <span class="menu-text">Customer Ledger</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_supplier_ledger')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.supplier_ledger') }}" class="side-nav-link">
                                        <span class="menu-text">Supplier Ledger</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_customer_due')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.customer_due') }}" class="side-nav-link">
                                        <span class="menu-text">Customer Due</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_supplier_due')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.supplier_due') }}" class="side-nav-link">
                                        <span class="menu-text">Supplier Due</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_purchase_report')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.purchase_report') }}" class="side-nav-link">
                                        <span class="menu-text">Purchase Report</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_top_product_report')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.top_product_report') }}" class="side-nav-link">
                                        <span class="menu-text">Top Products</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_low_stock_report')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.low_stock_report') }}" class="side-nav-link">
                                        <span class="menu-text">Low Stock</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_cashbook_report')
                                <li class="side-nav-item">
                                    <a href="{{ route('admin.cashbook_report') }}" class="side-nav-link">
                                        <span class="menu-text">Cashbook</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany

            @can('manage_users')
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#userSidebar" aria-expanded="false" aria-controls="userSidebar"
                        class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-user"></i></span>
                        <span class="menu-text"> User management</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="userSidebar">
                        <ul class="sub-menu">
                            @can('manage_users')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.users.index') }}" class="side-nav-link">
                                        <span class="menu-text">User List</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcan

            @canany(['manage_roles', 'view_branch'])
                <li class="side-nav-item">
                    <a data-bs-toggle="collapse" href="#settingsSidebar" aria-expanded="false"
                        aria-controls="settingsSidebar" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-settings"></i></span>
                        <span class="menu-text"> Settings</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <div class="collapse" id="settingsSidebar">
                        <ul class="sub-menu">

                            <li class="side-nav-item">
                                <a href="{{ route('admin.settings.index') }}" class="side-nav-link">
                                    <span class="menu-text">General Settings</span>
                                </a>
                            </li>
                            @can('manage_roles')
                                <li class="side-nav-item">
                                    <a href="{{ route('backend.settings.roles.index') }}" class="side-nav-link">
                                        <span class="menu-text">Role & Access</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view_branch')
                                <li class="side-nav-item">
                                    <a href="{{ route('branches.branches.index') }}" class="side-nav-link">
                                        <span class="menu-text">Branch</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </li>
            @endcanany
        </ul>

        <div class="clearfix"></div>
    </div>
</div>
