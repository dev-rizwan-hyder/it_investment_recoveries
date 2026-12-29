<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Employee Portal')</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        body { font-family: 'Inter', sans-serif; }
        :root {
            --sidebar-width: 15.5rem;
            --app-accent: #153d77;
            --app-accent-soft: rgba(21, 61, 119, 0.1);
            --sidebar-bg: #ffffff;
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-900 min-h-screen antialiased">
    @php $currentEmployee = auth()->user()?->employee; @endphp

    <div class="min-h-screen flex">
        @include('employee.partials.sidebar')

        <div class="flex-1 flex flex-col min-w-0 lg:pl-[var(--sidebar-width)]">
            <header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="toggleEmployeeSidebar()"
                        class="lg:hidden w-9 h-9 rounded-lg border border-slate-200 text-slate-600 flex items-center justify-center hover:bg-slate-50">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h1 class="text-sm sm:text-base font-black text-slate-900 truncate">
                        @yield('page_title', 'Employee Portal')
                    </h1>
                </div>

                <div class="flex items-center gap-3 text-xs shrink-0">
                    <div class="text-right hidden sm:block">
                        <p class="font-bold text-slate-800 leading-tight">{{ $currentEmployee?->name ?? auth()->user()?->name }}</p>
                        <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">{{ $currentEmployee?->employee_id ?? 'Employee' }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-xl bg-[var(--app-accent-soft)] text-[var(--app-accent)] font-black flex items-center justify-center">
                        {{ strtoupper(substr($currentEmployee?->name ?? auth()->user()?->name ?? 'E', 0, 1)) }}
                    </span>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 max-w-6xl w-full mx-auto space-y-5">
                @if(session('success'))
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-500"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if(session('warning'))
                    <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-amber-500"></i>
                        <span>{{ session('warning') }}</span>
                    </div>
                @endif
                @if(session('error'))
                    <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-rose-500"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <div id="employeeSidebarBackdrop" onclick="toggleEmployeeSidebar()" class="hidden fixed inset-0 bg-slate-900/40 z-30 lg:hidden"></div>

    <script>
        function toggleEmployeeSidebar() {
            const sidebar = document.getElementById('employeeSidebar');
            const backdrop = document.getElementById('employeeSidebarBackdrop');
            sidebar?.classList.toggle('-translate-x-full');
            backdrop?.classList.toggle('hidden');
        }
    </script>
</body>

</html>
