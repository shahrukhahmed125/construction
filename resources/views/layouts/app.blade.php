<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'OD Construction') }}</title>

    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('od_theme');
                if (savedTheme === 'dark' || savedTheme === 'light') {
                    document.documentElement.setAttribute('data-bs-theme', savedTheme);
                }
            } catch (e) {
                // Ignore storage errors
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/design-system.css') }}?v={{ filemtime(public_path('assets/css/design-system.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<script>
    (function () {
        try {
            if (localStorage.getItem('od_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
                document.body.classList.add('od-sidebar-collapsed');
            }
        } catch (e) {
            // Ignore storage errors
        }
    })();
</script>

@php
    $odModule = match (true) {
        request()->routeIs('dashboard') => 'dashboard',
        request()->routeIs('projects.*') => 'projects',
        request()->routeIs('sites.*') => 'sites',
        request()->routeIs('daily-logs.*') => 'daily-logs',
        request()->routeIs('media.*') => 'media',
        request()->routeIs('stages.*') => 'stages',
        request()->routeIs('timelines.*') => 'timelines',
        request()->routeIs('requests.*') => 'requests',
        request()->routeIs('demands.*') => 'demands',
        request()->routeIs('utilizations.*') => 'utilizations',
        request()->routeIs('reports.*') => 'reports',
        request()->routeIs('users.*', 'profile.*') => 'access',
        default => 'app',
    };

    $odMobileMoreActive = request()->routeIs(
        'projects.*', 'media.*', 'stages.*', 'timelines.*',
        'demands.*', 'utilizations.*', 'reports.*', 'users.*', 'profile.*'
    );
@endphp

<div class="od-shell" data-module="{{ $odModule }}">
    {{-- Mobile Backdrop --}}
    <div id="odSidebarBackdrop" class="od-sidebar-backdrop"></div>

    {{-- Sidebar Navigation --}}
    <aside id="odSidebar" class="od-sidebar" aria-label="Primary Navigation">
        <div class="od-sidebar-brand">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center text-decoration-none overflow-hidden">
                <span class="od-brand-mark">OD</span>
                <span class="od-brand-text">
                    <span class="od-brand-title">Construction</span>
                    <span class="od-brand-subtitle">Operations Suite</span>
                </span>
            </a>
            <button type="button" id="odSidebarClose" class="btn btn-sm btn-light border d-lg-none p-1" aria-label="Close navigation">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="od-sidebar-nav">
            <div class="od-nav-section">Overview</div>
            <a href="{{ route('dashboard') }}" class="od-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" data-tone="primary" title="Executive Dashboard">
                <span class="od-nav-icon"><i class="bi bi-grid-1x2-fill"></i></span>
                <span>Executive Dashboard</span>
            </a>

            <div class="od-nav-section">Site Operations</div>
            <a href="{{ route('projects.index') }}" class="od-nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" data-tone="indigo" title="Construction Projects">
                <span class="od-nav-icon"><i class="bi bi-folder2-open"></i></span>
                <span>Construction Projects</span>
            </a>
            <a href="{{ route('sites.index') }}" class="od-nav-link {{ request()->routeIs('sites.*') ? 'active' : '' }}" data-tone="teal" title="Construction Sites">
                <span class="od-nav-icon"><i class="bi bi-buildings"></i></span>
                <span>Construction Sites</span>
            </a>
            <a href="{{ route('daily-logs.index') }}" class="od-nav-link {{ request()->routeIs('daily-logs.*') ? 'active' : '' }}" data-tone="cyan" title="Daily Progress Logs">
                <span class="od-nav-icon"><i class="bi bi-journal-check"></i></span>
                <span>Daily Progress Logs</span>
            </a>
            <a href="{{ route('media.index') }}" class="od-nav-link {{ request()->routeIs('media.*') ? 'active' : '' }}" data-tone="purple" title="Media Gallery">
                <span class="od-nav-icon"><i class="bi bi-images"></i></span>
                <span>Media Gallery</span>
            </a>

            <div class="od-nav-section">Planning &amp; Workflow</div>
            <a href="{{ route('stages.index') }}" class="od-nav-link {{ request()->routeIs('stages.*') ? 'active' : '' }}" data-tone="violet" title="Construction Stages">
                <span class="od-nav-icon"><i class="bi bi-diagram-3"></i></span>
                <span>Construction Stages</span>
            </a>
            <a href="{{ route('timelines.index') }}" class="od-nav-link {{ request()->routeIs('timelines.*') ? 'active' : '' }}" data-tone="blue" title="Phase Timelines">
                <span class="od-nav-icon"><i class="bi bi-calendar3-range"></i></span>
                <span>Phase Timelines</span>
            </a>
            <a href="{{ route('requests.index') }}" class="od-nav-link {{ request()->routeIs('requests.*') ? 'active' : '' }}" data-tone="amber" title="Site Requests">
                <span class="od-nav-icon"><i class="bi bi-inbox-fill"></i></span>
                <span>Site Requests</span>
                @if(($pendingRequestsBadge ?? 0) > 0)
                    <span class="od-nav-badge">{{ $pendingRequestsBadge }}</span>
                @endif
            </a>

            <div class="od-nav-section">ERP Linked Controls</div>
            <a href="{{ route('demands.index') }}" class="od-nav-link {{ request()->routeIs('demands.*') ? 'active' : '' }}" data-tone="green" title="Demands">
                <span class="od-nav-icon"><i class="bi bi-receipt-cutoff"></i></span>
                <span>Demands</span>
            </a>
            <a href="{{ route('utilizations.index') }}" class="od-nav-link {{ request()->routeIs('utilizations.*') ? 'active' : '' }}" data-tone="teal" title="Utilizations">
                <span class="od-nav-icon"><i class="bi bi-clipboard2-data"></i></span>
                <span>Utilizations</span>
            </a>

            <div class="od-nav-section">Analytics &amp; Access</div>
            <a href="{{ route('reports.index') }}" class="od-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" data-tone="cyan" title="Operational Reports">
                <span class="od-nav-icon"><i class="bi bi-bar-chart-line"></i></span>
                <span>Operational Reports</span>
            </a>
            <a href="{{ route('users.index') }}" class="od-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" data-tone="indigo" title="Users & Site Access">
                <span class="od-nav-icon"><i class="bi bi-people"></i></span>
                <span>Users &amp; Site Access</span>
            </a>
        </nav>

        <div class="od-sidebar-footer d-flex align-items-center justify-content-between">
            <span class="od-sidebar-footer-text">Central ERP: <strong class="text-warning">Deferred</strong></span>
            <span class="font-mono-code">v1.0</span>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="od-main">
        <header class="od-topbar">
            <div class="d-flex align-items-center gap-2 flex-grow-1">
                <button type="button" id="odSidebarToggle" class="od-icon-btn d-lg-none" aria-label="Open navigation">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <span class="od-topbar-brand d-sm-none">
                    <span class="od-topbar-brand-mark">OD</span>
                    <span class="od-topbar-brand-text">Construction</span>
                </span>
                <button type="button" id="odSidebarMiniToggle" class="od-icon-btn d-none d-lg-inline-flex" aria-label="Toggle compact sidebar" title="Toggle sidebar">
                    <i class="bi bi-layout-sidebar-inset"></i>
                </button>
                <form class="od-topbar-search d-none d-sm-block ms-1" role="search" action="{{ route('sites.index') }}" method="get">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" class="form-control" placeholder="Search sites, logs, requests, demands..." aria-label="Global search">
                </form>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('daily-logs.create') }}" class="btn btn-primary btn-sm d-none d-md-inline-flex">
                    <i class="bi bi-plus-lg"></i>
                    <span>Log Daily Progress</span>
                </a>

                {{-- Light / Dark Theme Toggle --}}
                <button type="button" id="odThemeToggle" class="od-icon-btn" aria-label="Toggle color theme" title="Toggle light/dark mode">
                    <i class="bi bi-moon" data-theme-icon></i>
                </button>

                {{-- Notifications Dropdown --}}
                @php
                    $topbarNotifications = $topbarNotifications ?? collect();
                @endphp
                <div class="dropdown">
                    <button class="od-icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        @if($topbarNotifications->isNotEmpty())
                            <span class="od-notif-dot"></span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm border p-0" style="width: 340px;">
                        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-semibold small">Notifications</span>
                            @if($topbarNotifications->isNotEmpty())
                                <span class="od-badge od-badge-primary">{{ $topbarNotifications->count() }} New</span>
                            @endif
                        </div>
                        @forelse($topbarNotifications as $notification)
                            <a href="{{ $notification['url'] }}" class="list-group-item list-group-item-action py-2 px-3">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="od-badge od-badge-{{ $notification['tone'] === 'danger' ? 'danger' : ($notification['tone'] === 'warning' ? 'warning' : 'info') }} mt-1" style="font-size:0.625rem;">{{ strtoupper($notification['tone']) }}</span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-truncate">{{ $notification['title'] }}</div>
                                        <div class="text-muted text-truncate" style="font-size: 0.75rem;">{{ $notification['text'] }}</div>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="px-3 py-4 text-center text-muted small">
                                <i class="bi bi-bell-slash d-block mb-1" style="font-size: 1.25rem;"></i>
                                You're all caught up — no pending alerts.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- User Profile Menu --}}
                @php
                    $topbarUser = auth()->user();
                    $topbarInitials = collect(explode(' ', trim($topbarUser?->name ?? 'U')))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
                @endphp
                <div class="dropdown">
                    <button class="od-profile-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        @if(!empty($topbarUser?->avatar_url))
                            <img src="{{ $topbarUser->avatar_url }}" alt="{{ $topbarUser->name }}" class="rounded-circle" style="width: 28px; height: 28px; object-fit: cover;">
                        @else
                            <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px; font-size: 0.72rem;">
                                {{ $topbarInitials }}
                            </span>
                        @endif
                        <span class="d-none d-md-inline text-start lh-1">
                            <span class="d-block fw-semibold text-truncate" style="font-size: 0.8rem; max-width: 140px;">{{ $topbarUser?->name ?? 'Account' }}</span>
                            <span class="d-block text-muted" style="font-size: 0.6875rem;">{{ $topbarUser?->role ?? '' }}</span>
                        </span>
                        <i class="bi bi-chevron-down small text-muted"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border small">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold">{{ $topbarUser?->name }}</div>
                            <div class="text-muted">{{ $topbarUser?->email }}</div>
                            @if($topbarUser?->erp_user_id)
                                <div class="text-muted font-mono-code" style="font-size: 0.7rem;">{{ $topbarUser->erp_user_id }}</div>
                            @endif
                        </li>
                        <li><a class="dropdown-item py-2" href="{{ route('profile.show') }}"><i class="bi bi-person-gear me-2"></i>Profile Settings</a></li>
                        <li><a class="dropdown-item py-2" href="{{ route('users.index') }}"><i class="bi bi-shield-check me-2"></i>Site Access &amp; Roles</a></li>
                        <li><a class="dropdown-item py-2" href="{{ route('reports.index') }}"><i class="bi bi-file-earmark-bar-graph me-2"></i>Operational Reports</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="post" class="m-0">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="od-content">
            @php($flashError = collect([session('error')])->merge($errors->all())->filter()->implode(' '))
            @if(session('success') || $flashError)
                <div id="odFlashToasts"
                     @if(session('success')) data-success="{{ session('success') }}" @endif
                     @if($flashError) data-error="{{ $flashError }}" @endif
                     hidden></div>
            @endif
            @yield('content')
        </main>

        <footer class="od-footer">
            <div>&copy; {{ date('Y') }} <strong>{{ config('app.name', 'OD Construction') }}</strong> &middot; Construction Operations Suite</div>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('reports.index') }}" class="text-decoration-none text-muted">Reports</a>
                <a href="{{ route('timelines.index') }}" class="text-decoration-none text-muted">Timelines</a>
                <span class="font-mono-code">Bootstrap 5.3</span>
            </div>
        </footer>
    </div>

    {{-- Mobile Bottom Navigation --}}
    <nav class="od-bottom-nav d-lg-none" aria-label="Mobile navigation">
        <span class="od-bottom-nav-thumb" aria-hidden="true"></span>
        <a href="{{ route('dashboard') }}" class="od-bottom-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
            <span class="od-bottom-nav-icon"><i class="bi bi-grid-1x2-fill"></i></span>
            <span class="od-bottom-nav-label">Home</span>
        </a>
        <a href="{{ route('sites.index') }}" class="od-bottom-nav-item {{ request()->routeIs('sites.*') ? 'active' : '' }}" @if(request()->routeIs('sites.*')) aria-current="page" @endif>
            <span class="od-bottom-nav-icon"><i class="bi bi-buildings"></i></span>
            <span class="od-bottom-nav-label">Sites</span>
        </a>
        <a href="{{ route('daily-logs.index') }}" class="od-bottom-nav-item {{ request()->routeIs('daily-logs.*') ? 'active' : '' }}" @if(request()->routeIs('daily-logs.*')) aria-current="page" @endif>
            <span class="od-bottom-nav-icon"><i class="bi bi-journal-check"></i></span>
            <span class="od-bottom-nav-label">Logs</span>
        </a>
        <a href="{{ route('requests.index') }}" class="od-bottom-nav-item {{ request()->routeIs('requests.*') ? 'active' : '' }}" @if(request()->routeIs('requests.*')) aria-current="page" @endif>
            <span class="od-bottom-nav-icon">
                <i class="bi bi-inbox"></i>
                @if(($pendingRequestsBadge ?? 0) > 0)
                    <span class="od-bottom-nav-badge">{{ $pendingRequestsBadge }}</span>
                @endif
            </span>
            <span class="od-bottom-nav-label">Requests</span>
        </a>
        <button type="button" class="od-bottom-nav-item {{ $odMobileMoreActive ? 'active' : '' }}" data-sidebar-open aria-controls="odSidebar" aria-expanded="false">
            <span class="od-bottom-nav-icon"><i class="bi bi-grid-3x3-gap"></i></span>
            <span class="od-bottom-nav-label">More</span>
        </button>
    </nav>
</div>

{{-- Toast Container --}}
<div id="odToastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;"></div>

{{-- Global Confirmation Modal --}}
<div class="modal fade" id="odConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content shadow">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="od-confirm-icon" data-confirm-icon>
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </span>
                    <h5 class="modal-title fw-bold fs-6 mb-0" data-confirm-title>Confirm Action</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-secondary" data-confirm-message>
                Are you sure you want to proceed?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" data-confirm-submit>Confirm</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script type="module" src="{{ asset('assets/js/app.js') }}?v={{ filemtime(public_path('assets/js/app.js')) }}"></script>
<script type="module" src="{{ asset('assets/js/charts.js') }}?v={{ filemtime(public_path('assets/js/charts.js')) }}"></script>
@stack('scripts')
</body>
</html>
