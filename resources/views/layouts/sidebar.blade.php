<aside class="main-sidebar sidebar-dark-primary elevation-4">

    <!-- Brand / Logo -->
    <div class="sidebar">

        <div class="user-panel mt-3 pb-3 mb-3 d-flex align-items-center border-bottom border-secondary">
            <div class="image">
                <img src="{{ asset('faviconn.png') }}" alt="Logo" height="100" width="100">
            </div>
            <div class="info ml-2">
                <a href="{{ url('/') }}" class="d-block font-weight-bold text-light"
                    style="font-size: 1.05rem; letter-spacing: .5px;">
                    WAREHOUSE
                </a>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                data-accordion="false">

                <li class="nav-item">
                    <a href="{{ url('/') }}"
                        class="nav-link {{ request()->is('stok', 'stok/*') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa-solid fa-home"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                <li class="nav-header text-uppercase text-secondary"
                    style="font-size: .7rem; letter-spacing: 1px; padding-top: 1rem;">
                    Transaksi
                </li>

                <li class="nav-item">
                    <a href="{{ route('in.index') }}"
                        class="nav-link {{ request()->is('in', 'in/*') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa-solid fa-arrow-right-to-bracket"></i>
                        <p>Inbound</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('out.index') }}"
                        class="nav-link {{ request()->is('out', 'out/*') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa-solid fa-arrow-right-from-bracket"></i>
                        <p>Outbound</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('sisa.index') }}"
                        class="nav-link {{ request()->is('sisa', 'sisa/*') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa-solid fa-rotate-left"></i>
                        <p>In Return</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('move.index') }}"
                        class="nav-link {{ request()->is('move', 'move/*') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa-solid fa-right-left"></i>
                        <p>Stock Movement</p>
                    </a>
                </li>

                @if (\App\Services\Warehouse\Akses::bolehKelolaUser())
                    <li class="nav-item">
                        <a href="{{ route('koreksi.index') }}"
                            class="nav-link {{ request()->routeIs('koreksi.*') ? 'active' : '' }}" text-light>
                            <i class="nav-icon fa fa-pen-to-square"></i>
                            <p>Adjustment</p>
                        </a>
                    </li>
                @endif

                <li class="nav-header text-uppercase text-secondary"
                    style="font-size: .7rem; letter-spacing: 1px; padding-top: 1rem;">
                    Tracing
                </li>


                <li class="nav-item">
                    <a href="{{ route('riwayat.index') }}"
                        class="nav-link {{ request()->is('riwayat', 'riwayat/*') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa-solid fa-clock-rotate-left"></i>
                        <p>History</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('chat') }}"
                        class="nav-link {{ request()->is('chat') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa-solid fa-robot"></i>
                        <p>Asisten</p>
                    </a>
                </li>

                @if (\App\Services\Warehouse\Akses::bolehKelolaUser())
                    <li class="nav-item">
                        <a href="{{ route('log.index') }}"
                            class="nav-link {{ request()->is('log', 'log/*') ? 'active' : '' }} text-light">
                            <i class="nav-icon fa-solid fa-list-check"></i>
                            <p>Log Aktivitas</p>
                        </a>
                    </li>
                @endif

                <li class="nav-header text-uppercase text-secondary"
                    style="font-size: .7rem; letter-spacing: 1px; padding-top: 1rem;">
                    Master
                </li>


                <li class="nav-item">
                    <a href="{{ route('item.index') }}"
                        class="nav-link {{ request()->is('item', 'item/*') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa-solid fa-tags"></i>
                        <p>Item</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('tujuan.index') }}"
                        class="nav-link {{ request()->routeIs('tujuan.*') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa fa-location-dot"></i>
                        <p>Tujuan</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('pid.index') }}"
                        class="nav-link {{ request()->routeIs('pid.*') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa fa-layer-group"></i>
                        <p>PID</p>
                    </a>
                </li>

                {{-- <li class="nav-item">
                    <a href="{{ route('mover.index') }}"
                        class="nav-link {{ request()->routeIs('mover.*') ? 'active' : '' }} text-light">
                        <i class="nav-icon fa fa-dolly-flatbed	"></i>
                        <p>Mover</p>
                    </a>
                </li> --}}

                @if (\App\Services\Warehouse\Akses::bolehKelolaUser())
                    <li class="nav-item">
                        <a href="{{ route('user.index') }}"
                            class="nav-link {{ request()->routeIs('user.*') ? 'active' : '' }}" text-light>
                            <i class="nav-icon fa fa-users"></i>
                            <p>User</p>
                        </a>
                    </li>
                @endif

            </ul>
        </nav>
    </div>
</aside>
