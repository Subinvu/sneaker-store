@hasSection('breadcrumb')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0 small">
            <li class="breadcrumb-item">
                <a href="{{ route('admin.dashboard') }}" class="text-muted">Admin</a>
            </li>
            @yield('breadcrumb')
        </ol>
    </nav>
@endif
