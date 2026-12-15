@extends('layouts.it')

@section('title', 'จัดการเทมเพลต Onepage')
@section('page_title', 'จัดการเทมเพลต Onepage')
@section('page_subtitle', 'กำหนดรูปแบบ สีอัตลักษณ์ (CI) และขนาดมาตรฐานสำหรับเจ้าหน้าที่ในการสร้างสื่อ')

@section('header_actions')
    <a href="{{ route('it.templates.create') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-medium px-4 py-2 shadow-sm transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        <span>สร้างเทมเพลตใหม่</span>
    </a>
@endsection

@section('content')
    @php
        $categoryLabels = \App\Models\Template::CATEGORIES;
        $categoryColors = [
            'general' => 'bg-teal-50 text-teal-700 border-teal-200',
            'event' => 'bg-sky-50 text-sky-700 border-sky-200',
            'service_hours' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'health_tip' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'urgent' => 'bg-rose-50 text-rose-700 border-rose-200',
        ];
    @endphp

    @if($templates->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
            <p class="font-heading font-semibold text-slate-800">ยังไม่มีเทมเพลตในระบบ</p>
            <p class="text-sm text-slate-500 mt-1">เริ่มต้นสร้างเทมเพลตมาตรฐานโรงพยาบาลเพื่อให้เจ้าหน้าที่ใช้งาน</p>
            <a href="{{ route('it.templates.create') }}"
               class="inline-flex items-center gap-2 mt-4 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-medium px-4 py-2.5 transition">
                <span>+ สร้างเทมเพลตแรก</span>
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($templates as $template)
                @php
                    $cfg = is_array($template->layout_config) ? $template->layout_config : [];
                    $primary = $cfg['primaryColor'] ?? '#0F766E';
                    $secondary = $cfg['secondaryColor'] ?? '#0284C7';
                    $accent = $cfg['accentColor'] ?? '#14B8A6';
                    $bg = $cfg['background'] ?? '#F8FAFC';
                    $catLabel = $categoryLabels[$template->category] ?? $template->category;
                    $catClass = $categoryColors[$template->category] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col hover:shadow-md transition">
                    {{-- Visual Header / Thumbnail Preview --}}
                    <div class="relative h-36 border-b border-slate-100 overflow-hidden" style="background-color: {{ $bg }};">
                        @if($template->thumbnail_url)
                            <img src="{{ $template->thumbnail_url }}" alt="{{ $template->name }}" class="w-full h-full object-cover">
                        @else
                            <div class="h-10 px-4 flex items-center justify-between text-white text-xs font-medium" style="background-color: {{ $primary }};">
                                <span class="truncate">{{ $cfg['header']['badgeText'] ?? $catLabel }}</span>
                                <span class="font-mono text-[11px] opacity-90">{{ $template->aspect_ratio }}</span>
                            </div>
                            <div class="p-4 space-y-2">
                                <div class="h-3 w-3/4 rounded" style="background-color: {{ $primary }}; opacity: 0.85;"></div>
                                <div class="h-2.5 w-1/2 rounded" style="background-color: {{ $secondary }}; opacity: 0.7;"></div>
                                <div class="h-2 w-5/6 rounded bg-slate-300/80"></div>
                                <div class="h-2 w-2/3 rounded bg-slate-300/60"></div>
                            </div>
                            <div class="absolute bottom-0 inset-x-0 h-3" style="background-color: {{ $secondary }};"></div>
                        @endif

                        <div class="absolute top-2.5 right-2.5">
                            @if($template->is_active)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500 text-white shadow-sm">เปิดใช้งาน</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-600 text-white shadow-sm">ปิดใช้งาน</span>
                            @endif
                        </div>
                    </div>

                    {{-- Body --}}
                    <div class="p-5 flex-1 flex flex-col">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $catClass }}">
                                {{ $catLabel }}
                            </span>
                            <span class="text-xs font-mono text-slate-500">
                                {{ $template->aspect_ratio }} · {{ $template->width }}×{{ $template->height }}
                            </span>
                        </div>

                        <h3 class="font-heading font-semibold text-slate-900 text-base leading-snug">{{ $template->name }}</h3>
                        <p class="text-xs font-mono text-slate-400 mt-0.5 truncate">{{ $template->slug }}</p>

                        {{-- Color Swatches --}}
                        <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full border border-slate-200 shadow-inner" style="background-color: {{ $primary }};" title="สีหลัก: {{ $primary }}"></span>
                                <span class="w-5 h-5 rounded-full border border-slate-200 shadow-inner" style="background-color: {{ $secondary }};" title="สีรอง: {{ $secondary }}"></span>
                                <span class="w-5 h-5 rounded-full border border-slate-200 shadow-inner" style="background-color: {{ $accent }};" title="สีเน้น: {{ $accent }}"></span>
                                <span class="w-5 h-5 rounded-full border border-slate-300 shadow-inner" style="background-color: {{ $bg }};" title="สีพื้นหลัง: {{ $bg }}"></span>
                            </div>
                            <span class="text-xs text-slate-400">ลำดับ: {{ $template->sort_order }}</span>
                        </div>

                        {{-- Actions --}}
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <a href="{{ route('it.templates.edit', $template) }}"
                               class="flex-1 text-center rounded-xl bg-slate-100 hover:bg-teal-50 hover:text-teal-800 text-slate-700 text-xs font-semibold py-2 px-3 transition">
                                แก้ไขเทมเพลต
                            </a>
                            <form method="POST" action="{{ route('it.templates.destroy', $template) }}"
                                  onsubmit="return confirm('ยืนยันการลบเทมเพลต &quot;{{ $template->name }}&quot; ?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="rounded-xl border border-rose-200 hover:bg-rose-50 text-rose-600 text-xs font-medium py-2 px-3 transition">
                                    ลบ
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
