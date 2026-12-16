<nav class="header-navbar navbar navbar-expand-lg align-items-center floating-nav navbar-light navbar-shadow">
    <div class="navbar-container d-flex content">
        <div class="bookmark-wrapper d-flex align-items-center">
            <ul class="nav navbar-nav d-xl-none">
                <li class="nav-item"><a class="nav-link menu-toggle" href="javascript:void(0);"><i class="ficon" data-feather="menu"></i></a></li>
            </ul>
            <span class="badge badge-light-primary font-weight-bold py-50 px-1 ml-50">
                <i data-feather="git-branch" class="mr-25" style="width: 13px; height: 13px;"></i>
                {{ auth('branch')->user()->branch->name ?? 'Branch' }} ({{ auth('branch')->user()->branch->code ?? '' }})
            </span>
        </div>

        <ul class="nav navbar-nav align-items-center ml-auto">
            @if(auth('admin')->check() && session('impersonating_branch_from_admin'))
            <li class="nav-item mr-1">
                <form action="{{ route('branch.return-to-admin') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i data-feather="corner-up-left" class="mr-25"></i> Return to Admin
                    </button>
                </form>
            </li>
            @endif
            @if(auth('branch')->user()->can('pos_order.create'))
            <li class="nav-item d-none d-lg-block mr-2">
                <a href="{{ route('branch.pos') }}" class="btn btn-primary btn-sm" target="_blank">
                    <i data-feather="shopping-cart"></i> POS Sale
                </a>
            </li>
            @endif
            <li class="nav-item dropdown dropdown-user">
                <a class="nav-link dropdown-toggle dropdown-user-link" id="dropdown-user" href="javascript:void(0);" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <div class="user-nav d-sm-flex d-none">
                        <span class="user-name font-weight-bolder">{{ auth('branch')->user()->name ?? '' }}</span>
                        <span class="user-status">{{ auth('branch')->user()->getRoleNames()->first() ?? 'Branch Staff' }}</span>
                    </div>
                    <span class="avatar">
                        @if(auth('branch')->user()->image)
                            <img class="round" src="{{ asset(config('imagepath.profile') . auth('branch')->user()->image) }}" alt="avatar" height="40" width="40">
                        @else
                            <img class="round" src="{{ asset('admin') }}/app-assets/images/portrait/small/avatar-s-11.jpg" alt="avatar" height="40" width="40">
                        @endif
                        <span class="avatar-status-online"></span>
                    </span>
                </a>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdown-user">
                    <a class="dropdown-item" href="{{ route('branch.profile.edit') }}"><i class="mr-50" data-feather="user"></i> Profile</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="#" onclick="event.preventDefault(); document.getElementById('branch-logout-form').submit();">
                        <i class="mr-50" data-feather="power"></i> {{ __('Logout') }}
                    </a>
                    <form id="branch-logout-form" action="{{ route('branch.logout') }}" method="POST" class="d-none">@csrf</form>
                </div>
            </li>
        </ul>
    </div>
</nav>
