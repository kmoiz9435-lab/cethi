<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ setting('company_name', 'Cethi Brother') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=4">
</head>
<body>
@php
    $user = auth()->user();
    $pendingDeposits = \App\Models\SecurityDeposit::whereIn('status', ['pending', 'partial'])->count();
    $pendingOrders = \App\Models\JobOrder::where('status', 'pending')->count();
    $notifCount = $pendingDeposits + $pendingOrders;
    $companyName = setting('company_name', 'Cethi Brother');
@endphp

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 150 44" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="swooshGrad" x1="0" y1="0" x2="1" y2="0">
                            <stop offset="0" stop-color="#c98a1a"/>
                            <stop offset=".35" stop-color="#f6d06a"/>
                            <stop offset=".62" stop-color="#ffe89c"/>
                            <stop offset="1" stop-color="#d99a20"/>
                        </linearGradient>
                    </defs>
                    <path d="M10 36C24 16 60 3 100 6c22 1.6 37 9 43 20-9-7-25-10-44-10-35 0-67 9-89 20Z" fill="url(#swooshGrad)"/>
                    <path d="M14 37c22-12 55-19 88-17" fill="none" stroke="rgba(255,255,255,.35)" stroke-width="1.2" stroke-linecap="round"/>
                </svg>
            </span>
            <h1>{{ $companyName }}</h1>
            <span class="brand-sub">Business Management System</span>
        </div>
        <div class="sidebar-divider"></div>
        <nav class="nav">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                @include('partials.icon', ['name' => 'dashboard']) <span class="nav-label">Dashboard</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            <a class="nav-link {{ request()->routeIs('job-orders.*') ? 'active' : '' }}" href="{{ route('job-orders.index') }}">
                @include('partials.icon', ['name' => 'job']) <span class="nav-label">Job Orders</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            <a class="nav-link {{ request()->routeIs('transport.*', 'vehicles.*') ? 'active' : '' }}" href="{{ route('transport.index') }}">
                @include('partials.icon', ['name' => 'transport']) <span class="nav-label">Transport</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            <a class="nav-link {{ request()->routeIs('port.*') ? 'active' : '' }}" href="{{ route('port.index') }}">
                @include('partials.icon', ['name' => 'port']) <span class="nav-label">Port</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            <a class="nav-link {{ request()->routeIs('deposits.*') ? 'active' : '' }}" href="{{ route('deposits.index') }}">
                @include('partials.icon', ['name' => 'deposits']) <span class="nav-label">Deposits</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            <a class="nav-link {{ request()->routeIs('shipping-lines.*') ? 'active' : '' }}" href="{{ route('shipping-lines.index') }}">
                @include('partials.icon', ['name' => 'lines']) <span class="nav-label">Shipping Lines</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            <a class="nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}" href="{{ route('customers.index') }}">
                @include('partials.icon', ['name' => 'customers']) <span class="nav-label">Customers</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            <a class="nav-link {{ request()->routeIs('investors.*') ? 'active' : '' }}" href="{{ route('investors.index') }}">
                @include('partials.icon', ['name' => 'investors']) <span class="nav-label">Investors</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            <a class="nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}" href="{{ route('expenses.index') }}">
                @include('partials.icon', ['name' => 'expenses']) <span class="nav-label">Expenses</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            <a class="nav-link {{ request()->routeIs('staff.*') ? 'active' : '' }}" href="{{ route('staff.index') }}">
                @include('partials.icon', ['name' => 'staff']) <span class="nav-label">Staff</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            <a class="nav-link {{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}">
                @include('partials.icon', ['name' => 'reports']) <span class="nav-label">Reports</span>
                <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
            </a>
            @if($user->isAdmin())
                <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                    @include('partials.icon', ['name' => 'settings']) <span class="nav-label">Settings</span>
                    <span class="nav-arrow">@include('partials.icon', ['name' => 'chevron-right'])</span>
                </a>
            @endif
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="hamburger" id="sidebarToggle" type="button" aria-label="Menu">
                @include('partials.icon', ['name' => 'menu'])
            </button>

            <form class="search-box" action="{{ route('search') }}" method="GET" role="search">
                @include('partials.icon', ['name' => 'search'])
                <input type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Search here..." autocomplete="off">
            </form>

            <div class="topbar-right">
                <div class="dropdown">
                    <button class="icon-btn" type="button" data-dropdown-toggle aria-label="Notifications">
                        @include('partials.icon', ['name' => 'bell'])
                        @if($notifCount > 0)
                            <span class="bell-badge">{{ $notifCount }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu wide">
                        <div class="dropdown-head">Notifications</div>
                        @if($pendingDeposits > 0)
                            <a class="dropdown-note" href="{{ route('deposits.index', ['status' => 'pending']) }}">
                                <span class="dot"></span>
                                <span><b>{{ $pendingDeposits }}</b> security deposit(s) abhi wapas nahi aaye</span>
                            </a>
                        @endif
                        @if($pendingOrders > 0)
                            <a class="dropdown-note" href="{{ route('job-orders.index', ['status' => 'pending']) }}">
                                <span class="dot" style="background:#3b82f6"></span>
                                <span><b>{{ $pendingOrders }}</b> job order(s) pending hain</span>
                            </a>
                        @endif
                        @if($notifCount === 0)
                            <div class="dropdown-note"><span class="dot" style="background:#22c55e"></span> Koi pending notification nahi hai</div>
                        @endif
                    </div>
                </div>

                <span class="topbar-sep" aria-hidden="true"></span>

                <div class="dropdown">
                    <button class="user-btn" type="button" data-dropdown-toggle>
                        <span class="avatar">@include('partials.icon', ['name' => 'user'])</span>
                        <span class="user-meta">
                            <b>{{ $user->name }}</b>
                            <small>{{ $user->roleLabel() }}</small>
                        </span>
                        <span class="user-caret">@include('partials.icon', ['name' => 'chevron-down'])</span>
                    </button>
                    <div class="dropdown-menu">
                        <div class="dropdown-head">{{ $user->email }}</div>
                        <a class="dropdown-item" href="{{ route('password.form') }}">
                            @include('partials.icon', ['name' => 'key']) Change Password
                        </a>
                        @if($user->isAdmin())
                            <a class="dropdown-item" href="{{ route('settings.index') }}">
                                @include('partials.icon', ['name' => 'settings']) Settings
                            </a>
                        @endif
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item" type="submit">
                                @include('partials.icon', ['name' => 'logout']) Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success">
                    <span>{{ session('success') }}</span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-error">
                    <span>{{ session('error') }}</span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-error">
                    <span>
                        @foreach($errors->all() as $error)
                            {{ $error }}@if(! $loop->last)<br>@endif
                        @endforeach
                    </span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('assets/js/app.js') }}?v=3"></script>
@stack('scripts')
</body>
</html>
