<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel - Absensi Wonderful 2026')</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS Play CDN (Bebas NPM / Vite Build) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- QRCode JS CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <style>
        :root {
            --ease-expo: cubic-bezier(0.16, 1, 0.3, 1);
            --ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        #sidebar {
            transition: width 0.25s var(--ease-expo), transform 0.25s var(--ease-expo), opacity 0.2s ease;
        }

        /* 3D Depth & Elevation Shadow System */
        .card-3d {
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            box-shadow: 
                0 1px 3px rgba(15, 23, 42, 0.03),
                0 8px 20px -4px rgba(15, 23, 42, 0.06),
                0 20px 40px -10px rgba(15, 23, 42, 0.08);
            border-radius: 1.25rem;
            transition: transform 0.25s var(--ease-expo), box-shadow 0.25s var(--ease-expo);
        }
        .card-3d:hover {
            transform: translateY(-2px);
            box-shadow: 
                0 3px 6px rgba(15, 23, 42, 0.04),
                0 12px 28px -4px rgba(15, 23, 42, 0.08),
                0 26px 52px -10px rgba(15, 23, 42, 0.12);
        }

        /* Tactile Physical Push Buttons */
        .btn-3d-dark {
            box-shadow: 0 3px 0 #020617, 0 8px 16px -3px rgba(15, 23, 42, 0.3);
            transition: all 0.15s var(--ease-expo);
        }
        .btn-3d-dark:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 0 #020617, 0 12px 22px -3px rgba(15, 23, 42, 0.35);
        }
        .btn-3d-dark:active {
            transform: translateY(2px);
            box-shadow: 0 1px 0 #020617, 0 4px 8px -2px rgba(15, 23, 42, 0.25);
        }

        .btn-3d-blue {
            box-shadow: 0 3px 0 #1d4ed8, 0 8px 16px -3px rgba(37, 99, 235, 0.35);
            transition: all 0.15s var(--ease-expo);
        }
        .btn-3d-blue:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 0 #1d4ed8, 0 12px 22px -3px rgba(37, 99, 235, 0.4);
        }
        .btn-3d-blue:active {
            transform: translateY(2px);
            box-shadow: 0 1px 0 #1d4ed8, 0 4px 8px -2px rgba(37, 99, 235, 0.25);
        }

        .btn-3d-white {
            box-shadow: 0 2px 0 #cbd5e1, 0 4px 10px -2px rgba(15, 23, 42, 0.06);
            transition: all 0.15s var(--ease-expo);
        }
        .btn-3d-white:hover {
            transform: translateY(-1.5px);
            box-shadow: 0 4px 0 #cbd5e1, 0 8px 16px -3px rgba(15, 23, 42, 0.1);
        }
        .btn-3d-white:active {
            transform: translateY(1.5px);
            box-shadow: 0 1px 0 #cbd5e1, 0 2px 5px -1px rgba(15, 23, 42, 0.05);
        }

        /* 3D Inset Inputs */
        .input-3d {
            box-shadow: inset 0 2px 4px rgba(15, 23, 42, 0.03);
            transition: all 0.2s var(--ease-expo);
        }
        .input-3d:focus {
            box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.02), 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        /* Global Smooth Page Entry & Micro Animations */
        @keyframes fadeSlideUp {
            from {
                opacity: 0;
                transform: translateY(8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        main > * {
            animation: fadeSlideUp 0.28s var(--ease-expo) both;
        }
        #sidebar a {
            transition: transform 0.16s var(--ease-expo), background-color 0.16s ease, color 0.16s ease;
        }
        #sidebar a:hover {
            transform: translateX(2px);
        }

        /* Responsive Desktop Collapse vs Mobile Drawer */
        @media (min-width: 1024px) {
            body.sidebar-closed #sidebar {
                width: 0 !important;
                min-width: 0 !important;
                margin-left: 0 !important;
                padding: 0 !important;
                transform: translateX(-100%) !important;
                overflow: hidden !important;
                border-right: none !important;
                opacity: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-50/70 text-slate-800 antialiased min-h-screen flex selection:bg-blue-600 selection:text-white">

    <!-- Mobile Backdrop Overlay dengan Smooth Opacity Fade -->
    <div id="sidebarBackdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-950/70 z-40 opacity-0 pointer-events-none transition-opacity duration-300 ease-out backdrop-blur-xs lg:hidden"></div>

    <!-- Sidebar Kiri Solid Charcoal/Slate-900: Desktop Sidebar + Mobile Slide-over Drawer -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 lg:w-64 bg-slate-900 text-white shrink-0 flex flex-col justify-between border-r border-slate-800/80 h-full lg:h-screen lg:sticky lg:top-0 -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-out shadow-2xl lg:shadow-xl">
        
        <div>
            <!-- Sidebar Header Brand -->
            <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800/80">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 group">
                    <img src="{{ asset('images/wonderful-logo.png') }}" alt="Wonderful" class="w-7 h-7 object-contain transition-transform duration-200 group-hover:scale-105">
                    <span class="text-base font-bold tracking-tight text-white leading-tight">Wonderful</span>
                </a>
                <!-- Tombol Close Drawer Khusus Mobile -->
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 transition-colors" title="Tutup Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            @php
                $sidebarEvents = \App\Models\Event::orderBy('id')->get();
                $currentSidebarEvent = \App\Models\Event::currentAdminEvent();
                $isAllEventsMode = \App\Models\Event::isAllEventsMode();
                $activePublicFormUrl = $currentSidebarEvent
                    ? route('events.register', $currentSidebarEvent->slug)
                    : route('participants.create');
            @endphp

            <!-- Penanda & Switcher Event Aktif -->
            <div class="px-3.5 py-3 border-b border-slate-800/80 bg-slate-950/50 relative" id="sidebarEventSwitcherContainer">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-extrabold uppercase tracking-widest {{ $isAllEventsMode ? 'text-amber-400' : 'text-emerald-400' }} flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isAllEventsMode ? 'bg-amber-400' : 'bg-emerald-400' }}"></span>
                        <span data-i18n="{{ $isAllEventsMode ? 'sb_monitor_all' : 'sb_active_event' }}">{{ $isAllEventsMode ? 'Pantau Semua' : 'Event Aktif' }}</span>
                    </span>
                    <a href="{{ route('admin.event-settings') }}" class="text-[10px] font-semibold text-slate-400 hover:text-white transition-colors" data-i18n="sb_manage">Kelola</a>
                </div>

                <form id="sidebarSwitchEventForm" action="{{ route('admin.switch-event') }}" method="POST">
                    @csrf
                    <input type="hidden" name="event_id" id="sidebarSwitchEventInput" value="">
                </form>

                <button type="button" onclick="toggleSidebarEventMenu(event)" class="w-full px-2.5 py-2 bg-slate-800/90 hover:bg-slate-800 border border-slate-700/80 hover:border-slate-600 text-white text-xs font-semibold rounded-lg flex items-center justify-between gap-2 transition-all duration-200 cursor-pointer text-left active:scale-[0.98]">
                    <span class="truncate">
                        {{ $isAllEventsMode ? 'Semua Event (Keseluruhan)' : ($currentSidebarEvent?->title ?? 'Pilih Event') }}
                    </span>
                    <svg id="sidebarEventChevron" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200 ease-out" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div id="sidebarEventMenu" class="opacity-0 -translate-y-1.5 scale-95 pointer-events-none transition-all duration-200 ease-out origin-top absolute left-3.5 right-3.5 top-full mt-1.5 bg-slate-800 border border-slate-700 rounded-lg shadow-2xl z-50 p-1 space-y-0.5 max-h-64 overflow-y-auto">
                    @foreach($sidebarEvents as $ev)
                        @php $isEvActive = !$isAllEventsMode && $currentSidebarEvent && $currentSidebarEvent->id === $ev->id; @endphp
                        <button type="button" onclick="selectSidebarEvent('{{ $ev->id }}')" class="w-full text-left px-2.5 py-2 rounded-md text-xs transition-all duration-150 cursor-pointer flex items-start justify-between gap-2 {{ $isEvActive ? 'bg-blue-600 text-white' : 'text-slate-200 hover:bg-slate-700/80 hover:translate-x-0.5' }}">
                            <div class="min-w-0">
                                <span class="font-semibold block leading-snug line-clamp-2">{{ $ev->title }}</span>
                                <span class="text-[10px] {{ $isEvActive ? 'text-blue-100' : 'text-slate-400' }} block mt-0.5">{{ $ev->date ?: 'Jadwal belum diatur' }}</span>
                            </div>
                            @if($isEvActive)
                                <svg class="w-3.5 h-3.5 text-white shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            @endif
                        </button>
                    @endforeach

                    <div class="border-t border-slate-700/80 my-1"></div>
                    <button type="button" onclick="selectSidebarEvent('all')" class="w-full text-left px-2.5 py-2 rounded-md text-xs font-semibold transition-all duration-150 cursor-pointer flex items-center justify-between gap-2 {{ $isAllEventsMode ? 'bg-amber-500 text-slate-950' : 'text-amber-300 hover:bg-slate-700/80 hover:translate-x-0.5' }}">
                        <span data-i18n="sb_all_events">Semua Event (Pantau Keseluruhan)</span>
                        @if($isAllEventsMode)
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                </div>
            </div>

            <script>
                window.setSidebarEventMenuOpen = function(open) {
                    const menu = document.getElementById('sidebarEventMenu');
                    const chevron = document.getElementById('sidebarEventChevron');
                    if (!menu) return;
                    if (open) {
                        menu.classList.remove('opacity-0', '-translate-y-1.5', 'scale-95', 'pointer-events-none');
                        menu.classList.add('opacity-100', 'translate-y-0', 'scale-100', 'pointer-events-auto');
                        if (chevron) chevron.classList.add('rotate-180');
                    } else {
                        menu.classList.add('opacity-0', '-translate-y-1.5', 'scale-95', 'pointer-events-none');
                        menu.classList.remove('opacity-100', 'translate-y-0', 'scale-100', 'pointer-events-auto');
                        if (chevron) chevron.classList.remove('rotate-180');
                    }
                };
                window.toggleSidebarEventMenu = function(e) {
                    e.stopPropagation();
                    const menu = document.getElementById('sidebarEventMenu');
                    const isClosed = menu.classList.contains('pointer-events-none');
                    window.setSidebarEventMenuOpen(isClosed);
                };
                window.selectSidebarEvent = function(val) {
                    document.getElementById('sidebarSwitchEventInput').value = val;
                    document.getElementById('sidebarSwitchEventForm').submit();
                };
                document.addEventListener('click', function(e) {
                    const container = document.getElementById('sidebarEventSwitcherContainer');
                    if (container && !container.contains(e.target)) {
                        window.setSidebarEventMenuOpen(false);
                    }
                });
            </script>

            <!-- Navigation Links -->
            <div class="p-3.5 space-y-4 overflow-y-auto max-h-[calc(100vh-250px)]">
                
                <!-- Section 1: Operasional Presensi -->
                <div class="space-y-1">
                    <span class="px-3 text-[10px] font-extrabold text-slate-400 uppercase tracking-widest block mb-1.5" data-i18n="sb_section_ops">
                        Operasional Presensi
                    </span>

                    <!-- 1. Dashboard Pendaftar -->
                    <a href="{{ route('admin.dashboard') }}" 
                       class="flex items-center gap-3 px-3 py-2 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin.dashboard') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span data-i18n="sb_menu_dashboard">Dashboard Pendaftar</span>
                    </a>

                    <!-- 2. Scanner Presensi QR -->
                    <a href="{{ route('admin.scan') }}" 
                       class="flex items-center gap-3 px-3 py-2 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('admin.scan') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin.scan') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2m-10 0H5a2 2 0 01-2-2v-2m4-5h6" />
                        </svg>
                        <span data-i18n="sb_menu_scanner">Scanner Presensi</span>
                    </a>

                    <!-- 3. Cetak ID Card Lanyard -->
                    <a href="{{ route('admin.participants.id-cards.bulk') }}" 
                       target="_blank"
                       class="flex items-center gap-3 px-3 py-2 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('admin.participants.id-cards.bulk') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin.participants.id-cards.bulk') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                        </svg>
                        <span data-i18n="sb_menu_idcard">Cetak ID Card Lanyard</span>
                    </a>
                </div>

                <!-- Section 2: Distribusi WhatsApp -->
                <div class="space-y-1 pt-3 border-t border-slate-800/80">
                    <span class="px-3 text-[10px] font-extrabold text-slate-400 uppercase tracking-widest block mb-1.5" data-i18n="sb_section_wa">
                        Distribusi WhatsApp
                    </span>

                    <!-- Kirim Undangan Acara -->
                    <a href="{{ route('admin.invitation') }}" 
                       class="flex items-center gap-3 px-3 py-2 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('admin.invitation') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin.invitation') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span data-i18n="sb_menu_invitation">Kirim Undangan</span>
                    </a>

                    <!-- Kirim Tiket QR Peserta -->
                    <a href="{{ route('admin.tickets') }}" 
                       class="flex items-center gap-3 px-3 py-2 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('admin.tickets') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin.tickets') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                        </svg>
                        <span data-i18n="sb_menu_tickets">Kirim Tiket QR</span>
                    </a>

                    <!-- Kirim Reminder H-1 / Hari-H (RSVP) -->
                    <a href="{{ route('admin.reminder') }}" 
                       class="flex items-center gap-3 px-3 py-2 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('admin.reminder') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin.reminder') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span data-i18n="sb_menu_reminder">Kirim Reminder</span>
                    </a>
                </div>

                <!-- Section 3: Pengaturan -->
                <div class="space-y-1 pt-3 border-t border-slate-800/80">
                    <span class="px-3 text-[10px] font-extrabold text-slate-400 uppercase tracking-widest block mb-1.5" data-i18n="sb_section_settings">
                        Pengaturan
                    </span>

                    <!-- Pengaturan Acara -->
                    <a href="{{ route('admin.event-settings') }}" 
                       class="flex items-center gap-3 px-3 py-2 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('admin.event-settings') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin.event-settings') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span data-i18n="sb_menu_event_settings">Pengaturan Acara</span>
                    </a>

                    @if(auth()->user()?->isSuperAdmin())
                    <!-- Template & Pengaturan WA & Twilio -->
                    <a href="{{ route('admin.wa-settings') }}" 
                       class="flex items-center gap-3 px-3 py-2 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('admin.wa-settings') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin.wa-settings') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <span data-i18n="sb_menu_wa_settings">Pengaturan WA & Twilio</span>
                    </a>
                    @endif
                </div>

                <!-- Section 4: Tautan Eksternal -->
                <div class="pt-3 border-t border-slate-800/80">
                    <span class="px-3 text-[10px] font-extrabold text-slate-400 uppercase tracking-widest block mb-1.5" data-i18n="sb_section_external">
                        Tautan Eksternal
                    </span>
                    <a href="{{ $activePublicFormUrl }}" 
                       target="_blank" 
                       rel="noopener noreferrer"
                       class="flex items-center justify-between px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-800 hover:text-white rounded-xl transition-all">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span data-i18n="sb_menu_public_form">Form Publik</span>
                        </div>
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>
                </div>

            </div>
        </div>

        <!-- Sidebar Footer Status & Logout -->
        <div class="p-3.5 border-t border-slate-800/80 space-y-2.5 bg-slate-950/40">
            <div class="flex items-center gap-2.5 px-1">
                <div class="w-8 h-8 rounded-full bg-blue-600/20 text-blue-400 border border-blue-500/30 flex items-center justify-center font-extrabold text-xs shrink-0">
                    {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                </div>
                <div class="truncate min-w-0">
                    <p class="font-bold text-white truncate text-xs">{{ auth()->user()->name ?? 'Administrator' }}</p>
                    <p class="text-[10px] text-slate-400 truncate">{{ auth()->user()->email ?? 'admin@clevel.id' }}</p>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2 px-3 bg-slate-800/80 hover:bg-rose-950/50 hover:text-rose-300 text-slate-300 text-[11px] font-bold rounded-xl border border-slate-700/60 transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span data-i18n="sb_logout">Keluar (Logout)</span>
                </button>
            </form>
        </div>

    </aside>

    <!-- Content Area Right -->
    <div class="flex-grow flex flex-col min-w-0">
        
        <!-- Topbar Mobile/Desktop with Soft Blur -->
        <header class="bg-white/85 backdrop-blur-md border-b border-slate-200/80 h-16 flex items-center justify-between px-4 sm:px-6 lg:px-8 sticky top-0 z-30 shadow-2xs">
            
            <!-- Toggle Sidebar & Title -->
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <button 
                    type="button" 
                    onclick="toggleSidebar()" 
                    title="Buka / Tutup Sidebar"
                    class="p-2 text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200 rounded-xl transition-all cursor-pointer flex items-center justify-center shadow-xs shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                @php
                    $pageI18nKey = match (true) {
                        request()->routeIs('admin.invitation') => 'sb_menu_invitation',
                        request()->routeIs('admin.tickets') => 'sb_menu_tickets',
                        request()->routeIs('admin.reminder') => 'sb_menu_reminder',
                        request()->routeIs('admin.event-settings') => 'sb_menu_event_settings',
                        request()->routeIs('admin.wa-settings') => 'sb_menu_wa_settings',
                        request()->routeIs('admin.scan') => 'sb_menu_scanner',
                        default => 'page_dashboard',
                    };
                @endphp
                <div class="flex items-center gap-1.5 min-w-0">
                    <span class="hidden sm:inline text-xs font-semibold text-slate-500 shrink-0" data-i18n="breadcrumb_brand">Wonderful Presensi</span>
                    <span class="hidden sm:inline text-slate-300">/</span>
                    <span class="text-xs font-bold text-slate-900 truncate" data-i18n="{{ $pageI18nKey }}">@yield('page_title', 'Admin Dashboard')</span>
                    <span class="hidden md:inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $isAllEventsMode ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-blue-50 text-blue-800 border-blue-200' }} truncate max-w-[200px]">
                        {{ $isAllEventsMode ? 'Semua Event' : ($currentSidebarEvent?->title ?? 'Default') }}
                    </span>
                </div>
            </div>

            <!-- Topbar Right Badges -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <div class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 bg-slate-100 text-slate-600 font-semibold text-xs rounded-full">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>{{ date('d F Y') }}</span>
                </div>
                <!-- Language Switcher (ID | EN) -->
                <div class="flex items-center p-0.5 bg-slate-100 border border-slate-200 rounded-xl shrink-0">
                    <button type="button" onclick="setAdminLanguage('id')" id="adminLangBtnId" class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer text-white bg-slate-900 shadow-xs">ID</button>
                    <button type="button" onclick="setAdminLanguage('en')" id="adminLangBtnEn" class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer text-slate-500 hover:text-slate-900">EN</button>
                </div>

                <a href="{{ $activePublicFormUrl }}" target="_blank" class="btn-3d-dark px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl transition-all flex items-center gap-1.5 border border-slate-900">
                    <span class="hidden sm:inline" data-i18n="top_form_public">Form Publik</span>
                    <span class="sm:hidden text-[11px]" data-i18n="top_form_public">Form</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" title="Keluar / Logout" class="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-xl border border-slate-200 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>

        </header>

        <!-- Main Body -->
        <main class="flex-grow p-3 sm:p-5 lg:p-8 pb-24 lg:pb-8 max-w-full overflow-x-clip">
            <!-- Global Flash Toast Notification (Plus Jakarta Sans & Rounded-xl) -->
            @if(session('success'))
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true,
                            html: `
                                <div class="text-left text-xs py-1 px-0.5 font-sans">
                                    <div class="flex items-center gap-2 mb-1 text-emerald-700 font-extrabold text-[11px] uppercase tracking-wider">
                                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block shrink-0 shadow-2xs"></span>
                                        <span>SUKSES</span>
                                    </div>
                                    <p class="font-extrabold text-slate-900 text-xs">{{ session('success') }}</p>
                                </div>
                            `,
                            customClass: {
                                popup: 'rounded-xl border border-slate-200 bg-white p-3.5 shadow-xl text-left font-sans'
                            }
                        });
                    });
                </script>
            @endif

            @if(session('error'))
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3500,
                            timerProgressBar: true,
                            html: `
                                <div class="text-left text-xs py-1 px-0.5 font-sans">
                                    <div class="flex items-center gap-2 mb-1 text-rose-700 font-extrabold text-[11px] uppercase tracking-wider">
                                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block shrink-0 shadow-2xs"></span>
                                        <span>PERHATIAN</span>
                                    </div>
                                    <p class="font-extrabold text-slate-900 text-xs">{{ session('error') }}</p>
                                </div>
                            `,
                            customClass: {
                                popup: 'rounded-xl border border-slate-200 bg-white p-3.5 shadow-xl text-left font-sans'
                            }
                        });
                    });
                </script>
            @endif

            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="bg-white/80 border-t border-slate-200/80 py-3.5 px-6 text-xs text-slate-400 flex items-center justify-between">
            <span>&copy; {{ date('Y') }} Wonderful</span>
            <span data-i18n="footer_system_name">Sistem Presensi Resmi</span>
        </footer>

    </div>

    <!-- Mobile App Bottom Navigation Bar (Khusus Layar HP < 1024px) -->
    <nav class="fixed bottom-0 inset-x-0 z-40 bg-slate-900/95 backdrop-blur-md border-t border-slate-800 text-white lg:hidden h-16 px-1 flex items-center justify-around shadow-2xl">
        
        <!-- Tab 1: Dashboard / Beranda -->
        <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-center justify-center flex-1 py-1.5 text-center transition-colors {{ request()->routeIs('admin.dashboard') ? 'text-blue-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
            <svg class="w-5 h-5 mb-0.5 {{ request()->routeIs('admin.dashboard') ? 'text-blue-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span class="text-[10px] tracking-tight" data-i18n="mobile_tab_home">Beranda</span>
        </a>

        <!-- Tab 2: Kirim Undangan -->
        <a href="{{ route('admin.invitation') }}" class="flex flex-col items-center justify-center flex-1 py-1.5 text-center transition-colors {{ request()->routeIs('admin.invitation') ? 'text-blue-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
            <svg class="w-5 h-5 mb-0.5 {{ request()->routeIs('admin.invitation') ? 'text-blue-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            <span class="text-[10px] tracking-tight" data-i18n="mobile_tab_invitation">Undangan</span>
        </a>

        <!-- Tab 3: Center Elevated Scanner Button -->
        <a href="{{ route('admin.scan') }}" class="flex flex-col items-center justify-center flex-1 -mt-6 group">
            <div class="w-12 h-12 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white flex items-center justify-center shadow-lg shadow-blue-600/50 border-2 border-slate-900 transition-transform group-active:scale-95">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2m-10 0H5a2 2 0 01-2-2v-2m4-5h6" />
                </svg>
            </div>
            <span class="text-[10px] font-bold text-slate-300 mt-1 {{ request()->routeIs('admin.scan') ? 'text-blue-400 font-extrabold' : '' }}" data-i18n="mobile_tab_scan">Scan QR</span>
        </a>

        <!-- Tab 4: Kirim Tiket QR -->
        <a href="{{ route('admin.tickets') }}" class="flex flex-col items-center justify-center flex-1 py-1.5 text-center transition-colors {{ request()->routeIs('admin.tickets') ? 'text-blue-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
            <svg class="w-5 h-5 mb-0.5 {{ request()->routeIs('admin.tickets') ? 'text-blue-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
            </svg>
            <span class="text-[10px] tracking-tight" data-i18n="mobile_tab_tickets">Tiket QR</span>
        </a>

        <!-- Tab 5: Menu / Drawer Toggle -->
        <button type="button" onclick="toggleSidebar()" class="flex flex-col items-center justify-center flex-1 py-1.5 text-center text-slate-400 hover:text-slate-200 active:text-blue-400 cursor-pointer transition-colors">
            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <span class="text-[10px] tracking-tight" data-i18n="mobile_tab_menu">Menu</span>
        </button>

    </nav>

    <!-- Script Global Sidebar Toggle (Mobile Drawer Smooth Slide + Desktop Collapse) -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (window.innerWidth < 1024) {
                // Mobile slide-over drawer
                const isOpen = !sidebar.classList.contains('-translate-x-full');
                if (isOpen) {
                    sidebar.classList.add('-translate-x-full');
                    backdrop.classList.remove('opacity-100', 'pointer-events-auto');
                    backdrop.classList.add('opacity-0', 'pointer-events-none');
                    document.body.classList.remove('overflow-hidden');
                } else {
                    sidebar.classList.remove('-translate-x-full');
                    backdrop.classList.remove('opacity-0', 'pointer-events-none');
                    backdrop.classList.add('opacity-100', 'pointer-events-auto');
                    document.body.classList.add('overflow-hidden');
                }
            } else {
                // Desktop toggle
                document.body.classList.toggle('sidebar-closed');
                const isClosed = document.body.classList.contains('sidebar-closed');
                localStorage.setItem('admin_sidebar_closed', isClosed ? 'true' : 'false');
            }
        }

        // Restore desktop state saat halaman dimuat
        if (window.innerWidth >= 1024 && localStorage.getItem('admin_sidebar_closed') === 'true') {
            document.body.classList.add('sidebar-closed');
        }
    </script>

    <!-- Admin i18n Translation Dictionary & Switcher -->
    <script>
        window.adminTranslations = {
            id: {
                // Topbar & Brand
                top_form_public: "Form Publik",
                breadcrumb_brand: "Wonderful Presensi",
                page_dashboard: "Dashboard Pendaftar",

                // Sidebar Navigation
                sb_section_ops: "Operasional Presensi",
                sb_menu_dashboard: "Dashboard Pendaftar",
                sb_menu_scanner: "Scanner Presensi",
                sb_menu_idcard: "Cetak ID Card Lanyard",
                sb_section_wa: "Distribusi WhatsApp",
                sb_menu_invitation: "Kirim Undangan",
                sb_menu_tickets: "Kirim Tiket QR",
                sb_menu_reminder: "Kirim Reminder",
                sb_section_settings: "Pengaturan",
                sb_menu_event_settings: "Pengaturan Acara",
                sb_menu_wa_settings: "Pengaturan WA & Twilio",
                sb_section_external: "Tautan Eksternal",
                sb_menu_public_form: "Form Publik",
                sb_logout: "Keluar (Logout)",
                sb_active_event: "Event Aktif",
                sb_monitor_all: "Pantau Semua",
                sb_manage: "Kelola",
                footer_system_name: "Sistem Presensi Resmi",
                sb_all_events: "Semua Event (Pantau Keseluruhan)",
                btn_dashboard: "Dashboard",
                btn_cancel: "Batal",
                btn_close: "Tutup",
                btn_edit_tpl_default: "Edit Template Default",
                btn_twilio_settings: "Pengaturan Twilio & Template",
                btn_twilio_short: "Pengaturan Twilio",
                badge_locked: "Terkunci",
                locked_note_html: "<strong>Catatan:</strong> Pembuka (<em>Dear</em>) &amp; penutup (<em>Warm regards</em>) terkunci otomatis agar sesuai ketentuan WhatsApp API. Anda bebas mengubah atau menghapus seluruh isi pesan di tengah.",

                // Saved Template Bar & Excel Import
                tpl_saved_title: "Template Pesan Tersimpan",
                tpl_btn_clear: "Tulis Kosong",
                tpl_btn_save: "+ Simpan Template",
                tpl_select_placeholder: "— Pilih Template Pesan —",
                tpl_btn_delete: "Hapus",
                imp_title: "Import Data Excel (.xlsx / .csv)",
                imp_subtitle: "Mendukung header Bahasa Indonesia & Inggris, urutan kolom bebas, dan deteksi duplikat otomatis.",
                imp_template_hint: "Belum punya file atau mau pakai format standar?",
                imp_download_tpl: "Download Template (.xlsx)",
                imp_dropzone_title: "Klik untuk pilih file Excel (.xlsx, .csv, .ods)",
                imp_dropzone_desc: "Maksimal 20 MB. Jika file Anda masih berformat .xls lama, silakan Save As ke .xlsx terlebih dahulu.",
                imp_change_file: "Ganti File",
                imp_btn_process: "Proses Import",
                imp_example_title: "Contoh Format Isi Excel",
                imp_example_note: "Urutan kolom bebas (otomatis terdeteksi)",
                imp_col_name: "Nama Lengkap",
                imp_col_phone: "No. HP / WhatsApp",
                imp_col_email: "Email",
                imp_col_company: "Perusahaan",
                imp_col_position: "Jabatan",
                imp_col_industry: "Industri",
                imp_col_subindustry: "Sub-Industri",
                btn_export_filtered: "Export Sesuai Filter",
                btn_export_attended_only: "Export Yang Hadir Saja",

                // Event Settings, Invitation, Tickets, Reminder, Scan, WA Settings
                ev_title: "Pengaturan Informasi Acara",
                ev_subtitle: "Kustomisasi informasi kegiatan yang tampil di halaman depan pendaftaran (Flyer, Waktu, Lokasi, Dresscode, dan Peta).",
                ev_btn_add: "Tambah Event Baru",
                ev_btn_view_public: "Lihat Halaman Depan",
                ev_create_title: "Buat Event Baru",
                ev_create_subtitle: "Link undangan & form pendaftaran unik akan dibuat otomatis.",
                ev_btn_save_create: "Simpan & Buat Event",
                ev_list_title: "Daftar Event",
                ev_list_subtitle: "Setiap event memiliki link undangan, form pendaftaran, dan data peserta yang terpisah.",
                inv_title: "Kirim Undangan Pendaftaran Acara",
                inv_subtitle: "Bagikan tautan pendaftaran acara resmi kepada tamu VIP melalui Salin Teks, WhatsApp Web, atau Twilio API dengan lampiran flyer acara.",
                inv_deadline_title: "Batas Waktu Kadaluarsa Undangan",
                inv_deadline_subtitle: "Atur batas waktu pendaftaran sebelum link form ditutup otomatis.",
                inv_btn_copy: "Salin Pesan Undangan",
                inv_btn_wa_web: "Buka WhatsApp Web",
                inv_btn_send_wa: "Kirim WhatsApp",
                inv_btn_send_email: "Kirim Email",
                inv_db_title: "Database Calon Tamu Undangan",
                inv_db_subtitle: "Input atau simpan daftar kontak yang ingin diundang, lalu pilih untuk blast Twilio massal.",
                inv_btn_add_guest: "Tambah Tamu",
                inv_btn_paste: "Paste Banyak Nomor",
                inv_tab_guests: "Calon Tamu (Target Blast)",
                inv_tab_guests_short: "Calon Tamu",
                inv_tab_participants: "Peserta Terdaftar",
                inv_search_placeholder: "Cari nama, instansi, industri...",
                inv_filter_status_all: "Semua Status",
                inv_filter_status_sent: "Terkirim",
                inv_btn_select_visible: "Pilih yang Tampil",
                inv_th_name: "Nama & Instansi",
                inv_th_contact: "Kontak (WA & Email)",
                inv_th_status: "Status",
                inv_th_action: "Aksi Cepat",
                inv_empty_participants: "Belum ada peserta yang mendaftar di sistem.",
                tkt_unit_participants: "Peserta",
                tkt_table_subtitle: "Pilih peserta untuk mengirimkan tiket via Twilio atau klik untuk preview.",
                tkt_search_placeholder: "Cari nama / token / instansi...",
                tkt_select_all: "Pilih Semua Peserta",
                tkt_th_code: "Kode Tiket",
                tkt_empty: "Belum ada data peserta terdaftar di database.",
                rem_table_title: "Daftar Tamu & Respon Kehadiran",
                rem_table_subtitle: "Pilih tamu untuk blast reminder massal atau filter berdasarkan konfirmasi hadir/batal.",
                rem_tab_all: "Semua",
                rem_tab_pending: "Belum Respon",
                rem_tab_yes: "Hadir",
                rem_tab_no: "Batal",
                rem_search_placeholder: "Cari nama / instansi...",
                rem_th_rsvp: "Status Konfirmasi",
                rem_empty: "Belum ada data peserta terdaftar.",
                ed_insert_vars: "Sisipkan Variabel Otomatis +",
                ed_reset_tpl: "Reset ke template asal",
                ed_save_main_tpl: "Simpan Sebagai Template Utama",
                ed_guest_name: "Nama Tamu / Penerima",
                ed_participant_name: "Nama Peserta",
                ed_wa_number: "Nomor WhatsApp",
                ed_wa_optional: "(opsional untuk salin)",
                ed_copy_msg: "Salin Pesan",
                ed_open_wa_web: "Buka WhatsApp Web",
                ed_send_wa: "Kirim WhatsApp",
                ed_preview_footer: "Pratinjau tampilan pesan yang diterima tamu di WhatsApp",
                tkt_body_label: "Isi Pesan WhatsApp Tiket",
                tkt_copy_btn: "Salin Pesan Tiket",
                tkt_media_hint: "Pesan menyertakan link tiket web & gambar media via Twilio",
                inv_gen_title: "Generator Undangan Tamu",
                inv_gen_subtitle: "Sesuaikan target penerima dan isi pesan sebelum dibagikan.",
                inv_body_label: "Isi Pesan WhatsApp Undangan",
                inv_reg_link_label: "Tautan registrasi:",
                rem_gen_title: "Generator Pesan Pengingat",
                rem_gen_subtitle: "Pilih preset template atau sesuaikan pesan pengingat.",
                rem_preset_label: "Pilihan Preset Template:",
                rem_attach_label: "Sisipkan Link Lampiran (Event Deck / Perubahan Rundown):",
                rem_body_label: "Isi Pesan WhatsApp Reminder",
                rem_btn_opt_label: "Tombol Konfirmasi di WhatsApp (Opsional)",
                rem_sim_btns: "Simulasi Tombol WhatsApp:",
                rem_stat_awaiting: "Belum Respon",
                rem_stat_awaiting_sub: "Menunggu balasan",
                rem_stat_yes_sub: "Konfirmasi Yes",
                rem_stat_no_sub: "Konfirmasi No",
                rem_preset_h0: "Reminder Hari-H",
                flyer_toggle_label: "Lampirkan gambar flyer pada pesan WhatsApp (Twilio Media & Live Preview)",
                flyer_btn_upload: "Unggah / Ganti Flyer Baru",
                flyer_btn_crop: "Potong / Crop Flyer",
                flyer_btn_view: "Lihat Flyer",
                flyer_badge_none: "Tanpa Flyer",
                flyer_badge_active: "Flyer Aktif",
                flyer_desc_short: "Poster ini akan dikirim bersamaan dengan pesan acara.",
                tkt_gen_title: "Generator Tiket Presensi QR",
                tkt_gen_subtitle: "Sesuaikan data peserta dan format pesan tiket QR sebelum dikirimkan.",
                tkt_badge: "Tiket Presensi",
                ed_company: "Instansi / Perusahaan",
                ed_position: "Jabatan",
                inv_deadline_toggle: "Aktifkan batas waktu kadaluarsa (Tutup pendaftaran otomatis setelah waktu ini)",
                inv_deadline_time: "Waktu Deadline",
                inv_deadline_text: "Teks Pada Pesan & Form",
                inv_deadline_save: "Simpan Batas Waktu",
                inv_deadline_none: "Tanpa Batas",
                inv_deadline_active: "Batas Aktif",
                tkt_title: "Kirim Tiket Presensi QR",
                tkt_subtitle: "Kirimkan kartu tiket masuk ber-QR Code dan flyer acara resmi kepada peserta terdaftar via WhatsApp & Twilio API.",
                flyer_card_title: "Lampiran Flyer Acara (Gambar WhatsApp)",
                flyer_card_subtitle: "Lampirkan poster/flyer acara secara otomatis bersama pesan tiket presensi.",
                rem_title: "Kirim Pengingat & Konfirmasi Kehadiran",
                rem_subtitle: "Kirim pengingat acara (H-3, H-1, atau Hari-H) kepada peserta terdaftar dengan opsi konfirmasi kehadiran Yes/No dan lampiran flyer acara.",
                rem_stat_total: "Total Peserta",
                rem_stat_verified: "Pendaftar terverifikasi",
                scan_title: "Scanner Presensi Kehadiran",
                scan_subtitle: "Arahkan kamera ke tiket QR peserta atau ketikkan kode tiket untuk memverifikasi kehadiran.",
                scan_btn_tv: "Mode Layar TV",
                scan_btn_add: "Tambah Peserta",
                scan_area_title: "Area Pemindaian QR",
                scan_cam_back: "Kamera Belakang",
                scan_btn_start_cam: "Nyalakan Kamera",
                scan_cam_inactive: "Kamera Belum Aktif",
                scan_cam_hint_html: "Klik tombol <strong>\"Nyalakan Kamera\"</strong> di atas untuk memindai QR code tiket.",
                scan_center_hint: "Pastikan QR Code tiket berada tepat di tengah area pemindaian.",
                scan_manual_label: "Input Kode Tiket Manual / Barcode Scanner Fisik",
                scan_manual_hint: "Tekan Enter atau klik tombol ceklis setelah memasukkan kode tiket.",
                scan_recent_title: "Presensi Baru Terverifikasi",
                scan_recent_subtitle: "Riwayat presensi peserta hari ini",
                scan_empty_today: "Belum ada peserta yang presensi hari ini.",
                was_title: "Pengaturan WhatsApp & Twilio",
                was_subtitle: "Kelola kredensial akun Twilio, nomor pengirim, dan 3 slot Content SID resmi Meta untuk broadcast otomatis.",
                was_cred_title: "Kredensial Akun Twilio",
                was_cred_subtitle: "Didapat dari Console Twilio (Dashboard Akun Anda).",
                was_mode_label: "Mode Pengiriman Twilio",
                was_btn_save: "Simpan Pengaturan Twilio",
                was_test_title: "Uji Coba Pengiriman",
                was_test_subtitle: "Pastikan kredensial & saldo Twilio aktif dengan mengirim pesan tes.",
                was_btn_test: "Kirim Pesan Uji Coba",
                was_editor_title: "Editor Format Pesan",
                was_editor_subtitle: "Format kata-kata teks & template pesan dikelola langsung pada halaman kerja masing-masing:",

                // Mobile Bottom Nav
                mobile_tab_home: "Beranda",
                mobile_tab_invitation: "Undangan",
                mobile_tab_scan: "Scan QR",
                mobile_tab_tickets: "Tiket QR",
                mobile_tab_menu: "Menu",

                // Dashboard Buttons & Stats
                btn_print_id_card: "Cetak ID Card",
                btn_export_excel: "Export Excel",
                btn_scanner_qr: "Scanner QR",
                btn_new_participant: "Pendaftar Baru",
                
                stat_total_registered: "Total Pendaftar",
                stat_today: "hari ini",
                stat_official_basis: "Basis pendaftar resmi",
                stat_attended_location: "Hadir di Lokasi",
                stat_of: "dari",
                stat_not_attended_yet: "belum hadir",
                stat_rsvp_status: "Status RSVP",
                stat_rsvp_attending: "Hadir",
                stat_rsvp_declined: "Batal",
                stat_rsvp_pending: "Nunggu",
                stat_from_whatsapp: "Dari RSVP WhatsApp",
                stat_attendance_rate: "Tingkat Hadir",
                stat_total_ratio: "Rasio kehadiran total",
                
                filter_search_placeholder: "Cari nama, instansi, WhatsApp...",
                filter_status_all: "Semua Presensi di Lokasi",
                filter_status_not_attended: "Belum Hadir",
                filter_status_attended: "Sudah Hadir",
                filter_rsvp_all: "Semua Status RSVP",
                filter_rsvp_attending: "Pasti Hadir",
                filter_rsvp_declined: "Berhalangan",
                filter_rsvp_pending: "Belum Respon",
                filter_date_all: "Semua Tanggal",
                filter_date_today: "Daftar Hari Ini",
                btn_search: "Cari",
                
                bulk_selected: "peserta dipilih",
                bulk_delete_btn: "Hapus Terpilih",
                
                th_no: "No",
                th_name: "Nama Lengkap",
                th_company_pos: "Instansi & Jabatan",
                th_whatsapp: "WhatsApp",
                th_attendance_rsvp: "Presensi & RSVP",
                th_action: "Aksi",
                
                action_mark_attendance: "Tandai Hadir",
                action_cancel_attendance: "Batalkan Hadir",
                action_view_ticket: "Lihat Tiket QR",
                action_send_wa_blast: "Kirim WA Blast",
                action_send_wa_web: "Kirim WA Web",
                action_delete: "Hapus Peserta",
                empty_attendees: "Tidak ada data peserta yang cocok dengan filter pencarian.",
                btn_import_excel: "Import Excel",
                filter_industry_all: "Semua Industri",
                filter_approval_all: "Semua Seleksi",
                bulk_approve_btn: "Approve Terpilih",
                th_industry: "Industri",
                action_approve_deck: "✓ Approve & Kirim Deck",
                action_reject: "✕ Tolak (Reject)"
            },
            en: {
                // Topbar & Brand
                top_form_public: "Public Form",
                breadcrumb_brand: "Wonderful Attendance",
                page_dashboard: "Registrant Dashboard",

                // Sidebar Navigation
                sb_section_ops: "Attendance Operations",
                sb_menu_dashboard: "Registrant Dashboard",
                sb_menu_scanner: "Attendance Scanner",
                sb_menu_idcard: "Print Lanyard ID Card",
                sb_section_wa: "WhatsApp Distribution",
                sb_menu_invitation: "Send Invitations",
                sb_menu_tickets: "Send QR Tickets",
                sb_menu_reminder: "Send Reminders",
                sb_section_settings: "Settings",
                sb_menu_event_settings: "Event Settings",
                sb_menu_wa_settings: "WA & Twilio Settings",
                sb_section_external: "External Links",
                sb_menu_public_form: "Public Form",
                sb_logout: "Logout",
                sb_active_event: "Active Event",
                sb_monitor_all: "Monitor All",
                sb_manage: "Manage",
                footer_system_name: "Official Attendance System",
                sb_all_events: "All Events (Monitor All)",
                btn_dashboard: "Dashboard",
                btn_cancel: "Cancel",
                btn_close: "Close",
                btn_edit_tpl_default: "Edit Default Template",
                btn_twilio_settings: "Twilio & Template Settings",
                btn_twilio_short: "Twilio Settings",
                badge_locked: "Locked",
                locked_note_html: "<strong>Note:</strong> The greeting (<em>Dear</em>) &amp; closing (<em>Warm regards</em>) are automatically locked to comply with WhatsApp API rules. You are free to edit or clear the message body in between.",

                // Saved Template Bar & Excel Import
                tpl_saved_title: "Saved Message Templates",
                tpl_btn_clear: "Clear Editor",
                tpl_btn_save: "+ Save Template",
                tpl_select_placeholder: "— Select Message Template —",
                tpl_btn_delete: "Delete",
                imp_title: "Import Excel Data (.xlsx / .csv)",
                imp_subtitle: "Supports Indonesian & English headers, flexible column order, and automatic duplicate detection.",
                imp_template_hint: "Don't have a file yet or want to use the standard format?",
                imp_download_tpl: "Download Template (.xlsx)",
                imp_dropzone_title: "Click to choose an Excel file (.xlsx, .csv, .ods)",
                imp_dropzone_desc: "Max 20 MB. If your file is still in legacy .xls format, please Save As .xlsx first.",
                imp_change_file: "Change File",
                imp_btn_process: "Process Import",
                imp_example_title: "Example Excel Format",
                imp_example_note: "Flexible column order (auto-detected)",
                imp_col_name: "Full Name",
                imp_col_phone: "Phone / WhatsApp",
                imp_col_email: "Email",
                imp_col_company: "Company",
                imp_col_position: "Position",
                imp_col_industry: "Industry",
                imp_col_subindustry: "Sub-Industry",
                btn_export_filtered: "Export Current Filter",
                btn_export_attended_only: "Export Attended Only",

                // Event Settings, Invitation, Tickets, Reminder, Scan, WA Settings
                ev_title: "Event Information Settings",
                ev_subtitle: "Customize event details displayed on the public registration page (Flyer, Date/Time, Venue, Dresscode, and Map).",
                ev_btn_add: "Add New Event",
                ev_btn_view_public: "View Public Page",
                ev_create_title: "Create New Event",
                ev_create_subtitle: "A unique invitation link & registration form will be generated automatically.",
                ev_btn_save_create: "Save & Create Event",
                ev_list_title: "Event List",
                ev_list_subtitle: "Each event has its own invitation link, registration form, and isolated participant list.",
                inv_title: "Send Event Registration Invitations",
                inv_subtitle: "Share official event registration links to VIP guests via Copy Text, WhatsApp Web, or Twilio API with event flyer attachment.",
                inv_deadline_title: "Invitation & Registration Deadline",
                inv_deadline_subtitle: "Set a registration deadline before the form link closes automatically.",
                inv_btn_copy: "Copy Invitation Text",
                inv_btn_wa_web: "Open WhatsApp Web",
                inv_btn_send_wa: "Send WhatsApp",
                inv_btn_send_email: "Send Email",
                inv_db_title: "Invited Guest Database",
                inv_db_subtitle: "Add or save contacts to invite, then select them for bulk WhatsApp or Email blast.",
                inv_btn_add_guest: "Add Guest",
                inv_btn_paste: "Paste Multiple Numbers",
                inv_tab_guests: "Guests (Blast Target)",
                inv_tab_guests_short: "Guests",
                inv_tab_participants: "Registered Participants",
                inv_search_placeholder: "Search name, company, industry...",
                inv_filter_status_all: "All Statuses",
                inv_filter_status_sent: "Sent",
                inv_btn_select_visible: "Select Visible",
                inv_th_name: "Name & Company",
                inv_th_contact: "Contact (WA & Email)",
                inv_th_status: "Status",
                inv_th_action: "Quick Action",
                inv_empty_participants: "No participants have registered yet.",
                tkt_unit_participants: "Participants",
                tkt_table_subtitle: "Select participants to send QR tickets via Twilio/Email or click to preview.",
                tkt_search_placeholder: "Search name / token / company...",
                tkt_select_all: "Select All Participants",
                tkt_th_code: "Ticket Code",
                tkt_empty: "No registered participants in the database yet.",
                rem_table_title: "Guest List & RSVP Responses",
                rem_table_subtitle: "Select guests for bulk reminder blast or filter by attendance confirmation.",
                rem_tab_all: "All",
                rem_tab_pending: "Awaiting",
                rem_tab_yes: "Attending",
                rem_tab_no: "Declined",
                rem_search_placeholder: "Search name / company...",
                rem_th_rsvp: "RSVP Status",
                rem_empty: "No registered participants yet.",
                ed_insert_vars: "Insert Dynamic Variables +",
                ed_reset_tpl: "Reset to default template",
                ed_save_main_tpl: "Save as Main Template",
                ed_guest_name: "Guest / Recipient Name",
                ed_participant_name: "Participant Name",
                ed_wa_number: "WhatsApp Number",
                ed_wa_optional: "(optional for copy)",
                ed_copy_msg: "Copy Message",
                ed_open_wa_web: "Open WhatsApp Web",
                ed_send_wa: "Send WhatsApp",
                ed_preview_footer: "Live preview of the message received on WhatsApp",
                tkt_body_label: "Ticket WhatsApp Message Body",
                tkt_copy_btn: "Copy Ticket Message",
                tkt_media_hint: "Message includes web ticket link & flyer media via Twilio",
                inv_gen_title: "Guest Invitation Generator",
                inv_gen_subtitle: "Customize recipient and message content before sending.",
                inv_body_label: "Invitation WhatsApp Message Body",
                inv_reg_link_label: "Registration link:",
                rem_gen_title: "Reminder Message Generator",
                rem_gen_subtitle: "Choose a preset template or customize the reminder message.",
                rem_preset_label: "Template Presets:",
                rem_attach_label: "Insert Attachment Link (Event Deck / Rundown Update):",
                rem_body_label: "Reminder WhatsApp Message Body",
                rem_btn_opt_label: "WhatsApp Confirmation Buttons (Optional)",
                rem_sim_btns: "WhatsApp Button Preview:",
                rem_stat_awaiting: "Awaiting Response",
                rem_stat_awaiting_sub: "Awaiting reply",
                rem_stat_yes_sub: "Confirmed Yes",
                rem_stat_no_sub: "Confirmed No",
                rem_preset_h0: "Event Day Reminder",
                flyer_toggle_label: "Attach flyer image to WhatsApp message (Twilio Media & Live Preview)",
                flyer_btn_upload: "Upload / Replace Flyer",
                flyer_btn_crop: "Crop Flyer",
                flyer_btn_view: "View Flyer",
                flyer_badge_none: "No Flyer",
                flyer_badge_active: "Flyer Active",
                flyer_desc_short: "This poster will be attached automatically with the event message.",
                tkt_gen_title: "QR Attendance Ticket Generator",
                tkt_gen_subtitle: "Customize participant details and QR ticket message format before sending.",
                tkt_badge: "Attendance Ticket",
                ed_company: "Company / Organization",
                ed_position: "Position",
                inv_deadline_toggle: "Enable registration deadline (Auto-close registration after this time)",
                inv_deadline_time: "Deadline Time",
                inv_deadline_text: "Display Text on Message & Form",
                inv_deadline_save: "Save Deadline",
                inv_deadline_none: "No Limit",
                inv_deadline_active: "Deadline Active",
                tkt_title: "Send QR Attendance Tickets",
                tkt_subtitle: "Send QR Code entry tickets and official event flyers to registered participants via WhatsApp & Twilio API.",
                flyer_card_title: "Event Flyer Attachment (WhatsApp Image)",
                flyer_card_subtitle: "Automatically attach the event poster/flyer along with the attendance ticket message.",
                rem_title: "Send Reminders & Attendance Confirmation",
                rem_subtitle: "Send event reminders (D-3, D-1, or Event Day) to registered participants with Yes/No RSVP confirmation and event flyer attachment.",
                rem_stat_total: "Total Participants",
                rem_stat_verified: "Verified registrants",
                scan_title: "Attendance QR Scanner",
                scan_subtitle: "Point the camera at a participant's QR ticket or enter the ticket code to verify attendance.",
                scan_btn_tv: "TV Display Mode",
                scan_btn_add: "Add Participant",
                scan_area_title: "QR Scanning Area",
                scan_cam_back: "Back Camera",
                scan_btn_start_cam: "Start Camera",
                scan_cam_inactive: "Camera Not Active",
                scan_cam_hint_html: "Click the <strong>\"Start Camera\"</strong> button above to scan a ticket QR code.",
                scan_center_hint: "Make sure the ticket QR Code is centered inside the scanning area.",
                scan_manual_label: "Manual Ticket Code / Physical Barcode Scanner Input",
                scan_manual_hint: "Press Enter or click the check button after entering the ticket code.",
                scan_recent_title: "Recently Verified Attendance",
                scan_recent_subtitle: "Today's participant check-in history",
                scan_empty_today: "No participants have checked in today.",
                was_title: "WhatsApp & Twilio Settings",
                was_subtitle: "Manage Twilio account credentials, sender number, and 3 official Meta Content SID slots for automated broadcasts.",
                was_cred_title: "Twilio Account Credentials",
                was_cred_subtitle: "Obtained from the Twilio Console (Your Account Dashboard).",
                was_mode_label: "Twilio Delivery Mode",
                was_btn_save: "Save Twilio Settings",
                was_test_title: "Test Delivery",
                was_test_subtitle: "Verify your Twilio credentials & balance by sending a test message.",
                was_btn_test: "Send Test Message",
                was_editor_title: "Message Format Editor",
                was_editor_subtitle: "Message wording & templates are managed directly on each respective page:",

                // Mobile Bottom Nav
                mobile_tab_home: "Home",
                mobile_tab_invitation: "Invitations",
                mobile_tab_scan: "Scan QR",
                mobile_tab_tickets: "QR Tickets",
                mobile_tab_menu: "Menu",

                // Dashboard Buttons & Stats
                btn_print_id_card: "Print ID Cards",
                btn_export_excel: "Export Excel",
                btn_scanner_qr: "QR Scanner",
                btn_new_participant: "New Registrant",
                
                stat_total_registered: "Total Registrants",
                stat_today: "today",
                stat_official_basis: "Official registration base",
                stat_attended_location: "Present On-Site",
                stat_of: "of",
                stat_not_attended_yet: "not attended yet",
                stat_rsvp_status: "RSVP Status",
                stat_rsvp_attending: "Attending",
                stat_rsvp_declined: "Declined",
                stat_rsvp_pending: "Pending",
                stat_from_whatsapp: "From WhatsApp RSVP",
                stat_attendance_rate: "Attendance Rate",
                stat_total_ratio: "Total attendance ratio",
                
                filter_search_placeholder: "Search name, institution, WhatsApp...",
                filter_status_all: "All On-Site Attendance",
                filter_status_not_attended: "Not Attended Yet",
                filter_status_attended: "Attended",
                filter_rsvp_all: "All RSVP Statuses",
                filter_rsvp_attending: "Will Attend",
                filter_rsvp_declined: "Cannot Attend",
                filter_rsvp_pending: "Awaiting Response",
                filter_date_all: "All Dates",
                filter_date_today: "Registered Today",
                btn_search: "Search",
                
                bulk_selected: "participants selected",
                bulk_delete_btn: "Delete Selected",
                
                th_no: "No",
                th_name: "Full Name",
                th_company_pos: "Company & Position",
                th_whatsapp: "WhatsApp",
                th_attendance_rsvp: "Attendance & RSVP",
                th_action: "Action",
                
                action_mark_attendance: "Mark Present",
                action_cancel_attendance: "Cancel Attendance",
                action_view_ticket: "View QR Ticket",
                action_send_wa_blast: "Send WA Blast",
                action_send_wa_web: "Send WA Web",
                action_delete: "Delete Participant",
                empty_attendees: "No participant data matches the search filter.",
                btn_import_excel: "Import Excel",
                filter_industry_all: "All Industries",
                filter_approval_all: "All Approvals",
                bulk_approve_btn: "Approve Selected",
                th_industry: "Industry",
                action_approve_deck: "✓ Approve & Send Deck",
                action_reject: "✕ Reject"
            }
        };

        window.currentAdminLang = localStorage.getItem('admin_lang') || localStorage.getItem('app_lang') || 'id';

        function setAdminLanguage(lang) {
            window.currentAdminLang = lang;
            localStorage.setItem('admin_lang', lang);
            localStorage.setItem('app_lang', lang);
            applyAdminLanguage(lang);
        }

        function applyAdminLanguage(lang) {
            const dict = window.adminTranslations[lang] || window.adminTranslations.id;
            
            // Update button styles
            const btnId = document.getElementById('adminLangBtnId');
            const btnEn = document.getElementById('adminLangBtnEn');
            if (btnId && btnEn) {
                if (lang === 'en') {
                    btnEn.className = "px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer text-white bg-slate-900 shadow-xs";
                    btnId.className = "px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer text-slate-500 hover:text-slate-900";
                } else {
                    btnId.className = "px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer text-white bg-slate-900 shadow-xs";
                    btnEn.className = "px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer text-slate-500 hover:text-slate-900";
                }
            }

            // Translate elements with data-i18n
            document.querySelectorAll('[data-i18n]').forEach(el => {
                const key = el.getAttribute('data-i18n');
                if (dict[key]) {
                    el.innerText = dict[key];
                }
            });

            // Translate elements with data-i18n-html
            document.querySelectorAll('[data-i18n-html]').forEach(el => {
                const key = el.getAttribute('data-i18n-html');
                if (dict[key]) {
                    el.innerHTML = dict[key];
                }
            });

            // Translate placeholders
            document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
                const key = el.getAttribute('data-i18n-placeholder');
                if (dict[key]) {
                    el.setAttribute('placeholder', dict[key]);
                }
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            applyAdminLanguage(window.currentAdminLang);
        });
    </script>

    @stack('scripts')
</body>
</html>
