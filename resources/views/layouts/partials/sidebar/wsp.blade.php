@can('permission', 'wsp-menu')
    <li class="nav-item">
        <a class="nav-link menu-link {{ request()->routeIs('stock.*') || request()->routeIs('wsp.stock_opname.*') ? '' : 'collapsed' }}"
            href="#sideBarRak" data-bs-toggle="collapse" role="button"
            aria-expanded="{{ request()->routeIs('stock.*') || request()->routeIs('wsp.stock_opname.*') ? 'true' : 'false' }}"
            aria-controls="sideBarRak">
            <i class="mdi mdi-package-variant"></i><span data-key="t-stock">WSP</span>
        </a>
        <div class="collapse menu-dropdown {{ request()->routeIs('stock.*') || request()->routeIs('wsp.stock_opname.*') ? 'show' : '' }}"
            id="sideBarRak">
            <ul class="nav nav-sm flex-column">
                @can('permission', 'wsp-stock-location')
                    <li class="nav-item">
                        <a href="{{ route('stock.stock-location') }}"
                            class="nav-link menu-link {{ request()->routeIs('stock.stock-location') ? 'active' : '' }}">
                            <i class="bx bx-git-commit fs-12"></i> <span data-key="t-stock-gula">Stock
                                Location</span>
                        </a>
                    </li>
                @endcan
                @can('permission', 'wsp-soh')
                    <li class="nav-item">
                        <a href="{{ route('stock.stock-on-hand') }}"
                            class="nav-link menu-link {{ request()->routeIs('stock.stock-on-hand') ? 'active' : '' }}">
                            <i class="bx bx-git-commit fs-12"></i> <span data-key="t-stock-gula">Stock On
                                Hand</span>
                        </a>
                    </li>
                @endcan

                @can('permission', 'wsp-form-pr')
                    <li class="nav-item">
                        <a href="{{ url('/app/purchase-requesition/form') }}" target="_blank"
                            class="nav-link menu-link {{ request()->Is('/app/purchase-requesition/form') ? 'active' : '' }}">
                            <i class="bx bx-git-commit fs-12"></i> <span data-key="t-stock-gula">Form
                                PR</span>
                        </a>
                    </li>
                @endcan
                {{-- @can('permission', 'wsp-riwayat-pr')
                    <li class="nav-item">
                        <a href="{{ route('stock.pr.history') }}"
                            class="nav-link menu-link {{ request()->routeIs('stock.pr.history') ? 'active' : '' }}">
                            <i class="bx bx-git-commit fs-12"></i>Riwayat PR</a>
                    </li>
                @endcan --}}
                @can('permission', 'wsp-data-pr')
                    <li class="nav-item">
                        <a href="{{ route('stock.pr.index') }}"
                            class="nav-link menu-link {{ request()->routeIs('stock.pr.index') ? 'active' : '' }}">
                            <i class="bx bx-git-commit fs-12"></i>Data PR</a>
                    </li>
                @endcan
                @if (Auth::user()->hasAnyPermission(['wsp-report-pr', 'wsp-riwayat-pr']) || Auth::user()->jabatan == 'admin')
                    <li class="nav-item">
                        <a href="{{ route('stock.pr.report') }}"
                            class="nav-link menu-link {{ request()->routeIs('stock.pr.report') ? 'active' : '' }}">
                            <i class="bx bx-git-commit fs-12"></i>Riwayat & Report PR</a>
                    </li>
                @endif
                @can('permission', 'wsp-approval-pr')
                    <li class="nav-item">
                        <a href="{{ route('stock.pr.approval') }}"
                            class="nav-link menu-link {{ request()->routeIs('stock.pr.approval') ? 'active' : '' }}">
                            <i class="bx bx-git-commit fs-12"></i>Approval PR
                        </a>
                    </li>
                @endcan

                @can('permission', 'wsp-incoming')
                    <li class="nav-item">
                        <a href="{{ route('stock.move.incoming.index') }}"
                            class="nav-link menu-link {{ request()->routeIs('stock.move.incoming.index') ? 'active' : '' }}">
                            <i class="bx bx-git-commit fs-12"></i>Incoming
                        </a>
                    </li>
                @endcan
                @can('permission', 'wsp-outgoing')
                    <li class="nav-item">
                        <a href="{{ route('stock.move.outgoing.index') }}"
                            class="nav-link menu-link {{ request()->routeIs('stock.move.outgoing.index') ? 'active' : '' }}">
                            <i class="bx bx-git-commit fs-12"></i>Outgoing
                        </a>
                    </li>
                @endcan

                {{-- MRP Sparepart WSP --}}
                @can('permission', 'wsp-mrp-menu')
                    <li class="nav-item">
                        <a href="#sidebarWSPMrp" data-bs-toggle="collapse" role="button"
                            class="nav-link {{ request()->routeIs('stock.mrp.*') ? '' : 'collapsed' }}"
                            aria-expanded="{{ request()->routeIs('stock.mrp.*') ? 'true' : 'false' }}"
                            aria-controls="sidebarWSPMrp">
                            <i class="bx bx-git-commit fs-12"></i> MRP Sparepart
                        </a>
                        <div class="collapse menu-dropdown {{ request()->routeIs('stock.mrp.*') ? 'show' : '' }}"
                            id="sidebarWSPMrp">
                            <ul class="nav nav-sm flex-column">
                                @can('permission', 'wsp-mrp-master')
                                    <li class="nav-item">
                                        <a href="{{ route('stock.mrp.master') }}"
                                            class="nav-link {{ request()->routeIs('stock.mrp.master') ? 'active' : '' }}">
                                            <i class="bx bx-git-commit fs-12"></i> Master MRP
                                        </a>
                                    </li>
                                @endcan
                                @can('permission', 'wsp-mrp-request')
                                    <li class="nav-item">
                                        <a href="{{ route('stock.mrp.request') }}"
                                            class="nav-link {{ request()->routeIs('stock.mrp.request') && !request()->routeIs('stock.mrp.request.history') ? 'active' : '' }}">
                                            <i class="bx bx-git-commit fs-12"></i> Pengajuan MRP
                                        </a>
                                    </li>
                                @endcan
                                @can('permission', 'wsp-mrp-history')
                                    <li class="nav-item">
                                        <a href="{{ route('stock.mrp.request.history') }}"
                                            class="nav-link {{ request()->routeIs('stock.mrp.request.history') ? 'active' : '' }}">
                                            <i class="bx bx-git-commit fs-12"></i> Riwayat Pengajuan MRP
                                        </a>
                                    </li>
                                @endcan
                                @can('permission', 'wsp-mrp-approval')
                                    <li class="nav-item">
                                        <a href="{{ route('stock.mrp.approval') }}"
                                            class="nav-link {{ request()->routeIs('stock.mrp.approval') ? 'active' : '' }}">
                                            <i class="bx bx-git-commit fs-12"></i> Approval MRP
                                        </a>
                                    </li>
                                @endcan
                                @can('permission', 'wsp-mrp-execution')
                                    <li class="nav-item">
                                        <a href="{{ route('stock.mrp.wsp-execution') }}"
                                            class="nav-link {{ request()->routeIs('stock.mrp.wsp-execution') ? 'active' : '' }}">
                                            <i class="bx bx-git-commit fs-12"></i> Eksekusi SAP (WSP)
                                        </a>
                                    </li>
                                @endcan
                                @can('permission', 'wsp-mrp-monthly')
                                    <li class="nav-item">
                                        <a href="{{ route('stock.mrp.monthly') }}"
                                            class="nav-link {{ request()->routeIs('stock.mrp.monthly') ? 'active' : '' }}">
                                            <i class="bx bx-git-commit fs-12"></i> PR & Reservasi 3 Bulan
                                        </a>
                                    </li>
                                @endcan
                                @can('permission', 'only-admin')
                                    <li class="nav-item">
                                        <a href="{{ route('stock.mrp.config') }}"
                                            class="nav-link {{ request()->routeIs('stock.mrp.config') ? 'active' : '' }}">
                                            <i class="bx bx-git-commit fs-12"></i> Matrix Approval
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                @endcan

                @can('permission', 'stock-opname-wsp')
                    <li class="nav-item">
                        <a href="#sidebarWSPSo" data-bs-toggle="collapse" role="button"
                            class="nav-link {{ request()->routeIs('wsp.stock_opname.*') ? '' : 'collapsed' }}"
                            aria-expanded="{{ request()->routeIs('wsp.stock_opname.*') ? 'true' : 'false' }}"
                            aria-controls="sidebarWSPSo">
                            <i class="bx bx-git-commit fs-12"></i> Stock Opname
                        </a>
                        <div class="collapse menu-dropdown {{ request()->routeIs('wsp.stock_opname.*') ? 'show' : '' }}"
                            id="sidebarWSPSo">
                            <ul class="nav nav-sm flex-column">
                                @can('permission', 'stock-opname-wsp-upload')
                                    <li class="nav-item">
                                        <a href="{{ route('wsp.stock_opname.soh') }}"
                                            class="nav-link {{ request()->routeIs('wsp.stock_opname.soh') ? 'active' : '' }}">
                                            <i class="bx bx-git-commit fs-12"></i>SOH Upload
                                        </a>
                                    </li>
                                @endcan
                                @can('permission', 'stock-opname-wsp-form')
                                    <li class="nav-item">
                                        <a href="{{ route('wsp.stock_opname.form') }}"
                                            class="nav-link {{ request()->routeIs('wsp.stock_opname.form') ? 'active' : '' }}">
                                            <i class="bx bx-git-commit fs-12"></i> SO Form
                                        </a>
                                    </li>
                                @endcan
                                @can('permission', 'stock-opname-wsp-report')
                                    <li class="nav-item">
                                        <a href="{{ route('wsp.stock_opname.report') }}"
                                            class="nav-link {{ request()->routeIs('wsp.stock_opname.report') ? 'active' : '' }}">
                                            <i class="bx bx-git-commit fs-12"></i> SO Report
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                @endcan
            </ul>
        </div>
    </li>
@endcan
