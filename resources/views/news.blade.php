@extends('layouts.public')

@section('title', 'ข่าวประชาสัมพันธ์ — ' . ($branding['hospital_name'] ?? 'Hospital Onepage'))

@push('vite')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endpush

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    {{-- Header Banner --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="bg-gradient-to-r from-teal-700 via-teal-700 to-sky-600 px-6 sm:px-8 py-8 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-xs font-medium mb-3">
                    <span>Hospital News Board</span>
                    <span>•</span>
                    <span>เผยแพร่แล้ว {{ $announcements->total() }} รายการ</span>
                </div>
                <h1 class="font-heading text-2xl sm:text-3xl font-bold">
                    ข่าวประชาสัมพันธ์ {{ $branding['hospital_name'] ?? '' }}
                </h1>
                <p class="text-sm text-teal-50/90 mt-1.5 max-w-2xl">
                    รวมประกาศ ข่าวสารกิจกรรม ตารางให้บริการ และสาระความรู้สุขภาพที่ผ่านการอนุมัติเผยแพร่อย่างเป็นทางการ
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a
                    href="{{ route('public.studio') }}"
                    class="px-4 py-2.5 rounded-xl bg-white text-teal-800 hover:bg-teal-50 font-heading font-semibold text-sm shadow-sm inline-flex items-center gap-2 transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>สร้าง Onepage ใหม่</span>
                </a>
                <a
                    href="{{ route('api.v1.announcements') }}"
                    target="_blank"
                    class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 font-medium text-xs sm:text-sm inline-flex items-center gap-1.5 transition"
                >
                    <span>JSON API v1</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>
            </div>
        </div>

        {{-- Search Bar --}}
        <form method="GET" action="{{ route('public.news') }}" class="p-4 sm:px-8 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <input
                    type="text"
                    name="q"
                    value="{{ $search ?? '' }}"
                    placeholder="ค้นหาข่าวประชาสัมพันธ์ หัวข้อ แคปชัน หรือชื่อหน่วยงาน..."
                    class="w-full pl-4 pr-4 py-2.5 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition"
                >
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm transition"
                >
                    ค้นหา
                </button>
                @if(!empty($search))
                    <a
                        href="{{ route('public.news') }}"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 text-sm font-medium transition"
                    >
                        ล้างคำค้น
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Announcements Grid --}}
    @if($announcements->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($announcements as $item)
                @php
                    $categoryLabels = [
                        'general' => 'ประกาศทั่วไป',
                        'event' => 'กิจกรรม / อบรม',
                        'service_hours' => 'ตารางให้บริการ',
                        'health_tip' => 'สาระสุขภาพ',
                        'urgent' => 'แจ้งเตือนเร่งด่วน',
                    ];
                    $catKey = $item->template?->category ?? 'general';
                    $catLabel = $categoryLabels[$catKey] ?? 'ประชาสัมพันธ์';
                    $publishedAtStr = $item->published_at
                        ? $item->published_at->timezone('Asia/Bangkok')->format('d/m/Y H:i')
                        : $item->created_at?->timezone('Asia/Bangkok')->format('d/m/Y H:i');
                @endphp

                <article
                    class="group bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-teal-300 transition overflow-hidden flex flex-col cursor-pointer news-card"
                    data-title="{{ $item->title }}"
                    data-subtitle="{{ $item->subtitle ?? '' }}"
                    data-caption="{{ $item->caption ?? $item->body_text ?? '' }}"
                    data-image="{{ $item->image_url }}"
                    data-department="{{ $item->requester_department }}"
                    data-date="{{ $publishedAtStr }}"
                    data-code="{{ $item->tracking_code }}"
                    data-category="{{ $catLabel }}"
                >
                    {{-- Image Thumbnail --}}
                    <div class="relative aspect-[4/3] bg-slate-100 overflow-hidden border-b border-slate-100">
                        <img
                            src="{{ $item->image_url }}"
                            alt="{{ $item->title }}"
                            loading="lazy"
                            class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300"
                        >
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-white/90 backdrop-blur-sm text-teal-800 shadow-xs border border-teal-100">
                            {{ $catLabel }}
                        </span>
                    </div>

                    {{-- Card Body --}}
                    <div class="p-5 flex-1 flex flex-col">
                        <h2 class="font-heading font-bold text-slate-900 text-base line-clamp-2 group-hover:text-teal-700 transition-colors">
                            {{ $item->title }}
                        </h2>
                        @if($item->subtitle)
                            <p class="text-xs font-medium text-teal-700 mt-1 line-clamp-1">{{ $item->subtitle }}</p>
                        @endif
                        @if($item->caption || $item->body_text)
                            <p class="text-xs text-slate-500 mt-2 line-clamp-3 leading-relaxed">
                                {{ $item->caption ?: $item->body_text }}
                            </p>
                        @endif

                        <div class="mt-auto pt-4 flex items-center justify-between text-[11px] text-slate-400 border-t border-slate-100">
                            <span class="truncate max-w-[60%] font-medium text-slate-600">
                                {{ $item->requester_department }}
                            </span>
                            <span class="shrink-0">{{ $publishedAtStr }}</span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="pt-2">
            {{ $announcements->links() }}
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 p-14 text-center space-y-4">
            <div class="w-16 h-16 rounded-2xl bg-teal-50 text-teal-700 flex items-center justify-center mx-auto">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z" />
                </svg>
            </div>
            <div>
                <h2 class="font-heading text-lg font-bold text-slate-800">
                    {{ !empty($search) ? 'ไม่พบข่าวประชาสัมพันธ์ที่ตรงกับคำค้นหา' : 'ยังไม่มีข่าวประชาสัมพันธ์ที่เผยแพร่' }}
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    คุณสามารถสร้างภาพ Onepage และส่งให้เจ้าหน้าที่ไอทีอนุมัติเผยแพร่ได้ทันที
                </p>
            </div>
            <div>
                <a
                    href="{{ route('public.studio') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-heading font-semibold text-sm transition"
                >
                    <span>สร้าง Onepage ประชาสัมพันธ์</span>
                </a>
            </div>
        </div>
    @endif
</div>

{{-- Lightbox Modal --}}
<div id="news-modal" class="hidden fixed inset-0 z-50 bg-slate-900/75 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-5xl w-full max-h-[92vh] flex flex-col overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4 shrink-0">
            <div class="min-w-0">
                <span id="modal-category" class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-teal-50 text-teal-800 border border-teal-100 mb-1"></span>
                <h3 id="modal-title" class="font-heading font-bold text-slate-900 text-base sm:text-lg truncate"></h3>
            </div>
            <button
                type="button"
                id="news-modal-close"
                class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition shrink-0"
                aria-label="ปิด"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto studio-scroll p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 checker-bg rounded-xl border border-slate-200 p-3 flex items-center justify-center">
                <img id="modal-image" src="" alt="" class="max-h-[68vh] w-auto object-contain rounded-lg shadow-sm">
            </div>

            <div class="lg:col-span-5 space-y-4">
                <p id="modal-subtitle" class="text-sm font-semibold text-teal-700"></p>
                <div id="modal-caption" class="text-sm text-slate-700 whitespace-pre-line leading-relaxed bg-slate-50 border border-slate-100 rounded-xl p-4"></div>

                <div class="text-xs text-slate-500 space-y-1 pt-2 border-t border-slate-100">
                    <div>หน่วยงาน: <strong id="modal-department" class="text-slate-800"></strong></div>
                    <div>เผยแพร่เมื่อ: <strong id="modal-date" class="text-slate-800"></strong></div>
                    <div>รหัสอ้างอิง: <span id="modal-code" class="font-mono text-slate-700"></span></div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2">
                    <a
                        id="modal-download"
                        href="#"
                        download
                        class="flex-1 py-2.5 px-4 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-heading font-semibold text-xs sm:text-sm text-center transition"
                    >
                        ดาวน์โหลดภาพ Onepage
                    </a>
                    <button
                        type="button"
                        id="modal-copy-link"
                        class="py-2.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs sm:text-sm transition"
                    >
                        คัดลอกลิงก์ภาพ
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('news-modal');
    const closeBtn = document.getElementById('news-modal-close');
    const copyBtn = document.getElementById('modal-copy-link');
    let currentImageUrl = '';

    document.querySelectorAll('.news-card').forEach((card) => {
        card.addEventListener('click', function () {
            currentImageUrl = card.dataset.image || '';
            document.getElementById('modal-category').textContent = card.dataset.category || 'ประชาสัมพันธ์';
            document.getElementById('modal-title').textContent = card.dataset.title || '';
            document.getElementById('modal-image').src = currentImageUrl;
            document.getElementById('modal-image').alt = card.dataset.title || '';
            document.getElementById('modal-download').href = currentImageUrl;

            const subEl = document.getElementById('modal-subtitle');
            subEl.textContent = card.dataset.subtitle || '';
            subEl.classList.toggle('hidden', !card.dataset.subtitle);

            const capEl = document.getElementById('modal-caption');
            capEl.textContent = card.dataset.caption || 'ไม่มีข้อความเพิ่มเติม';

            document.getElementById('modal-department').textContent = card.dataset.department || '-';
            document.getElementById('modal-date').textContent = card.dataset.date || '-';
            document.getElementById('modal-code').textContent = card.dataset.code || '-';

            copyBtn.textContent = 'คัดลอกลิงก์ภาพ';
            modal.classList.remove('hidden');
        });
    });

    closeBtn.addEventListener('click', () => modal.classList.add('hidden'));
    modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.classList.add('hidden');
    });

    copyBtn.addEventListener('click', async () => {
        if (!currentImageUrl) return;
        try {
            await navigator.clipboard.writeText(currentImageUrl);
            copyBtn.textContent = 'คัดลอกแล้ว!';
            setTimeout(() => (copyBtn.textContent = 'คัดลอกลิงก์ภาพ'), 2000);
        } catch {
            window.prompt('คัดลอกลิงก์ภาพ:', currentImageUrl);
        }
    });
});
</script>
@endpush
