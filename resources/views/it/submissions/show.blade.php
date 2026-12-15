@extends('layouts.it')

@section('title', 'ตรวจสอบคำขอ ' . $submission->tracking_code)
@section('page_title', 'ตรวจสอบและอนุมัติคำขอ ' . $submission->tracking_code)
@section('page_subtitle', $submission->title)

@section('header_actions')
    <a href="{{ route('it.submissions.index') }}"
       class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium px-3.5 py-2 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        <span>กลับไปคิวคำขอ</span>
    </a>
@endsection

@section('content')
    @php
        $statusMap = [
            'pending' => ['label' => 'รออนุมัติ (Pending)', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
            'published' => ['label' => 'เผยแพร่แล้ว (Published)', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'partial_failed' => ['label' => 'เผยแพร่ล้มเหลวบางส่วน (Partial Failed)', 'class' => 'bg-orange-50 text-orange-800 border-orange-200'],
            'rejected' => ['label' => 'ไม่อนุมัติ (Rejected)', 'class' => 'bg-rose-50 text-rose-800 border-rose-200'],
        ];
        $badge = $statusMap[$submission->status] ?? ['label' => $submission->status, 'class' => 'bg-slate-100 text-slate-700 border-slate-200'];
        $hasFailedLog = $submission->publishLogs->contains(fn ($log) => $log->status === \App\Models\PublishLog::STATUS_FAILED);
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- LEFT COLUMN: Image Preview + Metadata --}}
        <div class="lg:col-span-6 space-y-6">
            {{-- Onepage Image Preview Card --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="font-heading font-semibold text-sm text-slate-900">ตัวอย่างสื่อ Onepage</span>
                        @if($submission->aspect_ratio)
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-xs font-mono">{{ $submission->aspect_ratio }}</span>
                        @endif
                    </div>
                    @if($submission->image_url)
                        <div class="flex items-center gap-2">
                            <a href="{{ $submission->image_url }}" target="_blank"
                               class="inline-flex items-center gap-1 text-xs font-medium text-slate-600 hover:text-teal-700 px-2.5 py-1.5 rounded-lg hover:bg-slate-100 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7" />
                                </svg>
                                <span>ดูขนาดเต็ม</span>
                            </a>
                            <a href="{{ $submission->image_url }}" download="{{ $submission->tracking_code }}.png"
                               class="inline-flex items-center gap-1 text-xs font-medium text-teal-700 bg-teal-50 hover:bg-teal-100 px-3 py-1.5 rounded-lg transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>ดาวน์โหลดต้นฉบับ</span>
                            </a>
                        </div>
                    @endif
                </div>

                <div class="p-4 bg-slate-100/80 flex items-center justify-center min-h-[320px]">
                    @if($submission->image_url)
                        <a href="{{ $submission->image_url }}" target="_blank" class="block group relative max-w-full">
                            <img src="{{ $submission->image_url }}"
                                 alt="{{ $submission->title }}"
                                 class="max-h-[600px] w-auto mx-auto rounded-xl shadow-md border border-slate-200 object-contain transition group-hover:opacity-95">
                            <span class="absolute bottom-3 right-3 bg-slate-900/75 text-white text-xs px-2.5 py-1 rounded-lg opacity-0 group-hover:opacity-100 transition">
                                คลิกเพื่อเปิดภาพขนาดเต็ม
                            </span>
                        </a>
                    @else
                        <div class="text-center text-slate-400 py-12">
                            <svg class="w-12 h-12 mx-auto mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <p class="text-sm">ไม่มีไฟล์ภาพที่แนบมากับคำขอนี้</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Requester & Submission Metadata --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                    <h2 class="font-heading font-semibold text-sm text-slate-900">ข้อมูลคำขอและผู้จัดทำ</h2>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badge['class'] }}">
                        {{ $badge['label'] }}
                    </span>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-400">รหัสติดตาม (Tracking Code)</dt>
                        <dd class="font-mono font-semibold text-teal-700 mt-0.5">{{ $submission->tracking_code }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">วันที่ส่งคำขอ</dt>
                        <dd class="text-slate-800 mt-0.5">{{ $submission->created_at?->format('d/m/Y H:i น.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">ผู้ส่งคำขอ</dt>
                        <dd class="font-medium text-slate-900 mt-0.5">{{ $submission->requester_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">กลุ่มงาน / หน่วยงาน</dt>
                        <dd class="text-slate-800 mt-0.5">{{ $submission->requester_department }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">ช่องทางติดต่อกลับ</dt>
                        <dd class="text-slate-800 mt-0.5">{{ $submission->requester_contact ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">เทมเพลต / สัดส่วนภาพ</dt>
                        <dd class="text-slate-800 mt-0.5">
                            {{ $submission->template->name ?? 'กำหนดเอง' }}
                            @if($submission->aspect_ratio)
                                <span class="text-slate-500">({{ $submission->aspect_ratio }})</span>
                            @endif
                        </dd>
                    </div>
                    @if($submission->reviewer)
                        <div class="sm:col-span-2 pt-2 border-t border-slate-100">
                            <dt class="text-xs text-slate-400">ตรวจสอบโดย</dt>
                            <dd class="text-slate-800 mt-0.5">
                                {{ $submission->reviewer->name }}
                                @if($submission->reviewed_at)
                                    <span class="text-xs text-slate-500">เมื่อ {{ $submission->reviewed_at->format('d/m/Y H:i น.') }}</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>

                @if($submission->subtitle || $submission->body_text)
                    <div class="mt-4 pt-4 border-t border-slate-100 space-y-2">
                        @if($submission->subtitle)
                            <div>
                                <div class="text-xs text-slate-400">หัวข้อรอง</div>
                                <div class="text-sm font-medium text-slate-800 mt-0.5">{{ $submission->subtitle }}</div>
                            </div>
                        @endif
                        @if($submission->body_text)
                            <div>
                                <div class="text-xs text-slate-400">เนื้อหาใน Onepage</div>
                                <div class="text-sm text-slate-700 whitespace-pre-line bg-slate-50 rounded-xl p-3 mt-1 border border-slate-100">{{ $submission->body_text }}</div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- RIGHT COLUMN: Approve & Publish, Reject, Publish Logs --}}
        <div class="lg:col-span-6 space-y-6">
            {{-- Approve & Publish Card --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="bg-gradient-to-r from-teal-700 to-teal-600 px-5 py-4 text-white">
                    <h2 class="font-heading font-semibold text-base">อนุมัติและเผยแพร่ประชาสัมพันธ์</h2>
                    <p class="text-xs text-teal-100 mt-0.5">ปรับแก้ไขแคปชันและเลือกช่องทางก่อนกดเผยแพร่ทันที</p>
                </div>

                <form method="POST" action="{{ route('it.submissions.approve', $submission) }}" id="approve-publish-form" class="p-5 space-y-4">
                    @csrf

                    <div>
                        <label for="caption" class="block text-sm font-medium text-slate-700 mb-1.5">
                            ข้อความแคปชันประกอบการโพสต์ (Caption)
                        </label>
                        <textarea
                            id="caption"
                            name="caption"
                            rows="5"
                            placeholder="ระบุข้อความแคปชันสำหรับโพสต์ลง Facebook Page และเว็บไซต์โรงพยาบาล..."
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none transition"
                        >{{ old('caption', $submission->caption) }}</textarea>
                    </div>

                    <div>
                        <div class="text-sm font-medium text-slate-700 mb-2">ช่องทางเผยแพร่ปลายทาง</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-blue-300 bg-slate-50/50 cursor-pointer transition">
                                <input type="hidden" name="publish_to_facebook" value="0">
                                <input
                                    type="checkbox"
                                    name="publish_to_facebook"
                                    value="1"
                                    {{ old('publish_to_facebook', $submission->publish_to_facebook) ? 'checked' : '' }}
                                    class="mt-0.5 w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                >
                                <div>
                                    <div class="text-sm font-semibold text-slate-800">เผยแพร่ไป Facebook Page</div>
                                    <div class="text-xs text-slate-500">โพสต์ภาพพร้อมแคปชันผ่าน Graph API</div>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-teal-300 bg-slate-50/50 cursor-pointer transition">
                                <input type="hidden" name="publish_to_website" value="0">
                                <input
                                    type="checkbox"
                                    name="publish_to_website"
                                    value="1"
                                    {{ old('publish_to_website', $submission->publish_to_website) ? 'checked' : '' }}
                                    class="mt-0.5 w-4 h-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                >
                                <div>
                                    <div class="text-sm font-semibold text-slate-800">เผยแพร่ไปเว็บไซต์โรงพยาบาล</div>
                                    <div class="text-xs text-slate-500">ขึ้นบอร์ดข่าว / WordPress / Webhook</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <button
                        type="submit"
                        id="btn-approve-submit"
                        class="w-full rounded-xl bg-teal-700 hover:bg-teal-800 active:bg-teal-900 disabled:opacity-60 text-white font-heading font-semibold text-sm py-3.5 px-5 shadow-md shadow-teal-900/15 transition flex items-center justify-center gap-2"
                    >
                        <svg id="approve-icon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <svg id="approve-spinner" class="w-5 h-5 animate-spin hidden" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span id="approve-btn-text">อนุมัติและเผยแพร่ทันที (Approve &amp; Publish)</span>
                    </button>
                </form>
            </div>

            {{-- Publish Logs Card --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3 flex-wrap">
                    <div>
                        <h2 class="font-heading font-semibold text-sm text-slate-900">ประวัติการเผยแพร่ (Publish Logs)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">บันทึกผลลัพธ์การส่งข้อมูลไปยังแต่ละช่องทาง</p>
                    </div>
                    @if($submission->status === \App\Models\Submission::STATUS_PARTIAL_FAILED || $hasFailedLog)
                        <form method="POST" action="{{ route('it.submissions.retry', $submission) }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-medium px-3.5 py-2 shadow-sm transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>ลองเผยแพร่อีกครั้ง (Retry)</span>
                            </button>
                        </form>
                    @endif
                </div>

                @if($submission->publishLogs->isEmpty())
                    <div class="p-6 text-center text-sm text-slate-500">
                        ยังไม่มีประวัติการเผยแพร่สำหรับคำขอนี้
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-slate-600 uppercase">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-semibold">ช่องทาง / โหมด</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">สถานะ</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">ลิงก์ / ข้อผิดพลาด</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">เวลา</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($submission->publishLogs as $log)
                                    <tr>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="font-semibold text-slate-800 uppercase">{{ $log->channel }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $log->mode }}</div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            @if($log->status === \App\Models\PublishLog::STATUS_SUCCESS)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">สำเร็จ</span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">ล้มเหลว</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            @if($log->external_url)
                                                <a href="{{ $log->external_url }}" target="_blank" class="text-teal-700 hover:underline break-all font-medium">
                                                    เปิดดูโพสต์ปลายทาง &nearr;
                                                </a>
                                            @endif
                                            @if($log->error_message)
                                                <div class="text-rose-600 mt-0.5 break-words">{{ $log->error_message }}</div>
                                            @endif
                                            @if(!$log->external_url && !$log->error_message)
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-500 whitespace-nowrap">
                                            {{ $log->attempted_at?->format('d/m/Y H:i:s') ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Reject Card --}}
            <div class="bg-white rounded-2xl border border-rose-200/80 shadow-sm overflow-hidden">
                <details {{ $submission->status === \App\Models\Submission::STATUS_REJECTED || $errors->has('reject_reason') ? 'open' : '' }}>
                    <summary class="px-5 py-4 cursor-pointer select-none flex items-center justify-between bg-rose-50/60 hover:bg-rose-50 transition">
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="font-heading font-semibold text-sm text-rose-900">ไม่อนุมัติ / ส่งกลับแก้ไข (Reject)</span>
                        </div>
                        <span class="text-xs text-rose-600 font-medium">คลิกเพื่อเปิด/ซ่อน</span>
                    </summary>

                    <div class="p-5 border-t border-rose-100">
                        @if($submission->reject_reason)
                            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-sm text-rose-800">
                                <div class="text-xs font-semibold text-rose-600 mb-1">เหตุผลที่ไม่อนุมัติล่าสุด:</div>
                                <div>{{ $submission->reject_reason }}</div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('it.submissions.reject', $submission) }}" class="space-y-3.5">
                            @csrf
                            <div>
                                <label for="reject_reason" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    เหตุผลที่ไม่อนุมัติ / สิ่งที่ต้องการให้แก้ไข <span class="text-rose-600">*</span>
                                </label>
                                <textarea
                                    id="reject_reason"
                                    name="reject_reason"
                                    rows="3"
                                    required
                                    placeholder="เช่น ตัวอักษรหัวข้อเล็กเกินไป, ข้อมูลวันที่ไม่ถูกต้อง, ขอให้เพิ่มเบอร์โทรติดต่อหน่วยงาน..."
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 outline-none transition"
                                >{{ old('reject_reason', $submission->reject_reason) }}</textarea>
                            </div>
                            <button type="submit"
                                    class="w-full rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-heading font-medium text-sm py-2.5 px-4 shadow-sm transition">
                                ไม่อนุมัติ (Reject)
                            </button>
                        </form>
                    </div>
                </details>
            </div>

            {{-- Danger Zone: Delete --}}
            <div class="flex justify-end">
                <form method="POST" action="{{ route('it.submissions.destroy', $submission) }}"
                      onsubmit="return confirm('ยืนยันการลบคำขอ {{ $submission->tracking_code }} ออกจากระบบอย่างถาวร?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-rose-600 px-3 py-1.5 rounded-lg hover:bg-rose-50 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>ลบคำขอนี้ออกจากระบบ</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const approveForm = document.getElementById('approve-publish-form');
    if (approveForm) {
        approveForm.addEventListener('submit', function () {
            const btn = document.getElementById('btn-approve-submit');
            const icon = document.getElementById('approve-icon');
            const spinner = document.getElementById('approve-spinner');
            const text = document.getElementById('approve-btn-text');
            if (btn) btn.disabled = true;
            if (icon) icon.classList.add('hidden');
            if (spinner) spinner.classList.remove('hidden');
            if (text) text.textContent = 'กำลังอนุมัติและเผยแพร่...';
        });
    }
</script>
@endpush
