<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dashboard' }} - Tel-U Control</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Chart.js for Analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-100" x-data="{ sidebarOpen: false }">
    <!-- Mobile Sidebar Overlay -->
    <div x-show="sidebarOpen" 
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-black/50 z-30 lg:hidden"
         @click="sidebarOpen = false">
    </div>

    <!-- Sidebar -->
    <aside class="sidebar" :class="{ 'open': sidebarOpen }">
        <!-- Logo -->
        <div class="px-6 py-5 border-b border-white/10">
            <a href="{{ route('dashboard') }}" class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-white rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-red-600" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                    </svg>
                </div>
                <div>
                    <span class="text-white font-bold text-lg">Tel-U Control</span>
                    <p class="text-white/60 text-xs">Management System</p>
                </div>
            </a>
        </div>

        <!-- User Info -->
        <div class="px-4 py-4 border-b border-white/10">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center text-white font-semibold">
                    {{ substr(Auth::user()->name, 0, 1) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-white font-medium truncate">{{ Auth::user()->name }}</p>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-white/20 text-white">
                        {{ Auth::user()->display_role }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="py-4 flex-1 overflow-y-auto">
            <p class="px-6 text-xs font-semibold text-white/40 uppercase tracking-wider mb-2">Menu Utama</p>
            
            <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>Dashboard</span>
            </a>

            @if(Auth::user()->role == 'civitas' || Auth::user()->role == 'admin')
            <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Laporan Kerusakan</span>
            </a>
            @endif

            <a href="{{ route('lost-found.index') }}" class="sidebar-link {{ request()->routeIs('lost-found.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <span>Barang Hilang & Temuan</span>
            </a>

            <a href="{{ route('traffic.index') }}" class="sidebar-link {{ request()->routeIs('traffic.*') || request()->routeIs('gates.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <span>Lalu Lintas & Gate</span>
            </a>

            @if(in_array(Auth::user()->role, ['civitas', 'admin', 'satpam']))
            @php
                $parkingMenuBadge = 0;
                if (Auth::user()->role === 'admin') {
                    $parkingMenuBadge = \App\Models\ParkingViolation::where('status', 'pending')->count();
                } elseif (Auth::user()->role === 'satpam') {
                    $parkingMenuBadge = \App\Models\ParkingViolation::where('status', 'validated')->count();
                }
            @endphp
            <a href="{{ route('parking-violations.index') }}" class="sidebar-link {{ request()->routeIs('parking-violations.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>
                </svg>
                <span class="flex-1">Pelanggaran Parkir</span>
                @if($parkingMenuBadge > 0)
                    <span class="ml-2 px-2 py-0.5 text-xs font-bold rounded-full bg-white text-red-700">{{ $parkingMenuBadge }}</span>
                @endif
            </a>
            @endif

            @if(Auth::user()->role !== 'admin')
            <a href="{{ route('cctv.index') }}" class="sidebar-link {{ request()->routeIs('cctv.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
                <span>CCTV Sekitar</span>
            </a>
            @endif

            @if(Auth::user()->role == 'admin')
            <p class="px-6 text-xs font-semibold text-white/40 uppercase tracking-wider mt-6 mb-2">Admin</p>
            
            <a href="{{ route('admin.users.index') }}" class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span>Kelola Pengguna</span>
            </a>

            <a href="{{ route('admin.cctv.index') }}" class="sidebar-link {{ request()->routeIs('admin.cctv.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
                <span>Kelola CCTV</span>
            </a>

            <a href="{{ route('admin.gates.index') }}" class="sidebar-link {{ request()->routeIs('admin.gates.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                </svg>
                <span>Kelola Gate</span>
            </a>
            @endif

            <p class="px-6 text-xs font-semibold text-white/40 uppercase tracking-wider mt-6 mb-2">Akun</p>
            
            <a href="{{ route('profile.edit') }}" class="sidebar-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span>Profil Saya</span>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="sidebar-link w-full text-left">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </nav>

        <!-- Footer -->
        <div class="px-6 py-4 border-t border-white/10">
            <p class="text-xs text-white/40 text-center">© 2026 Tel-U Control</p>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <header class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-20">
            <div class="flex items-center justify-between px-4 md:px-6 py-4">
                <!-- Mobile Menu Button -->
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg hover:bg-gray-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Page Title -->
                <div class="flex-1 ml-4 lg:ml-0">
                    @isset($header)
                        <h1 class="text-xl font-semibold text-gray-900">{{ $header }}</h1>
                    @endisset
                </div>

                <!-- Right Section -->
                <div class="flex items-center space-x-4">
                    <!-- Notifications (Live Polling) -->
                    <div x-data="notificationBell('{{ route('notifications.poll') }}', '{{ route('notifications.read-all') }}', '{{ csrf_token() }}')"
                         x-init="init()"
                         class="relative">
                        <button @click="open = !open" type="button" class="relative p-2 rounded-lg hover:bg-gray-100 text-gray-600 focus:outline-none" aria-label="Notifikasi">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span x-show="unreadCount > 0"
                                  x-text="unreadCount > 9 ? '9+' : unreadCount"
                                  x-cloak
                                  class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-red-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
                            </span>
                        </button>

                        <div x-show="open"
                             @click.away="open = false"
                             x-cloak
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-80 md:w-96 bg-white rounded-xl shadow-xl border border-gray-200 z-50 overflow-hidden">
                            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between bg-gray-50">
                                <div class="flex items-center space-x-2">
                                    <span class="text-sm font-semibold text-gray-900">Notifikasi</span>
                                    <span x-show="unreadCount > 0" x-text="unreadCount + ' baru'" class="px-2 py-0.5 text-xs font-medium bg-red-100 text-red-700 rounded-full"></span>
                                </div>
                                <button x-show="unreadCount > 0" @click="markAllRead()" type="button" class="text-xs font-medium text-red-600 hover:text-red-700">
                                    Tandai semua dibaca
                                </button>
                            </div>
                            <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                                <template x-if="notifications.length === 0">
                                    <div class="px-4 py-8 text-center text-sm text-gray-500">
                                        Belum ada notifikasi saat ini.
                                    </div>
                                </template>
                                <template x-for="item in notifications" :key="item.id">
                                    <button type="button"
                                            @click="openNotification(item)"
                                            class="w-full text-left px-4 py-3 hover:bg-gray-50 transition-colors flex items-start space-x-3"
                                            :class="{ 'bg-red-50/40': !item.is_read }">
                                        <span class="mt-1.5 w-2 h-2 rounded-full flex-shrink-0"
                                              :class="item.is_read ? 'bg-gray-300' : 'bg-red-600'"></span>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate" x-text="item.title"></p>
                                            <p class="text-xs text-gray-600 mt-0.5 line-clamp-2" x-text="item.message"></p>
                                            <p class="text-[11px] text-gray-400 mt-1" x-text="item.time_ago"></p>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- User Dropdown -->
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="flex items-center space-x-2 p-2 rounded-lg hover:bg-gray-100">
                            <div class="w-8 h-8 bg-red-100 text-red-600 rounded-full flex items-center justify-center font-semibold text-sm">
                                {{ substr(Auth::user()->name, 0, 1) }}
                            </div>
                            <span class="hidden md:block text-sm font-medium text-gray-700">{{ Auth::user()->name }}</span>
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open" @click.away="open = false" 
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="dropdown-menu">
                            <div class="px-4 py-3 border-b border-gray-100">
                                <p class="text-sm font-medium text-gray-900">{{ Auth::user()->name }}</p>
                                <p class="text-xs text-gray-500">{{ Auth::user()->email }}</p>
                                <span class="inline-flex mt-1 px-2 py-0.5 rounded text-xs font-medium role-badge-{{ Auth::user()->role }}">
                                    {{ Auth::user()->display_role }}
                                </span>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="dropdown-item">Profil</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item w-full text-left text-red-600 hover:bg-red-50">Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Flash Messages -->
        @if(session('success'))
        <div class="px-4 md:px-6 pt-4">
            <div class="alert alert-success animate-slide-up">
                <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                {{ session('success') }}
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="px-4 md:px-6 pt-4">
            <div class="alert alert-danger animate-slide-up">
                <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                {{ session('error') }}
            </div>
        </div>
        @endif

        <!-- Page Content -->
        <main class="p-4 md:p-6">
            {{ $slot }}
        </main>

        <!-- Footer -->
        <footer class="footer mt-8">
            <p>© 2026 Tel-U Control System. All rights reserved.</p>
        </footer>
    </div>

    <!-- Scripts for interactivity -->
    <script>
        // Close mobile sidebar when clicking outside
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                Alpine.store('sidebarOpen', false);
            }
        });

        function notificationBell(pollUrl, readAllUrl, csrfToken) {
            return {
                open: false,
                unreadCount: 0,
                notifications: [],
                timer: null,
                init() {
                    this.fetchNotifications();
                    this.timer = setInterval(() => this.fetchNotifications(), 10000);
                },
                async fetchNotifications() {
                    try {
                        const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.unreadCount = data.unread_count || 0;
                        this.notifications = data.notifications || [];
                    } catch (e) {}
                },
                async openNotification(item) {
                    try {
                        await fetch(`/notifications/${item.id}/read`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                        });
                    } catch (e) {}
                    window.location.href = item.url;
                },
                async markAllRead() {
                    try {
                        const res = await fetch(readAllUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                        });
                        if (res.ok) {
                            this.unreadCount = 0;
                            this.notifications = this.notifications.map(n => ({ ...n, is_read: true }));
                        }
                    } catch (e) {}
                }
            };
        }
    </script>
</body>
</html>
