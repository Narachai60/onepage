@extends('layouts.public')

@section('title', 'ติดตามสถานะ — ' . ($branding['hospital_name'] ?? 'Hospital Onepage'))

@push('vite')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endpush

@section('content')
<div class="max-w-4xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
    {{-- Hero Search Card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="bg-gradient-to-r from-teal-700 to-sky-600 px-6 py-7 text-white">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-xs font-medium mb-3">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                <span>ระบบติดตามคำขอเผยแพร่ประชาสัมพันธ์</span>
            </div>
            <h1 class="font-heading text-2xl sm:text-3xl font-bold">ติดตามสถานะคำขอ Onepage</h1>
            <p class="text-sm text-teal-50/90 mt-1.5">
                กรอกรหัสติดตามงาน (เช่น <span class="font-mono font-semibold">OP-2026-0001</span>) เพื่อตรวจสอบสถานะการอนุมัติและลิงก์เผยแพร่
            </p>
        </div>

        <form id="track-search-form" class="p-6 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <input
                    id="track-code-input"
                    type="text"
                    name="code"
                    value="{{ $code ?? '' }}"
                    placeholder="กรอกรหัสติดตามงาน เช่น OP-2026-0001"
                    autocomplete="off"
                    class="w-full pl-4 pr-4 py-3 text-base font-mono uppercase tracking-wider bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition"
                >
            </div>
            <button
                type="submit"
                id="track-search-btn"
                class="px-6 py-3 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-heading font-semibold text-sm shadow-sm inline-flex items-center justify-center gap-2 transition shrink-0"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                <span>ตรวจสอบสถานะ</span>
            </button>
        </form>
    </div>

    {{-- Loading State --}}
    <div id="track-loading" class="hidden bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-3">
        <div class="w-9 h-9 border-4 border-teal-200 border-t-teal-700 rounded-full animate-spin mx-auto"></div>
        <p class="text-sm text-slate-500">กำลังค้นหาข้อมูลรหัสติดตามงาน...</p>
    </div>

    {{-- Error / Not Found State --}}
    <div id="track-error" class="hidden bg-rose-50 border border-rose-200 rounded-2xl p-6 flex items-start gap-3 text-rose-800">
        <svg class="w-6 h-6 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
        </svg>
        <div>
            <h2 class="font-heading font-bold text-base">ไม่พบข้อมูลรหัสติดตามงาน</h2>
            <p id="track-error-msg" class="text-sm text-rose-700 mt-0.5">กรุณาตรวจสอบตัวอักษรและตัวเลขอีกครั้ง</p>
        </div>
    </div>

    {{-- Result Container (populated via /api/submissions/track/{code}) --}}
    <div id="track-result" class="hidden bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs text-slate-400 uppercase tracking-wider">รหัสติดตามงาน</div>
                <div id="res-tracking-code" class="font-mono text-2xl font-bold text-slate-900 mt-0.5"></div>
            </div>
            <div id="res-status-badge"></div>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
            {{-- High-Res Thumbnail --}}
            <div class="md:col-span-5 space-y-3">
                <div class="checker-bg rounded-xl border border-slate-200 p-2 overflow-hidden">
                    <img
                        id="res-image"
                        src=""
                        alt="Onepage Preview"
                        class="w-full max-h-96 object-contain rounded-lg cursor-zoom-in"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <a
                        id="res-image-download"
                        href="#"
                        download
                        class="flex-1 py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold text-center transition"
                    >
                        ดาวน์โหลดภาพต้นฉบับ
                    </a>
                </div>
            </div>

            {{-- Details & Publish Logs --}}
            <div class="md:col-span-7 space-y-5">
                <div>
                    <h2 id="res-title" class="font-heading text-xl font-bold text-slate-900"></h2>
                    <p id="res-subtitle" class="text-sm text-teal-700 font-medium mt-1"></p>
                </div>

                {{-- Rejection Reason Callout --}}
                <div id="res-reject-box" class="hidden p-4 rounded-xl bg-rose-50 border border-rose-200 space-y-1">
                    <div class="text-xs font-bold text-rose-800">เหตุผลที่ไม่อนุมัติ / ขอให้แก้ไข</div>
                    <p id="res-reject-reason" class="text-sm text-rose-700 whitespace-pre-line"></p>
                </div>

                {{-- Requester Metadata --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-slate-50 rounded-xl p-4 border border-slate-100">
                    <div>
                        <span class="text-slate-400 block">ผู้ส่งคำขอ</span>
                        <span id="res-requester" class="font-semibold text-slate-800 mt-0.5 block"></span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">หน่วยงาน</span>
                        <span id="res-department" class="font-semibold text-slate-800 mt-0.5 block"></span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">วันที่ส่งคำขอ</span>
                        <span id="res-created-at" class="font-semibold text-slate-800 mt-0.5 block"></span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">สัดส่วนภาพ</span>
                        <span id="res-aspect" class="font-semibold text-slate-800 mt-0.5 block"></span>
                    </div>
                </div>

                {{-- Caption --}}
                <div id="res-caption-box" class="hidden space-y-1">
                    <div class="text-xs font-semibold text-slate-600">แคปชันที่ส่งเผยแพร่</div>
                    <div id="res-caption" class="text-sm text-slate-700 bg-slate-50 border border-slate-100 rounded-xl p-3.5 whitespace-pre-line leading-relaxed"></div>
                </div>

                {{-- Published Channels / Logs --}}
                <div class="space-y-2.5">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                        ช่องทางและผลการเผยแพร่
                    </div>
                    <div id="res-publish-logs" class="space-y-2"></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Lightbox Modal for full-size image --}}
<div id="track-lightbox" class="hidden fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
    <button
        type="button"
        id="track-lightbox-close"
        class="absolute top-4 right-4 p-2 rounded-full bg-white/15 hover:bg-white/25 text-white transition"
        aria-label="ปิด"
    >
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
    <img id="track-lightbox-img" src="" alt="Full Onepage" class="max-h-[90vh] max-w-[92vw] object-contain rounded-xl shadow-2xl">
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('track-search-form');
    const input = document.getElementById('track-code-input');
    const loadingEl = document.getElementById('track-loading');
    const errorEl = document.getElementById('track-error');
    const errorMsgEl = document.getElementById('track-error-msg');
    const resultEl = document.getElementById('track-result');

    const lightbox = document.getElementById('track-lightbox');
    const lightboxImg = document.getElementById('track-lightbox-img');
    const lightboxClose = document.getElementById('track-lightbox-close');
    const resImage = document.getElementById('res-image');

    const STATUS_MAP = {
        pending: { label: 'รออนุมัติ', cls: 'bg-amber-50 text-amber-800 border-amber-200 ring-amber-500/20' },
        published: { label: 'เผยแพร่แล้ว', cls: 'bg-emerald-50 text-emerald-800 border-emerald-200 ring-emerald-500/20' },
        partial_failed: { label: 'เผยแพร่บางส่วน', cls: 'bg-sky-50 text-sky-800 border-sky-200 ring-sky-500/20' },
        rejected: { label: 'ไม่อนุมัติ', cls: 'bg-rose-50 text-rose-800 border-rose-200 ring-rose-500/20' },
    };

    const CHANNEL_LABEL = {
        facebook: 'Facebook Page โรงพยาบาล',
        website: 'เว็บไซต์ข่าวประชาสัมพันธ์',
    };

    function formatThaiDate(isoStr) {
        if (!isoStr) return '-';
        try {
            return new Date(isoStr).toLocaleString('th-TH', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
            });
        } catch {
            return isoStr;
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderResult(data) {
        const sub = data.submission || {};
        const statusInfo = STATUS_MAP[data.status] || {
            label: data.status || 'ไม่ทราบสถานะ',
            cls: 'bg-slate-100 text-slate-700 border-slate-200',
        };

        document.getElementById('res-tracking-code').textContent = data.tracking_code || sub.tracking_code || '';
        document.getElementById('res-status-badge').innerHTML =
            `<span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border ring-2 ${statusInfo.cls}">${escapeHtml(statusInfo.label)}</span>`;

        const imgUrl = data.image_url || sub.image_url || '';
        resImage.src = imgUrl;
        document.getElementById('res-image-download').href = imgUrl;

        document.getElementById('res-title').textContent = sub.title || '-';
        const subEl = document.getElementById('res-subtitle');
        subEl.textContent = sub.subtitle || '';
        subEl.classList.toggle('hidden', !sub.subtitle);

        const rejectBox = document.getElementById('res-reject-box');
        if (data.status === 'rejected' && data.reject_reason) {
            document.getElementById('res-reject-reason').textContent = data.reject_reason;
            rejectBox.classList.remove('hidden');
        } else {
            rejectBox.classList.add('hidden');
        }

        document.getElementById('res-requester').textContent = sub.requester_name || '-';
        document.getElementById('res-department').textContent = sub.requester_department || '-';
        document.getElementById('res-created-at').textContent = formatThaiDate(sub.created_at);
        document.getElementById('res-aspect').textContent = sub.aspect_ratio || '1:1';

        const captionBox = document.getElementById('res-caption-box');
        if (sub.caption) {
            document.getElementById('res-caption').textContent = sub.caption;
            captionBox.classList.remove('hidden');
        } else {
            captionBox.classList.add('hidden');
        }

        const logsContainer = document.getElementById('res-publish-logs');
        const logs = Array.isArray(data.publish_logs) ? data.publish_logs : [];

        if (logs.length === 0) {
            const requested = [];
            if (sub.publish_to_facebook) requested.push('Facebook Page');
            if (sub.publish_to_website) requested.push('เว็บไซต์ข่าวประชาสัมพันธ์');
            logsContainer.innerHTML = `
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600">
                    ช่องทางที่ร้องขอ: <strong>${escapeHtml(requested.join(' และ ') || '-')}</strong>
                    <span class="block text-slate-400 mt-1">ยังไม่มีประวัติการเผยแพร่ (อยู่ระหว่างรอดำเนินการ)</span>
                </div>
            `;
        } else {
            logsContainer.innerHTML = logs.map((log) => {
                const isSuccess = log.status === 'success';
                const chName = CHANNEL_LABEL[log.channel] || log.channel;
                const badgeCls = isSuccess
                    ? 'bg-emerald-100 text-emerald-800'
                    : 'bg-rose-100 text-rose-800';
                const badgeText = isSuccess ? 'เผยแพร่สำเร็จ' : 'ไม่สำเร็จ';
                const linkHtml = log.external_url
                    ? `<a href="${escapeHtml(log.external_url)}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:text-teal-900 underline mt-1">เปิดดูโพสต์ที่เผยแพร่ &rarr;</a>`
                    : '';
                const errHtml = !isSuccess && log.error_message
                    ? `<p class="text-xs text-rose-600 mt-1">${escapeHtml(log.error_message)}</p>`
                    : '';

                return `
                    <div class="p-3.5 rounded-xl border ${isSuccess ? 'border-emerald-200 bg-emerald-50/40' : 'border-rose-200 bg-rose-50/40'} flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-semibold text-slate-800">${escapeHtml(chName)}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold ${badgeCls}">${badgeText}</span>
                            </div>
                            ${linkHtml}
                            ${errHtml}
                        </div>
                        <div class="text-[11px] text-slate-400 shrink-0">${escapeHtml(formatThaiDate(log.attempted_at))}</div>
                    </div>
                `;
            }).join('');
        }

        resultEl.classList.remove('hidden');
    }

    async function fetchTracking(code) {
        const cleanCode = (code || '').trim().toUpperCase();
        if (!cleanCode) return;

        input.value = cleanCode;
        loadingEl.classList.remove('hidden');
        errorEl.classList.add('hidden');
        resultEl.classList.add('hidden');

        // Keep URL query param in sync
        const url = new URL(window.location.href);
        url.searchParams.set('code', cleanCode);
        window.history.replaceState({}, '', url.toString());

        try {
            const resp = await fetch(`{{ url('/api/submissions/track') }}/${encodeURIComponent(cleanCode)}`, {
                headers: { 'Accept': 'application/json' },
            });
            const data = await resp.json();
            if (!resp.ok) {
                errorMsgEl.textContent = data.message || `ไม่พบรหัสติดตามงาน ${cleanCode}`;
                errorEl.classList.remove('hidden');
                return;
            }
            renderResult(data);
        } catch {
            errorMsgEl.textContent = 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง';
            errorEl.classList.remove('hidden');
        } finally {
            loadingEl.classList.add('hidden');
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        fetchTracking(input.value);
    });

    resImage.addEventListener('click', function () {
        if (!resImage.src) return;
        lightboxImg.src = resImage.src;
        lightbox.classList.remove('hidden');
    });

    lightboxClose.addEventListener('click', () => lightbox.classList.add('hidden'));
    lightbox.addEventListener('click', (e) => {
        if (e.target === lightbox) lightbox.classList.add('hidden');
    });

    // Auto-query if ?code= is present on page load
    const params = new URLSearchParams(window.location.search);
    const initialCode = params.get('code') || input.value;
    if (initialCode && initialCode.trim() !== '') {
        fetchTracking(initialCode);
    }
});
</script>
@endpush
