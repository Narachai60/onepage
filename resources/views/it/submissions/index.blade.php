@extends('layouts.it')

@section('title', 'คิวคำขอประชาสัมพันธ์')
@section('page_title', 'คิวคำขอประชาสัมพันธ์')
@section('page_subtitle', 'ตรวจสอบ อนุมัติ และติดตามสถานะการเผยแพร่สื่อ Onepage ทั้งหมด')

@section('content')
    @php
        $tabs = [
            '' => ['label' => 'ทั้งหมด', 'count' => $counts['all'] ?? 0],
            'pending' => ['label' => 'รออนุมัติ', 'count' => $counts['pending'] ?? 0],
            'published' => ['label' => 'เผยแพร่แล้ว', 'count' => $counts['published'] ?? 0],
            'partial_failed' => ['label' => 'ล้มเหลวบางส่วน', 'count' => $counts['partial_failed'] ?? 0],
            'rejected' => ['label' => 'ไม่อนุมัติ', 'count' => $counts['rejected'] ?? 0],
        ];

        $statusBadges = [
            'pending' => ['label' => 'รออนุมัติ', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
            'published' => ['label' => 'เผยแพร่แล้ว', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'partial_failed' => ['label' => 'ล้มเหลวบางส่วน', 'class' => 'bg-orange-50 text-orange-800 border-orange-200'],
            'rejected' => ['label' => 'ไม่อนุมัติ', 'class' => 'bg-rose-50 text-rose-800 border-rose-200'],
        ];
    @endphp

    {{-- Filter Tabs & Search --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm mb-6 space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            @foreach($tabs as $key => $tab)
                @php
                    $isActive = ($status ?? '') === $key;
                    $params = array_filter(['status' => $key ?: null, 'q' => $search ?: null]);
                @endphp
                <a href="{{ route('it.submissions.index', $params) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-sm font-medium transition {{ $isActive ? 'bg-teal-700 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-xs font-semibold {{ $isActive ? 'bg-white/20 text-white' : 'bg-white text-slate-600' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('it.submissions.index') }}" class="flex flex-col sm:flex-row gap-2.5">
            @if($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="ค้นหาด้วยรหัสติดตาม (OP-...), หัวข้อประกาศ, ชื่อผู้ขอ หรือหน่วยงาน..."
                    class="w-full rounded-xl border border-slate-300 pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none transition"
                >
            </div>
            <button type="submit" class="rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium px-5 py-2.5 transition">
                ค้นหา
            </button>
            @if($search || $status)
                <a href="{{ route('it.submissions.index') }}" class="rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-medium px-4 py-2.5 text-center transition">
                    ล้างตัวกรอง
                </a>
            @endif
        </form>
    </div>

    {{-- Submissions Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if($submissions->isEmpty())
            <div class="p-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <p class="font-heading font-medium text-slate-800">ไม่พบรายการคำขอประชาสัมพันธ์</p>
                <p class="text-sm text-slate-500 mt-1">ลองเปลี่ยนสถานะตัวกรองหรือคำค้นหา</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5 text-left font-semibold">ภาพ / รหัสติดตาม &amp; หัวข้อ</th>
                            <th class="px-5 py-3.5 text-left font-semibold">ผู้ส่งคำขอ / หน่วยงาน</th>
                            <th class="px-5 py-3.5 text-left font-semibold">ช่องทางเผยแพร่</th>
                            <th class="px-5 py-3.5 text-left font-semibold">สถานะ</th>
                            <th class="px-5 py-3.5 text-left font-semibold">ส่งเมื่อ</th>
                            <th class="px-5 py-3.5 text-right font-semibold">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($submissions as $item)
                            @php
                                $badge = $statusBadges[$item->status] ?? ['label' => $item->status, 'class' => 'bg-slate-100 text-slate-700 border-slate-200'];
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3.5">
                                        <a href="{{ route('it.submissions.show', $item) }}" class="shrink-0">
                                            @if($item->image_url)
                                                <img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="w-14 h-14 rounded-xl object-cover border border-slate-200 bg-slate-100 hover:opacity-90 transition">
                                            @else
                                                <div class="w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-[11px] text-slate-400">ไม่มีภาพ</div>
                                            @endif
                                        </a>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono text-xs font-semibold text-teal-700 bg-teal-50 px-2 py-0.5 rounded">{{ $item->tracking_code }}</span>
                                                @if($item->aspect_ratio)
                                                    <span class="text-[11px] text-slate-400">{{ $item->aspect_ratio }}</span>
                                                @endif
                                            </div>
                                            <a href="{{ route('it.submissions.show', $item) }}" class="block font-medium text-slate-900 hover:text-teal-700 mt-1 truncate max-w-xs">
                                                {{ $item->title }}
                                            </a>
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
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">FB</span>
                                        @endif
                                        @if($item->publish_to_website)
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-teal-50 text-teal-700 border border-teal-200">Web</span>
                                        @endif
                                        @if(!$item->publish_to_facebook && !$item->publish_to_website)
                                            <span class="text-xs text-slate-400">ไม่ระบุ</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                                    <div>{{ $item->created_at?->format('d/m/Y H:i') }}</div>
                                    <div class="text-slate-400">{{ $item->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('it.submissions.show', $item) }}"
                                       class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-medium transition {{ $item->status === 'pending' ? 'bg-teal-700 hover:bg-teal-800 text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                                        <span>{{ $item->status === 'pending' ? 'ตรวจสอบ / อนุมัติ' : 'ดูรายละเอียด' }}</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($submissions->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/50">
                    {{ $submissions->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
