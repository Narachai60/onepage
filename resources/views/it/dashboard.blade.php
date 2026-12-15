@extends('layouts.it')

@section('title', 'แดชบอร์ดผู้ดูแลระบบ IT')
@section('page_title', 'แดชบอร์ดภาพรวมระบบ')
@section('page_subtitle', 'ติดตามสถานะคำขอประชาสัมพันธ์และการเชื่อมต่อช่องทางเผยแพร่')

@section('header_actions')
    <a href="{{ route('it.submissions.index', ['status' => 'pending']) }}"
       class="inline-flex items-center gap-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-medium px-4 py-2 shadow-sm transition">
        <span>คิวรออนุมัติ ({{ $stats['pending'] ?? 0 }})</span>
    </a>
@endsection

@section('content')
    @php
        $fbMode = $facebook['fb_mode'] ?? 'sandbox';
        $fbConfigured = !empty($facebook['fb_page_id']) && !empty($facebook['fb_access_token']);
        $webMode = $website['web_mode'] ?? 'builtin';
        $webEndpoint = $website['web_endpoint_url'] ?? '';

        $webModeLabels = [
            'builtin' => 'บอร์ดข่าวในตัว (/news)',
            'wordpress' => 'WordPress REST API',
            'webhook' => 'Custom REST API / Webhook',
        ];
    @endphp

    {{-- KPI Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('it.submissions.index', ['status' => 'pending']) }}"
           class="group bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-amber-300 hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-slate-500">รออนุมัติ (Pending)</span>
                <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:bg-amber-100 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <div class="font-heading text-3xl font-bold text-slate-900">{{ number_format($stats['pending'] ?? 0) }}</div>
                <span class="text-xs font-medium text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full">รอตรวจสอบ</span>
            </div>
        </a>

        <a href="{{ route('it.submissions.index', ['status' => 'published']) }}"
           class="group bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-emerald-300 hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-slate-500">เผยแพร่แล้วทั้งหมด</span>
                <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-100 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <div class="font-heading text-3xl font-bold text-slate-900">{{ number_format($stats['published'] ?? 0) }}</div>
                <span class="text-xs font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Published</span>
            </div>
        </a>

        <a href="{{ route('it.submissions.index', ['status' => 'partial_failed']) }}"
           class="group bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-orange-300 hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-slate-500">เผยแพร่ล้มเหลวบางส่วน</span>
                <span class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center group-hover:bg-orange-100 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <div class="font-heading text-3xl font-bold text-slate-900">{{ number_format($stats['partial_failed'] ?? 0) }}</div>
                <span class="text-xs font-medium text-orange-700 bg-orange-50 px-2 py-0.5 rounded-full">ควรลองส่งซ้ำ</span>
            </div>
        </a>

        <a href="{{ route('it.submissions.index', ['status' => 'rejected']) }}"
           class="group bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-rose-300 hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-slate-500">ไม่อนุมัติ (Rejected)</span>
                <span class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center group-hover:bg-rose-100 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <div class="font-heading text-3xl font-bold text-slate-900">{{ number_format($stats['rejected'] ?? 0) }}</div>
                <span class="text-xs font-medium text-rose-700 bg-rose-50 px-2 py-0.5 rounded-full">ส่งกลับแก้ไข</span>
            </div>
        </a>
    </div>

    {{-- Connection Status Cards --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
        {{-- Facebook Page API Status --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex items-start justify-between gap-4">
            <div class="flex items-start gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="font-heading font-semibold text-slate-900 text-sm">Facebook Page API</h2>
                        @if($fbMode === 'live')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold {{ $fbConfigured ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $fbConfigured ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                                โหมดเชื่อมต่อจริง (Live)
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                โหมดทดสอบปลอดภัย (Sandbox)
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        @if($fbMode === 'live')
                            Page ID: <span class="font-mono text-slate-700">{{ $facebook['fb_page_id'] ?: 'ยังไม่ได้ระบุ' }}</span>
                            · Token: {{ !empty($facebook['fb_access_token']) ? 'ตั้งค่าแล้ว' : 'ยังไม่ได้ตั้งค่า' }}
                        @else
                            จำลองการโพสต์อย่างปลอดภัยโดยไม่โพสต์ไปยัง Facebook Page จริง
                        @endif
                    </p>
                </div>
            </div>
            <a href="{{ route('it.settings.index') }}#facebook-settings"
               class="text-xs font-medium text-teal-700 hover:text-teal-900 bg-teal-50 hover:bg-teal-100 px-3 py-1.5 rounded-lg shrink-0 transition">
                ตั้งค่า
            </a>
        </div>

        {{-- Hospital Website API Status --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex items-start justify-between gap-4">
            <div class="flex items-start gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="font-heading font-semibold text-slate-900 text-sm">เว็บไซต์โรงพยาบาล (Website API)</h2>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-teal-50 text-teal-700 border border-teal-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-teal-500"></span>
                            {{ $webModeLabels[$webMode] ?? $webMode }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1 truncate">
                        @if($webMode === 'builtin')
                            เผยแพร่อัตโนมัติขึ้นหน้า <span class="font-mono text-slate-700">/news</span> และ Public JSON API
                        @else
                            Endpoint: <span class="font-mono text-slate-700">{{ $webEndpoint ?: 'ยังไม่ได้ระบุ URL' }}</span>
                        @endif
                    </p>
                </div>
            </div>
            <a href="{{ route('it.settings.index') }}#website-settings"
               class="text-xs font-medium text-teal-700 hover:text-teal-900 bg-teal-50 hover:bg-teal-100 px-3 py-1.5 rounded-lg shrink-0 transition">
                ตั้งค่า
            </a>
        </div>
    </div>

    {{-- Recent Pending Submissions Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
            <div>
                <h2 class="font-heading font-semibold text-slate-900 text-base">คำขอประชาสัมพันธ์ที่รออนุมัติล่าสุด</h2>
                <p class="text-xs text-slate-500 mt-0.5">ตรวจสอบภาพ Onepage และกดอนุมัติเพื่อเผยแพร่ไปยังช่องทางที่ต้องการ</p>
            </div>
            <a href="{{ route('it.submissions.index') }}" class="text-sm font-medium text-teal-700 hover:text-teal-900 transition">
                ดูคำขอทั้งหมด &rarr;
            </a>
        </div>

        @if(($pendingSubmissions ?? collect())->isEmpty())
            <div class="p-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 mx-auto flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <p class="font-heading font-medium text-slate-800">ไม่มีคำขอค้างรออนุมัติในขณะนี้</p>
                <p class="text-sm text-slate-500 mt-1">คำขอทั้งหมดได้รับการตรวจสอบเรียบร้อยแล้ว (เทมเพลตที่เปิดใช้งาน: {{ $stats['templates_active'] ?? 0 }} แบบ)</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">รหัส / ผลงาน Onepage</th>
                            <th class="px-5 py-3 text-left font-semibold">ผู้ส่งคำขอ / หน่วยงาน</th>
                            <th class="px-5 py-3 text-left font-semibold">ช่องทางที่ขอ</th>
                            <th class="px-5 py-3 text-left font-semibold">ส่งเมื่อ</th>
                            <th class="px-5 py-3 text-right font-semibold">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($pendingSubmissions as $item)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @if($item->image_url)
                                            <img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="w-12 h-12 rounded-lg object-cover border border-slate-200 shrink-0 bg-slate-100">
                                        @else
                                            <div class="w-12 h-12 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 text-xs shrink-0">ไม่มีภาพ</div>
                                        @endif
                                        <div class="min-w-0">
                                            <span class="inline-block font-mono text-xs font-semibold text-teal-700 bg-teal-50 px-2 py-0.5 rounded">{{ $item->tracking_code }}</span>
                                            <div class="font-medium text-slate-900 mt-0.5 truncate max-w-xs">{{ $item->title }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-slate-800">{{ $item->requester_name }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->requester_department }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @if($item->publish_to_facebook)
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">Facebook</span>
                                        @endif
                                        @if($item->publish_to_website)
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-teal-50 text-teal-700 border border-teal-200">Website</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-500 whitespace-nowrap text-xs">
                                    <div>{{ $item->created_at?->format('d/m/Y H:i') }}</div>
                                    <div class="text-slate-400">{{ $item->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('it.submissions.show', $item) }}"
                                       class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-medium px-3.5 py-2 shadow-sm transition">
                                        <span>ตรวจสอบและอนุมัติ</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
