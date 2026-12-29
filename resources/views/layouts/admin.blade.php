<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- CSRF Token for AJAX --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>Internal System Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    @livewireStyles

    <style>
        body { font-family: 'Inter', sans-serif; }

        /* Sleek Thin Theme-Colored Scrollbars */
        * {
            scrollbar-width: thin;
            scrollbar-color: var(--app-accent, #2563eb) transparent;
        }
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background-color: var(--app-accent, #2563eb);
            border-radius: 9999px;
            opacity: 0.75;
        }
        ::-webkit-scrollbar-thumb:hover {
            filter: brightness(0.85);
        }

        :root {
            --sidebar-width: 16.25rem; /* 260px */
            --app-accent: #2563eb;
            --app-accent-soft: rgba(37, 99, 235, 0.12);
            --sidebar-bg: #ffffff;
        }

        /* Dynamic Accent Overrides across Admin Panel */
        .bg-blue-600 { background-color: var(--app-accent) !important; }
        .hover\:bg-blue-700:hover { background-color: var(--app-accent) !important; filter: brightness(0.9); }
        .text-blue-600 { color: var(--app-accent) !important; }
        .border-blue-500, .focus\:border-blue-500:focus { border-color: var(--app-accent) !important; }
        .bg-blue-50 { background-color: var(--app-accent-soft) !important; }
        header .bg-gradient-to-br.from-blue-600 {
            background-image: none !important;
            background-color: var(--app-accent) !important;
        }

        /* Dynamic Sidebar Surface */
        #main-sidebar {
            background-color: var(--sidebar-bg) !important;
        }
        #main-sidebar [data-sidebar-active="true"] {
            background: var(--app-accent-soft) !important;
            color: var(--app-accent) !important;
        }
        #main-sidebar [data-sidebar-active="true"] > div:first-of-type {
            background-color: var(--app-accent) !important;
            color: #ffffff !important;
        }
        #main-sidebar [data-sidebar-active="true"] > span:first-child {
            background-color: var(--app-accent) !important;
        }

        /* Dark Sidebar Contrast Mode (Auto-enabled when sidebar color is dark) */
        html[data-sidebar-tone="dark"] #main-sidebar {
            border-color: rgba(255, 255, 255, 0.08) !important;
            color: #cbd5e1 !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar > div:first-child {
            background: transparent !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar > div:first-child > div:first-child {
            display: none !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar > div:first-child img {
            filter: drop-shadow(0 0 10px rgba(255, 255, 255, 0.55));
        }
        html[data-sidebar-tone="dark"] #main-sidebar > div:nth-child(2) {
            background: transparent !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar #sidebar-quick-filter {
            background-color: rgba(255, 255, 255, 0.08) !important;
            border-color: rgba(255, 255, 255, 0.14) !important;
            color: #f8fafc !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar #sidebar-quick-filter::placeholder {
            color: #94a3b8 !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar .sidebar-section > div:first-child span:first-child {
            color: rgba(226, 232, 240, 0.55) !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar .sidebar-section > div:first-child span:last-child {
            background-color: rgba(255, 255, 255, 0.08) !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar a.sidebar-menu-item:not([data-sidebar-active="true"]),
        html[data-sidebar-tone="dark"] #main-sidebar .sidebar-menu-item > button {
            background-color: transparent !important;
            color: #e2e8f0 !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar .sidebar-menu-item > button[data-sidebar-active-parent="true"] {
            background-color: rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar a.sidebar-menu-item:not([data-sidebar-active="true"]):hover,
        html[data-sidebar-tone="dark"] #main-sidebar .sidebar-menu-item > button:hover {
            background-color: rgba(255, 255, 255, 0.14) !important;
            color: #ffffff !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar a.sidebar-menu-item:not([data-sidebar-active="true"]) > div:first-of-type,
        html[data-sidebar-tone="dark"] #main-sidebar .sidebar-menu-item > button > div:first-of-type {
            background-color: rgba(255, 255, 255, 0.1) !important;
            color: #e2e8f0 !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar [data-sidebar-active="true"] {
            background: rgba(255, 255, 255, 0.14) !important;
            color: #ffffff !important;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.16) !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar .border-l {
            border-color: rgba(255, 255, 255, 0.14) !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar .border-l a:not([data-sidebar-active="true"]) {
            color: #cbd5e1 !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar .border-l a:not([data-sidebar-active="true"]):hover {
            background-color: rgba(255, 255, 255, 0.08) !important;
            color: #ffffff !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar > div:last-child {
            background: rgba(0, 0, 0, 0.18) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar > div:last-child > div {
            background: rgba(255, 255, 255, 0.08) !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar > div:last-child p.text-slate-900 {
            color: #ffffff !important;
        }
        html[data-sidebar-tone="dark"] #main-sidebar > div:last-child p.text-blue-600 {
            color: #93c5fd !important;
        }

        #main-sidebar,
        .w-68 {
            width: var(--sidebar-width) !important;
            min-width: var(--sidebar-width) !important;
            max-width: var(--sidebar-width) !important;
            box-sizing: border-box !important;
        }

        @media (min-width: 1024px) {
            .lg\:ml-68 {
                margin-left: var(--sidebar-width) !important;
            }
            html[data-sidebar-collapsed="true"] #main-sidebar {
                transform: translateX(-100%) !important;
            }
            html[data-sidebar-collapsed="true"] .lg\:ml-68 {
                margin-left: 0 !important;
            }
            html[data-nav-layout="top"] #main-sidebar,
            html[data-nav-layout="top"] #desktop-sidebar-toggle {
                display: none !important;
            }
            html[data-nav-layout="top"] .lg\:ml-68 {
                margin-left: 0 !important;
                width: 100% !important;
            }
            html[data-nav-layout="top"] .max-w-\[1600px\],
            html[data-nav-layout="top"] .max-w-7xl,
            html[data-nav-layout="top"] .max-w-8xl {
                max-width: 100% !important;
                width: 100% !important;
            }
            html[data-nav-layout="top"] #top-header-nav {
                display: block !important;
                background-color: var(--sidebar-bg, #ffffff) !important;
            }
            html[data-nav-layout="top"][data-sidebar-tone="dark"] #top-header-nav {
                border-color: rgba(255, 255, 255, 0.12) !important;
            }
            html[data-nav-layout="top"][data-sidebar-tone="dark"] #top-header-nav .top-nav-pill:not([data-top-nav-active="true"]) {
                color: #cbd5e1 !important;
            }
            html[data-nav-layout="top"][data-sidebar-tone="dark"] #top-header-nav .top-nav-pill:not([data-top-nav-active="true"]):hover {
                background-color: rgba(255, 255, 255, 0.1) !important;
                color: #ffffff !important;
            }
            html[data-nav-layout="top"][data-sidebar-tone="dark"] #top-header-nav img {
                background: #ffffff;
                padding: 2px 6px;
                border-radius: 6px;
            }
        }

        /* Global Drag Scroll Styles */
        .global-drag-scroll.cursor-grab * { cursor: grab; }
        .global-drag-scroll.active-grabbing * { cursor: grabbing !important; }
        .global-drag-scroll.cursor-grab input,
        .global-drag-scroll.cursor-grab select,
        .global-drag-scroll.cursor-grab button,
        .global-drag-scroll.cursor-grab a,
        .global-drag-scroll.cursor-grab label,
        .global-drag-scroll.cursor-grab .cursor-pointer,
        .global-drag-scroll.active-grabbing input,
        .global-drag-scroll.active-grabbing select,
        .global-drag-scroll.active-grabbing button,
        .global-drag-scroll.active-grabbing a,
        .global-drag-scroll.active-grabbing label,
        .global-drag-scroll.active-grabbing .cursor-pointer { cursor: auto; }
        .global-drag-scroll.cursor-grab [data-action] { cursor: pointer; }
    </style>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
    </script>

    {{-- 1. STACK FOR CUSTOM CSS (IMPORTANT) --}}
    @stack('styles')

    <script>
        (function () {
            window.__isHexColorDark = function (hex) {
                const clean = (hex || '').replace('#', '');
                if (clean.length !== 6) return false;
                const r = parseInt(clean.substr(0, 2), 16);
                const g = parseInt(clean.substr(2, 2), 16);
                const b = parseInt(clean.substr(4, 2), 16);
                const luma = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
                return luma < 0.55;
            };

            window.__applyAdminTheme = function (cfg) {
                const root = document.documentElement;
                const accent = (cfg && cfg.accent) || '#2563eb';
                const sidebar = (cfg && cfg.sidebar) || '#ffffff';

                const cleanA = accent.replace('#', '');
                const r = parseInt(cleanA.substr(0, 2), 16) || 37;
                const g = parseInt(cleanA.substr(2, 2), 16) || 99;
                const b = parseInt(cleanA.substr(4, 2), 16) || 235;

                root.style.setProperty('--app-accent', accent);
                root.style.setProperty('--app-accent-soft', `rgba(${r}, ${g}, ${b}, 0.12)`);
                root.style.setProperty('--sidebar-bg', sidebar);
                root.setAttribute('data-sidebar-tone', window.__isHexColorDark(sidebar) ? 'dark' : 'light');
            };

            try {
                const saved = localStorage.getItem('it_admin_theme_v1');
                if (saved) {
                    window.__applyAdminTheme(JSON.parse(saved));
                }
                if (localStorage.getItem('admin_sidebar_collapsed') === 'true') {
                    document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
                }
                if (localStorage.getItem('admin_nav_layout') === 'top') {
                    document.documentElement.setAttribute('data-nav-layout', 'top');
                }
            } catch (e) {}
        })();
    </script>
