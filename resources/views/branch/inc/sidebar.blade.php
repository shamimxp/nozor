<div class="main-menu menu-fixed menu-light menu-accordion menu-shadow" data-scroll-to-active="true">
    <div class="navbar-header">
        <ul class="nav navbar-nav flex-row w-100 align-items-center">
            <li class="nav-item flex-grow-1">
                <a class="navbar-brand w-100" href="{{ route('branch.dashboard') }}">
                    <img src="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}" alt="Logo">
                </a>
            </li>
            <li class="nav-item nav-toggle">
                <a class="nav-link modern-nav-toggle pl-1 pr-0" data-toggle="collapse">
                    <i class="d-block d-xl-none text-white toggle-icon font-medium-4" data-feather="x"></i>
                    <i class="d-none d-xl-block collapse-toggle-icon font-medium-4 text-white" data-feather="disc" data-ticon="disc"></i>
                </a>
            </li>
        </ul>
    </div>
    <div class="main-menu-content">
        <ul class="navigation navigation-main" id="main-menu-navigation" data-menu="menu-navigation">
            <li class="{{ Route::is('branch.dashboard') ? 'active' : '' }} nav-item">
                <a class="d-flex align-items-center" href="{{ route('branch.dashboard') }}">
                    <i data-feather="home"></i><span class="menu-title text-truncate" data-i18n="Dashboards">Dashboard</span>
                </a>
            </li>

            <li class="navigation-header"><span>Order &amp; Sales</span><i data-feather="more-horizontal"></i></li>

            @if(auth('branch')->user()->can('pos_order.create') || auth('branch')->user()->can('pos_order.list'))
            <li class="nav-item @if(Route::is('branch.pos*')) open @endif">
                <a class="d-flex align-items-center" href="#"><i data-feather="shopping-bag"></i><span class="menu-title text-truncate">POS Orders</span></a>
                <ul class="menu-content">
                    @if(auth('branch')->user()->can('pos_order.create'))
                    <li class="{{ Route::is('branch.pos') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.pos') }}" target="_blank"><i data-feather="circle"></i><span class="menu-item">Create Order (POS)</span></a>
                    </li>
                    @endif
                    @if(auth('branch')->user()->can('pos_order.list'))
                    <li class="{{ Route::is('branch.pos-order.index') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.pos-order.index') }}"><i data-feather="circle"></i><span class="menu-item">Order List</span></a>
                    </li>
                    <li class="{{ Route::is('branch.pos-order.due-list') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.pos-order.due-list') }}"><i data-feather="circle"></i><span class="menu-item">Due List</span></a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            <li class="navigation-header"><span>Catalog &amp; Inventory</span><i data-feather="more-horizontal"></i></li>

            @if(auth('branch')->user()->can('product.list') || auth('branch')->user()->can('category.list') || auth('branch')->user()->can('unit.list'))
            <li class="nav-item @if(Route::is('branch.product.*') || Route::is('branch.category.*') || Route::is('branch.sub-category.*') || Route::is('branch.sub-sub-category.*') || Route::is('branch.unit.*')) open @endif">
                <a class="d-flex align-items-center" href="#"><i data-feather="box"></i><span class="menu-title text-truncate">Products &amp; Setup</span></a>
                <ul class="menu-content">
                    @if(auth('branch')->user()->can('product.list'))
                    <li class="{{ Route::is('branch.product.*') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.product.index') }}"><i data-feather="circle"></i><span class="menu-item">Product List</span></a>
                    </li>
                    @endif
                    @if(auth('branch')->user()->can('category.list'))
                    <li class="{{ Route::is('branch.category.*') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.category.index') }}"><i data-feather="circle"></i><span class="menu-item">Categories</span></a>
                    </li>
                    @endif
                    @if(auth('branch')->user()->can('sub_category.list'))
                    <li class="{{ Route::is('branch.sub-category.*') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.sub-category.index') }}"><i data-feather="circle"></i><span class="menu-item">Sub Categories</span></a>
                    </li>
                    @endif
                    @if(auth('branch')->user()->can('sub_sub_category.list'))
                    <li class="{{ Route::is('branch.sub-sub-category.*') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.sub-sub-category.index') }}"><i data-feather="circle"></i><span class="menu-item">Sub Sub Categories</span></a>
                    </li>
                    @endif
                    @if(auth('branch')->user()->can('unit.list'))
                    <li class="{{ Route::is('branch.unit.*') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.unit.index') }}"><i data-feather="circle"></i><span class="menu-item">Units</span></a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

