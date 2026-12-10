@can('permission', 'master-kempu')
    <li class="nav-item">
        <a href="{{ route('kempu.master.index') }}"
            class="nav-link menu-link {{ request()->routeIs('kempu.master.index') ? 'active' : '' }}">
            <i class="ri-database-2-line"></i> <span data-key="t-tkbm">Master Kempu</span>
        </a>
    </li>
    {{-- <li class="nav-item">
        <a class="nav-link menu-link {{ request()->is('kempu*') ? 'active' : '' }}" href="#sidebarMasterKempu"
            data-bs-toggle="collapse" role="button" aria-expanded="{{ request()->is('kempu*') ? 'true' : 'false' }}"
            aria-controls="sidebarMasterKempu">
            <i class="ri-database-2-line"></i>
            <span data-key="t-kempu">Master Kempu</span>
        </a>

        <div class="collapse menu-dropdown {{ request()->is('kempu*') ? 'show' : '' }}" id="sidebarMasterKempu">
            <ul class="nav nav-sm flex-column">
                <li class="nav-item">
                    <a href="{{ route('kempu.master.index') }}"
                        class="nav-link {{ request()->routeIs('kempu.master.*') ? 'active' : '' }}"
                        data-key="t-master-kempu">
                        <i class="bx bx-git-commit fs-12"></i><span>Master Kempu</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('kempu.traceability.index') }}"
                        class="nav-link {{ request()->routeIs('kempu.traceability.*') ? 'active' : '' }}"
                        data-key="t-trace-kempu">
                        <i class="bx bx-git-commit fs-12"></i><span>Tracebility</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('kempu.qc.index') }}"
                        class="nav-link {{ request()->routeIs('kempu.qc.*') ? 'active' : '' }}"
                        data-key="t-qc-kempu">
                        <i class="bx bx-git-commit fs-12"></i><span>QC</span>
                    </a>
                </li>
            </ul>
        </div>
    </li> --}}
@endcan
@php
    $isKempuForceAdmin = auth()->check() && (
        auth()->user()->hasRole('super-admin') ||
        auth()->user()->hasRole('admin') ||
        auth()->user()->hasPermission('super-admin') ||
        (bool) (auth()->user()->is_admin ?? false)
    );
@endphp
@if ($isKempuForceAdmin)
    <li class="nav-item">
        <a class="nav-link menu-link {{ request()->routeIs('kempu.admin_force.*') ? 'active' : '' }}"
            href="#sidebarKempuAdminForce" data-bs-toggle="collapse" role="button"
            aria-expanded="{{ request()->routeIs('kempu.admin_force.*') ? 'true' : 'false' }}"
            aria-controls="sidebarKempuAdminForce">
            <i class="ri-shield-flash-line text-danger"></i>
            <span>Admin Force Kempu</span>
        </a>
        <div class="collapse menu-dropdown {{ request()->routeIs('kempu.admin_force.*') ? 'show' : '' }}"
            id="sidebarKempuAdminForce">
            <ul class="nav nav-sm flex-column">
                <li class="nav-item">
                    <a href="{{ route('kempu.admin_force.index') }}"
                        class="nav-link {{ request()->routeIs('kempu.admin_force.index') ? 'active' : '' }}">
                        <i class="bx bx-git-commit fs-12"></i><span>Force Step &amp; Reused</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('kempu.admin_force.rollback_photos.index') }}"
                        class="nav-link {{ request()->routeIs('kempu.admin_force.rollback_photos*') ? 'active' : '' }}">
                        <i class="bx bx-git-commit fs-12"></i><span>Rollback &amp; Foto Filling</span>
                    </a>
                </li>
            </ul>
        </div>
    </li>
@endif