</head>

<body class="bg-[#f8fafc] overflow-x-hidden">
    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 hidden lg:hidden"></div>

    <div class="flex">
        @include('admin.partials.sidebar')
        <div class="flex-1 lg:ml-68 min-h-screen min-w-0 flex flex-col transition-all duration-300">

            <header class="lg:hidden bg-[#0a0f1d] p-4 flex items-center justify-between sticky top-0 z-30">
                <h1 class="text-white font-bold">Inventory<span class="text-blue-500">Pro</span></h1>
                <button id="sidebar-open" class="text-white text-2xl"><i class="fas fa-bars"></i></button>
            </header>

            @include('admin.partials.navbar')
            @include('admin.partials.header-nav')

            <main class="p-4 md:p-8 flex-1">
                @yield('content')
                @isset($slot) {{ $slot }} @endisset
            </main>

            <footer class="no-print mt-auto border-t border-slate-200/80 bg-white/90 px-4 md:px-8 py-4 text-xs text-slate-500">
                <div class="w-full flex flex-col sm:flex-row items-center justify-between gap-2">
                    <p class="font-medium text-slate-600">
                        &copy; {{ date('Y') }} <span class="font-bold text-slate-800">IT Investment Recoveries</span>. All rights reserved.
                    </p>
                    <p class="font-medium text-slate-500">
                        Powered by
                        <a href="https://bizonweb.online/" target="_blank" rel="noopener noreferrer"
                           class="font-bold text-blue-600 hover:underline">
                            BizonWeb
                        </a>
                    </p>
                </div>
            </footer>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            const $sidebar = $('#main-sidebar');
            const $overlay = $('#sidebar-overlay');

            $('#sidebar-open').on('click', function() {
                $sidebar.removeClass('-translate-x-full').addClass('translate-x-0 z-50');
                $overlay.removeClass('hidden');
            });

            $('#sidebar-close, #sidebar-overlay').on('click', function() {
                $sidebar.addClass('-translate-x-full').removeClass('translate-x-0 z-50');
                $overlay.addClass('hidden');
            });

            function syncDesktopSidebarIcon() {
                const isCollapsed = document.documentElement.getAttribute('data-sidebar-collapsed') === 'true';
                const $icon = $('#desktop-sidebar-toggle-icon');
                if ($icon.length) {
                    $icon.toggleClass('fa-bars-staggered', !isCollapsed).toggleClass('fa-bars', isCollapsed);
                }
            }
            syncDesktopSidebarIcon();

            $('#desktop-sidebar-toggle').on('click', function() {
                if (window.innerWidth < 1024) {
                    const isClosed = $sidebar.hasClass('-translate-x-full');
                    if (isClosed) {
                        $sidebar.removeClass('-translate-x-full').addClass('translate-x-0 z-50');
                        $overlay.removeClass('hidden');
                    } else {
                        $sidebar.addClass('-translate-x-full').removeClass('translate-x-0 z-50');
                        $overlay.addClass('hidden');
                    }
                    return;
                }

                const isCollapsed = document.documentElement.getAttribute('data-sidebar-collapsed') === 'true';
                if (isCollapsed) {
                    document.documentElement.removeAttribute('data-sidebar-collapsed');
                    localStorage.setItem('admin_sidebar_collapsed', 'false');
                } else {
                    document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
                    localStorage.setItem('admin_sidebar_collapsed', 'true');
                }
                syncDesktopSidebarIcon();
            });

            // Header Switch: Left Sidebar <-> Top Header Nav
            (function () {
                const btn = document.getElementById('nav-layout-switch');
                const icon = document.getElementById('nav-layout-switch-icon');
                const label = document.getElementById('nav-layout-switch-label');
                if (!btn) return;

                function syncNavSwitchUi() {
                    const isTop = document.documentElement.getAttribute('data-nav-layout') === 'top';
                    if (icon) {
                        icon.className = (isTop ? 'fas fa-columns' : 'fas fa-window-maximize') + ' text-xs';
                    }
                    if (label) {
                        label.textContent = isTop ? 'Left Sidebar' : 'Top Nav';
                    }
                }
                syncNavSwitchUi();

                btn.addEventListener('click', function () {
                    const isTop = document.documentElement.getAttribute('data-nav-layout') === 'top';
                    if (isTop) {
                        document.documentElement.removeAttribute('data-nav-layout');
                        localStorage.setItem('admin_nav_layout', 'left');
                    } else {
                        document.documentElement.setAttribute('data-nav-layout', 'top');
                        localStorage.setItem('admin_nav_layout', 'top');
                    }
                    syncNavSwitchUi();
                });
            })();

            // Global horizontal drag-to-scroll for tables
            document.querySelectorAll(".global-drag-scroll").forEach(slider => {
                let isDown = false;
                let startX;
                let scrollLeft;

                slider.addEventListener("mousedown", (e) => {
                    if (e.target.closest("input, select, button, a, label, .cursor-pointer")) return;
                    isDown = true;
                    slider.classList.add("active-grabbing");
                    startX = e.pageX - slider.offsetLeft;
                    scrollLeft = slider.scrollLeft;
                });
                slider.addEventListener("mouseleave", () => { isDown = false; slider.classList.remove("active-grabbing"); });
                slider.addEventListener("mouseup", () => { isDown = false; slider.classList.remove("active-grabbing"); });
                slider.addEventListener("mousemove", (e) => {
                    if (!isDown) return;
                    e.preventDefault();
                    const x = e.pageX - slider.offsetLeft;
                    const walk = (x - startX) * 1.5;
                    slider.scrollLeft = scrollLeft - walk;
                });
            });
        });
    </script>

    @include('admin.partials.theme-customizer')
    @include('admin.partials.ai-assistant')

    <script src="{{ asset('js/admin/zip-preview.js') }}?v={{ filemtime(public_path('js/admin/zip-preview.js')) }}"></script>

    @livewireScripts

    {{-- 3. STACK FOR CUSTOM SCRIPTS (IMPORTANT) --}}
    @stack('scripts')
</body>
</html>