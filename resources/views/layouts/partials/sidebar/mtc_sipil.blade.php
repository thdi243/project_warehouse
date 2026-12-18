@can('permission', 'mtc-sipil-menu')
    <li class="nav-item">
        <a class="nav-link menu-link {{ request()->routeIs('mtc.sipil.*') ? '' : 'collapsed' }}" href="#sidebarMtcSipil"
            data-bs-toggle="collapse" role="button" aria-expanded="{{ request()->routeIs('mtc.sipil.*') ? 'true' : 'false' }}"
            aria-controls="sidebarMtcSipil">
            <i class="mdi mdi-office-building-cog-outline"></i> <span data-key="t-mtc-sipil">Mtc Sipil</span>
        </a>
        <div class="collapse menu-dropdown {{ request()->routeIs('mtc.sipil.*') ? 'show' : '' }}" id="sidebarMtcSipil">
            <ul class="nav nav-sm flex-column">
                @can('permission', 'mtc-sipil-form')
                    <li class="nav-item">
                        <a href="{{ route('mtc.sipil.form.index') }}"
                            class="nav-link {{ request()->routeIs('mtc.sipil.form.*') ? 'active' : '' }}"
                            data-key="t-mtc-sipil-form">
                            <i class="bx bx-git-commit fs-12"></i> Form Inspeksi Sipil
                        </a>
                    </li>
                @endcan
                @can('permission', 'mtc-sipil-data')
                    <li class="nav-item">
                        <a href="{{ route('mtc.sipil.data.index') }}"
                            class="nav-link {{ request()->routeIs('mtc.sipil.data.*') ? 'active' : '' }}"
                            data-key="t-mtc-sipil-data">
                            <i class="bx bx-git-commit fs-12"></i> Data Inspeksi Sipil
                        </a>
                    </li>
                @endcan
                @can('permission', 'mtc-sipil-approval')
                    <li class="nav-item">
                        <a href="{{ route('mtc.sipil.approval.index') }}"
                            class="nav-link {{ request()->routeIs('mtc.sipil.approval.*') ? 'active' : '' }}"
                            data-key="t-mtc-sipil-approval">
                            <i class="bx bx-git-commit fs-12"></i> Approval Sipil
                        </a>
                    </li>
                @endcan
                @can('permission', 'mtc-sipil-agenda')
                    <li class="nav-item">
                        <a href="{{ route('mtc.sipil.agenda.index') }}"
                            class="nav-link {{ request()->routeIs('mtc.sipil.agenda.*') ? 'active' : '' }}"
                            data-key="t-mtc-sipil-agenda">
                            <i class="bx bx-git-commit fs-12"></i> Agenda Sipil
                        </a>
                    </li>
                @endcan
            </ul>
        </div>
    </li>
@endcan
