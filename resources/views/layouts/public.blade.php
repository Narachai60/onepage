<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>window.APP_BASE_URL = @json(rtrim(url('/'), '/'));</script>
    <title>@yield('title', ($branding['hospital_name'] ?? 'Hospital Onepage'))</title>

    {{-- Thai Google Fonts: Sarabun, Prompt, Kanit, Noto Sans Thai --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;500;600;700&family=Noto+Sans+Thai:wght@400;500;600;700&family=Prompt:wght@400;500;600;700&family=Sarabun:ital,wght@0,400;0,500;0,600;0,700;1,400;1,700&display=swap" rel="stylesheet">

    @stack('vite')
    @stack('head')
</head>
<body class="@yield('body_class', 'bg-slate-50 text-slate-900 antialiased min-h-screen flex flex-col')">
    {{-- Top Navigation Bar --}}
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-sm">
        <div class="@yield('nav_container_class', 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8')">
            <div class="flex items-center justify-between h-16 gap-3">
                {{-- Brand --}}
                <a href="{{ route('public.studio') }}" class="flex items-center gap-3 min-w-0 group">
                    @if(!empty($branding['hospital_logo_url']))
                        <img
                            src="{{ $branding['hospital_logo_url'] }}"
                            alt="{{ $branding['hospital_name'] ?? 'Hospital Logo' }}"
                            class="w-10 h-10 rounded-xl object-contain bg-teal-50 border border-teal-100 p-1 shrink-0"
                        >
                    @else
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-700 to-sky-600 flex items-center justify-center text-white shadow-sm shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="font-heading font-semibold text-slate-900 text-sm sm:text-base truncate group-hover:text-teal-700 transition-colors">
                            {{ $branding['hospital_name'] ?? 'ระบบจัดการ Onepage โรงพยาบาล' }}
                        </div>
                        <div class="text-xs text-slate-500 truncate hidden sm:block">
                            {{ $branding['hospital_subtitle'] ?? 'กลุ่มงานประชาสัมพันธ์และสารสนเทศ' }}
                        </div>
                    </div>
                </a>

                {{-- Desktop Navigation Links --}}
                <nav class="hidden md:flex items-center gap-1" aria-label="หลัก">
                    <a
                        href="{{ route('public.studio') }}"
                        class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors flex items-center gap-2 {{ request()->routeIs('public.studio') ? 'bg-teal-50 text-teal-700 ring-1 ring-teal-200/80' : 'text-slate-600 hover:text-teal-700 hover:bg-slate-100' }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.53 16.122a3 3 0 00-5.78 1.128 2.25 2.25 0 01-2.4 2.245 4.5 4.5 0 008.4-2.245c0-.399-.078-.78-.22-1.128zm0 0a15.998 15.998 0 003.388-1.62m-5.043-.025a15.994 15.994 0 011.622-3.395m3.42 3.42a15.995 15.995 0 004.764-4.648l3.876-5.814a1.151 1.151 0 00-1.597-1.597L14.146 6.32a15.996 15.996 0 00-4.649 4.763m3.42 3.42a6.776 6.776 0 00-3.42-3.42" />
                        </svg>
                        <span>สร้าง Onepage</span>
                    </a>
                    <a
                        href="{{ route('public.track') }}"
                        class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors flex items-center gap-2 {{ request()->routeIs('public.track') ? 'bg-teal-50 text-teal-700 ring-1 ring-teal-200/80' : 'text-slate-600 hover:text-teal-700 hover:bg-slate-100' }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <span>ติดตามสถานะ</span>
                    </a>
                    <a
                        href="{{ route('public.news') }}"
                        class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors flex items-center gap-2 {{ request()->routeIs('public.news') ? 'bg-teal-50 text-teal-700 ring-1 ring-teal-200/80' : 'text-slate-600 hover:text-teal-700 hover:bg-slate-100' }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z" />
                        </svg>
                        <span>ข่าวประชาสัมพันธ์</span>
                    </a>
                    <a
                        href="https://storage.workd.go.th/pb?id=0jpK3MI1fe"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors flex items-center gap-2 text-slate-600 hover:text-teal-700 hover:bg-slate-100"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                        </svg>
                        <span>คู่มือการใช้งาน</span>
                    </a>
                </nav>

                {{-- Right Actions --}}
                <div class="flex items-center gap-2 shrink-0">
                    @yield('nav_actions')
                    <a
                        href="{{ route('it.login') }}"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium text-slate-600 hover:text-teal-700 bg-slate-100/80 hover:bg-teal-50 border border-slate-200/80 transition-colors"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                        <span>สำหรับเจ้าหน้าที่ไอที</span>
                    </a>

                    {{-- Mobile Menu Toggle --}}
                    <button
                        type="button"
                        id="public-mobile-menu-btn"
                        class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-teal-500"
                        aria-label="เปิดเมนู"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Mobile Dropdown --}}
            <div id="public-mobile-menu" class="hidden md:hidden pb-3 pt-1 border-t border-slate-100 space-y-1">
                <a href="{{ route('public.studio') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('public.studio') ? 'bg-teal-50 text-teal-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    สร้าง Onepage
                </a>
                <a href="{{ route('public.track') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('public.track') ? 'bg-teal-50 text-teal-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    ติดตามสถานะ
                </a>
                <a href="{{ route('public.news') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('public.news') ? 'bg-teal-50 text-teal-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    ข่าวประชาสัมพันธ์
                </a>
                <a href="https://storage.workd.go.th/pb?id=0jpK3MI1fe" target="_blank" rel="noopener noreferrer" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-100">
                    คู่มือการใช้งาน
                </a>
                <a href="{{ route('it.login') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 border-t border-slate-100 mt-1 pt-2">
                    สำหรับเจ้าหน้าที่ไอที
                </a>
            </div>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1 flex flex-col">
        @yield('content')
    </main>

    @hasSection('hide_footer')
    @else
        <footer class="bg-white border-t border-slate-200/80 py-6 mt-auto">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <div>
                    <span class="font-medium text-slate-700">{{ $branding['hospital_name'] ?? 'ระบบจัดการ Onepage โรงพยาบาล' }}</span>
                    <span class="mx-1.5">•</span>
                    <span>{{ $branding['hospital_subtitle'] ?? 'กลุ่มงานประชาสัมพันธ์และสารสนเทศ' }}</span>
                </div>
                <div class="flex items-center gap-4">
                    <a href="{{ route('public.studio') }}" class="hover:text-teal-700">สร้าง Onepage</a>
                    <a href="{{ route('public.track') }}" class="hover:text-teal-700">ติดตามสถานะ</a>
                    <a href="{{ route('public.news') }}" class="hover:text-teal-700">ข่าวประชาสัมพันธ์</a>
                    <a href="{{ route('api.v1.announcements') }}" target="_blank" class="hover:text-teal-700">JSON API</a>
                </div>
            </div>
        </footer>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('public-mobile-menu-btn');
            const menu = document.getElementById('public-mobile-menu');
            if (btn && menu) {
                btn.addEventListener('click', () => menu.classList.toggle('hidden'));
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
