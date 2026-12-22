@can('permission', 'weekly-report')
    <li class="nav-item">
        <a class="nav-link menu-link {{ request()->is('weekly-report*') ? '' : 'collapsed' }}" href="#sidebarWeeklyReport"
            data-bs-toggle="collapse" role="button" aria-expanded="{{ request()->is('weekly-report*') ? 'true' : 'false' }}"
            aria-controls="sidebarWeeklyReport">
            <i class="ri-slideshow-3-line"></i> <span data-key="t-weekly-report">Weekly Report</span>
        </a>
        <div class="collapse menu-dropdown {{ request()->is('weekly-report*') ? 'show' : '' }}" id="sidebarWeeklyReport">
            <ul class="nav nav-sm flex-column">
                @can('permission', 'weekly-report-slideshow')
                    <li class="nav-item">
                        <a href="{{ route('weekly-report.slideshow') }}"
                            class="nav-link menu-link {{ request()->routeIs('weekly-report.slideshow') ? 'active' : '' }}"
                            data-key="t-weekly-slideshow">
                            <i class="bx bx-git-commit fs-12"></i> Slideshow Presentasi
                        </a>
                    </li>
                @endcan

                @can('permission', 'weekly-report-manage')
                    <li class="nav-item">
                        <a href="{{ route('weekly-report.manage') }}"
                            class="nav-link menu-link {{ request()->routeIs('weekly-report.manage') ? 'active' : '' }}"
                            data-key="t-weekly-manage">
                            <i class="bx bx-git-commit fs-12"></i> WFG Throughput
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('weekly-report.plan_actual.manage') }}"
                            class="nav-link menu-link {{ request()->routeIs('weekly-report.plan_actual.manage') ? 'active' : '' }}"
                            data-key="t-weekly-plan-actual">
                            <i class="bx bx-git-commit fs-12"></i> Plan Vs Actual &amp; Lembur
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('weekly-report.wpm_inventory.manage') }}"
                            class="nav-link menu-link {{ request()->routeIs('weekly-report.wpm_inventory.manage') ? 'active' : '' }}"
                            data-key="t-weekly-wpm-inventory">
                            <i class="bx bx-git-commit fs-12"></i> WPM Inventory
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('weekly-report.wrm.manage') }}"
                            class="nav-link menu-link {{ request()->routeIs('weekly-report.wrm.manage') ? 'active' : '' }}"
                            data-key="t-weekly-wrm-manage">
                            <i class="bx bx-git-commit fs-12"></i> WRM Report
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('weekly-report.wlq.manage') }}"
                            class="nav-link menu-link {{ request()->routeIs('weekly-report.wlq.manage') ? 'active' : '' }}"
                            data-key="t-weekly-wlq-manage">
                            <i class="bx bx-git-commit fs-12"></i> WLQ Report
                        </a>
                    </li>
                @endcan
            </ul>
        </div>
    </li>
@endcan
