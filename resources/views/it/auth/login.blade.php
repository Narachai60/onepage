@php
    $hospitalName = \App\Models\Setting::getValue('hospital_name', 'โรงพยาบาล');
    $hospitalSubtitle = \App\Models\Setting::getValue('hospital_subtitle', 'กลุ่มงานประชาสัมพันธ์และสารสนเทศ');
    $hospitalLogoPath = \App\Models\Setting::getValue('hospital_logo');
    $hospitalLogoUrl = $hospitalLogoPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($hospitalLogoPath) : null;
@endphp
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบผู้ดูแล IT — {{ $hospitalName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700&family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Sarabun', ui-sans-serif, system-ui, sans-serif; }
        h1, h2, h3, .font-heading { font-family: 'Prompt', 'Sarabun', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        {{-- Brand Card Header --}}
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-white/10 backdrop-blur border border-white/15 shadow-lg mb-4 overflow-hidden">
                @if($hospitalLogoUrl)
                    <img src="{{ $hospitalLogoUrl }}" alt="{{ $hospitalName }}" class="w-12 h-12 object-contain">
                @else
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-teal-400 to-sky-500 flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6" />
                        </svg>
                    </div>
                @endif
            </div>
            <h1 class="font-heading text-2xl font-bold text-white tracking-tight">{{ $hospitalName }}</h1>
            <p class="text-sm text-teal-200/80 mt-1">{{ $hospitalSubtitle }}</p>
        </div>

        {{-- Login Card --}}
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/80 overflow-hidden">
            <div class="bg-gradient-to-r from-teal-700 to-sky-700 px-6 py-4 text-white">
                <h2 class="font-heading font-semibold text-base">เข้าสู่ระบบจัดการ Onepage (IT Admin)</h2>
                <p class="text-xs text-teal-100 mt-0.5">สำหรับเจ้าหน้าที่ศูนย์คอมพิวเตอร์ / ประชาสัมพันธ์</p>
            </div>

            <div class="p-6 sm:p-7">
                @if(session('status'))
                    <div class="mb-4 rounded-xl bg-sky-50 border border-sky-200 px-4 py-3 text-sm text-sky-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('it.login.submit') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="login" class="block text-sm font-medium text-slate-700 mb-1.5">
                            ชื่อผู้ใช้ หรือ อีเมล
                        </label>
                        <input
                            type="text"
                            id="login"
                            name="login"
                            value="{{ old('login') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="เช่น itadmin หรือ itadmin@hospital.local"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none transition"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">
                            รหัสผ่าน
                        </label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="กรอกรหัสผ่าน"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none transition"
                        >
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                {{ old('remember') ? 'checked' : '' }}
                                class="w-4 h-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                            >
                            <span>จดจำการเข้าสู่ระบบ</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full mt-2 rounded-xl bg-teal-700 hover:bg-teal-800 active:bg-teal-900 text-white font-heading font-medium text-sm py-3 px-4 shadow-md shadow-teal-900/15 transition flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        <span>เข้าสู่ระบบผู้ดูแล IT</span>
                    </button>
                </form>

                @if(app()->environment('local'))
                    <div class="mt-5 pt-4 border-t border-slate-100 text-center">
                        <p class="text-xs text-slate-400">
                            บัญชีทดสอบเริ่มต้น: <span class="font-mono text-slate-600">itadmin</span> / <span class="font-mono text-slate-600">password1234</span>
                        </p>
                    </div>
                @endif
            </div>
        </div>

        <div class="mt-5 text-center">
            <a href="{{ route('public.studio') }}" class="inline-flex items-center gap-1.5 text-sm text-teal-200 hover:text-white transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>กลับไปยังหน้าสร้าง Onepage ประชาสัมพันธ์</span>
            </a>
        </div>
    </div>
</body>
</html>