{{--             Centralized Purchase Model: Branch Purchases temporarily hidden from sidebar--}}
            @if(auth('branch')->user()->can('inventory_purchase.list'))
            <li class="nav-item @if(Route::is('branch.purchase.*')) open @endif">
                <a class="d-flex align-items-center" href="#"><i data-feather="truck"></i><span class="menu-title text-truncate">Purchases</span></a>
                <ul class="menu-content">
                    <li class="{{ Route::is('branch.purchase.index') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.purchase.index') }}"><i data-feather="circle"></i><span class="menu-item">Purchase List</span></a>
                    </li>
                    @if(auth('branch')->user()->can('inventory_purchase.create'))
                    <li class="{{ Route::is('branch.purchase.create') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.purchase.create') }}"><i data-feather="circle"></i><span class="menu-item">Create Purchase</span></a>
                    </li>
                    @endif
                    <li class="{{ Route::is('branch.purchase.vendor-history') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.purchase.vendor-history') }}"><i data-feather="circle"></i><span class="menu-item">Vendor Due History</span></a>
                    </li>
                </ul>
            </li>
            @endif

            @if(auth('branch')->user()->can('expense.list'))
            <li class="nav-item @if(Route::is('branch.expense-types.*') || Route::is('branch.expenses.*')) open @endif">
                <a class="d-flex align-items-center" href="#"><i data-feather="credit-card"></i><span class="menu-title text-truncate">Expenses</span></a>
                <ul class="menu-content">
                    <li class="{{ Route::is('branch.expense-types.*') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.expense-types.index') }}"><i data-feather="circle"></i><span class="menu-item">Expense Types</span></a>
                    </li>
                    <li class="{{ Route::is('branch.expenses.*') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.expenses.index') }}"><i data-feather="circle"></i><span class="menu-item">Expenses</span></a>
                    </li>
                </ul>
            </li>
            @endif


            @if(auth('branch')->user()->can('stock_transfer.list'))
            <li class="nav-item @if(Route::is('branch.stock-transfer.*')) open @endif">
                <a class="d-flex align-items-center" href="#"><i data-feather="repeat"></i><span class="menu-title text-truncate">Stock Transfers</span></a>
                <ul class="menu-content">
                    <li class="{{ Route::is('branch.stock-transfer.index') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.stock-transfer.index') }}"><i data-feather="circle"></i><span class="menu-item">Transfer Requests</span></a>
                    </li>
                    @if(auth('branch')->user()->can('stock_transfer.create'))
                    <li class="{{ Route::is('branch.stock-transfer.create') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.stock-transfer.create') }}"><i data-feather="circle"></i><span class="menu-item">New Stock Request</span></a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            @if(auth('branch')->user()->can('user.show') || auth('branch')->user()->can('role.show'))
            <li class="navigation-header"><span>Access Control</span><i data-feather="more-horizontal"></i></li>
            <li class="nav-item @if(Route::is('branch.user*') || Route::is('branch.role.*')) open @endif">
                <a class="d-flex align-items-center" href="#"><i data-feather="shield"></i><span class="menu-title text-truncate">Users &amp; Roles</span></a>
                <ul class="menu-content">
                    @if(auth('branch')->user()->can('user.show'))
                    <li class="{{ Route::is('branch.user*') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.user') }}"><i data-feather="circle"></i><span class="menu-item">Branch Users</span></a>
                    </li>
                    @endif
                    @if(auth('branch')->user()->can('role.show'))
                    <li class="{{ Route::is('branch.role.*') ? 'active' : '' }}">
                        <a class="d-flex align-items-center" href="{{ route('branch.role.index') }}"><i data-feather="circle"></i><span class="menu-item">Roles</span></a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif
        </ul>
    </div>
</div>
