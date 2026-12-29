@extends('layouts.it')

@section('title', 'ตั้งค่าระบบและเชื่อมต่อ API')
@section('page_title', 'ตั้งค่าระบบ & การเชื่อมต่อ API')
@section('page_subtitle', 'กำหนดอัตลักษณ์โรงพยาบาล (CI), Facebook Page, เว็บไซต์โรงพยาบาล และ MOPH Notify')

@section('content')
    @php
        $hospitalName = old('hospital_name', $branding['hospital_name'] ?? 'โรงพยาบาลแม่วงก์');
        $hospitalSubtitle = old('hospital_subtitle', $branding['hospital_subtitle'] ?? '');
        $hospitalMinistry = old('hospital_ministry', $branding['hospital_ministry'] ?? 'สำนักงานสาธารณสุขจังหวัดนครสวรรค์');
        $hospitalAddress = old('hospital_address', $branding['hospital_address'] ?? '');
        $hospitalPhone = old('hospital_phone', $branding['hospital_phone'] ?? '');
        $hospitalFacebook = old('hospital_facebook', $branding['hospital_facebook'] ?? '');
        $hospitalWebsite = old('hospital_website', $branding['hospital_website'] ?? '');
        $primaryColor = old('primary_color', $branding['primary_color'] ?? '#166534');
        $secondaryColor = old('secondary_color', $branding['secondary_color'] ?? '#65A30D');
        $directorName = old('director_name', $branding['director_name'] ?? '');
        $directorTitle = old('director_title', $branding['director_title'] ?? '');

        $fbMode = old('fb_mode', $facebook['fb_mode'] ?? 'sandbox');
        $fbPageId = old('fb_page_id', $facebook['fb_page_id'] ?? '');
        $hasFbToken = !empty($facebook['fb_access_token']);

        $webMode = old('web_mode', $website['web_mode'] ?? 'builtin');
        $webEndpointUrl = old('web_endpoint_url', $website['web_endpoint_url'] ?? '');
        $hasWebToken = !empty($website['web_auth_token']);

        $mophEnabled = (bool) old('moph_notify_enabled', ($mophNotify['moph_notify_enabled'] ?? '0') === '1');
        $mophUrl = old('moph_notify_url', $mophNotify['moph_notify_url'] ?? 'https://morpromt2f.moph.go.th');
        $hasMophClientKey = !empty($mophNotify['moph_notify_client_key']);
        $hasMophSecretKey = !empty($mophNotify['moph_notify_secret_key']);
        $mophOnSubmit = (bool) old('moph_notify_on_submit', ($mophNotify['moph_notify_on_submit'] ?? '1') === '1');
        $mophOnPublish = (bool) old('moph_notify_on_publish', ($mophNotify['moph_notify_on_publish'] ?? '0') === '1');
    @endphp

    <form method="POST" action="{{ route('it.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        {{-- Section 1: Hospital Branding --}}
        <section id="branding-settings" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <div>
                    <h2 class="font-heading font-semibold text-base text-slate-900">1. อัตลักษณ์โรงพยาบาล (Hospital Branding)</h2>
                    <p class="text-xs text-slate-500">แสดงบนแถบหัว Onepage, หน้าสร้างสื่อ และบอร์ดข่าวประชาสัมพันธ์</p>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="hospital_name" class="block text-sm font-medium text-slate-700 mb-1.5">
                        ชื่อโรงพยาบาล <span class="text-rose-600">*</span>
                    </label>
                    <input
                        type="text"
                        id="hospital_name"
                        name="hospital_name"
                        value="{{ $hospitalName }}"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                </div>

                <div>
                    <label for="hospital_subtitle" class="block text-sm font-medium text-slate-700 mb-1.5">
                        ชื่อหน่วยงานรอง / คำขวัญ
                    </label>
                    <input
                        type="text"
                        id="hospital_subtitle"
                        name="hospital_subtitle"
                        value="{{ $hospitalSubtitle }}"
                        placeholder="เช่น กลุ่มงานประชาสัมพันธ์ โรงพยาบาลแม่วงก์"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                </div>

                <div>
                    <label for="hospital_ministry" class="block text-sm font-medium text-slate-700 mb-1.5">
                        สังกัด / กระทรวง
                    </label>
                    <input
                        type="text"
                        id="hospital_ministry"
                        name="hospital_ministry"
                        value="{{ $hospitalMinistry }}"
                        placeholder="เช่น สำนักงานสาธารณสุขจังหวัดนครสวรรค์"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                </div>

                <div>
                    <label for="hospital_phone" class="block text-sm font-medium text-slate-700 mb-1.5">
                        เบอร์โทรศัพท์ติดต่อ
                    </label>
                    <input
                        type="text"
                        id="hospital_phone"
                        name="hospital_phone"
                        value="{{ $hospitalPhone }}"
                        placeholder="เช่น 056-238-000"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                </div>

                <div class="md:col-span-2">
                    <label for="hospital_address" class="block text-sm font-medium text-slate-700 mb-1.5">
                        ที่อยู่โรงพยาบาล
                    </label>
                    <input
                        type="text"
                        id="hospital_address"
                        name="hospital_address"
                        value="{{ $hospitalAddress }}"
                        placeholder="เช่น อำเภอแม่วงก์ จังหวัดนครสวรรค์"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                </div>

                <div>
                    <label for="hospital_facebook" class="block text-sm font-medium text-slate-700 mb-1.5">
                        ชื่อเพจ Facebook โรงพยาบาล
                    </label>
                    <input
                        type="text"
                        id="hospital_facebook"
                        name="hospital_facebook"
                        value="{{ $hospitalFacebook }}"
                        placeholder="เช่น โรงพยาบาลแม่วงก์"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                </div>

                <div>
                    <label for="hospital_website" class="block text-sm font-medium text-slate-700 mb-1.5">
                        เว็บไซต์โรงพยาบาล
                    </label>
                    <input
                        type="text"
                        id="hospital_website"
                        name="hospital_website"
                        value="{{ $hospitalWebsite }}"
                        placeholder="เช่น www.maewonghospital.go.th"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                </div>

                <div>
                    <label for="primary_color" class="block text-sm font-medium text-slate-700 mb-1.5">สีหลักองค์กร (Primary Color)</label>
                    <div class="flex items-center gap-2.5">
                        <input type="color" id="primary_color_picker" value="{{ $primaryColor }}" class="w-11 h-11 rounded-xl border border-slate-300 cursor-pointer p-0.5">
                        <input type="text" id="primary_color" name="primary_color" value="{{ $primaryColor }}" required class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono uppercase">
                    </div>
                </div>

                <div>
                    <label for="secondary_color" class="block text-sm font-medium text-slate-700 mb-1.5">สีรององค์กร (Secondary Color)</label>
                    <div class="flex items-center gap-2.5">
                        <input type="color" id="secondary_color_picker" value="{{ $secondaryColor }}" class="w-11 h-11 rounded-xl border border-slate-300 cursor-pointer p-0.5">
                        <input type="text" id="secondary_color" name="secondary_color" value="{{ $secondaryColor }}" required class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono uppercase">
                    </div>
                </div>

                <div class="md:col-span-2 pt-2 border-t border-slate-100">
                    <label for="hospital_logo" class="block text-sm font-medium text-slate-700 mb-2">โลโก้โรงพยาบาล (PNG / JPG / WebP / SVG)</label>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        @if($logoUrl)
                            <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                                <img src="{{ $logoUrl }}" alt="Hospital Logo" class="w-14 h-14 object-contain rounded-lg bg-white p-1 border border-slate-200">
                                <div>
                                    <div class="text-xs font-medium text-slate-700">โลโก้ปัจจุบัน</div>
                                    <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 mt-1 cursor-pointer">
                                        <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                        <span>ลบโลโก้ปัจจุบัน</span>
                                    </label>
                                </div>
                            </div>
                        @endif
                        <div class="flex-1">
                            <input type="file" id="hospital_logo" name="hospital_logo" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                   class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100">
                            <p class="text-xs text-slate-400 mt-1">แนะนำไฟล์ PNG พื้นหลังโปร่งใส ขนาดไม่เกิน 4MB</p>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2 pt-4 border-t border-slate-200">
                    <h3 class="font-heading font-semibold text-sm text-slate-800 mb-1">ข้อมูลผู้อำนวยการโรงพยาบาล (สำหรับบล็อกผู้บริหารบน Onepage)</h3>
                    <p class="text-xs text-slate-500 mb-4">ค่าเริ่มต้นจะถูกดึงไปแสดงอัตโนมัติในหน้า Onepage Studio และสามารถปรับเปลี่ยนได้ตามต้องการ</p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="director_name" class="block text-sm font-medium text-slate-700 mb-1.5">
                                ชื่อ-สกุล ผู้อำนวยการ
                            </label>
                            <input
                                type="text"
                                id="director_name"
                                name="director_name"
                                value="{{ $directorName }}"
                                placeholder="เช่น นพ.สมชาย ใจดี"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                            >
                        </div>

                        <div>
                            <label for="director_title" class="block text-sm font-medium text-slate-700 mb-1.5">
                                ตำแหน่งผู้อำนวยการ
                            </label>
                            <input
                                type="text"
                                id="director_title"
                                name="director_title"
                                value="{{ $directorTitle }}"
                                placeholder="เช่น ผู้อำนวยการโรงพยาบาลแม่วงก์"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="director_photo" class="block text-sm font-medium text-slate-700 mb-2">รูปภาพผู้อำนวยการ (PNG / JPG / WebP)</label>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                            @if(!empty($directorPhotoUrl))
                                <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                                    <img src="{{ $directorPhotoUrl }}" alt="Director Photo" class="w-16 h-16 object-cover rounded-xl bg-white border border-slate-200">
                                    <div>
                                        <div class="text-xs font-medium text-slate-700">รูป ผอ. ปัจจุบัน</div>
                                        <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 mt-1 cursor-pointer">
                                            <input type="checkbox" name="remove_director_photo" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                            <span>ลบรูป ผอ. ปัจจุบัน</span>
                                        </label>
                                    </div>
                                </div>
                            @endif
                            <div class="flex-1">
                                <input type="file" id="director_photo" name="director_photo" accept="image/png,image/jpeg,image/webp"
                                       class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100">
                                <p class="text-xs text-slate-400 mt-1">แนะนำรูปภาพหน้าตรงสุภาพ (สัดส่วน 1:1 หรือ 3:4) ขนาดไม่เกิน 4MB</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 2: Facebook Graph API --}}
        <section id="facebook-settings" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="font-heading font-semibold text-base text-slate-900">2. การเชื่อมต่อ Facebook Page (Graph API)</h2>
                        <p class="text-xs text-slate-500">โพสต์ภาพ Onepage พร้อมแคปชันขึ้น Facebook Page ของโรงพยาบาลโดยอัตโนมัติ</p>
                    </div>
                </div>
                <button type="button"
                        id="btn-test-facebook"
                        onclick="runConnectionTest('facebook')"
                        class="inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold px-3.5 py-2 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>ทดสอบการเชื่อมต่อ Facebook</span>
                </button>
            </div>

            <div class="p-6 space-y-5">
                <div id="test-result-facebook" class="hidden rounded-xl px-4 py-3 text-sm border"></div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">โหมดการทำงาน Facebook API</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition {{ $fbMode === 'sandbox' ? 'border-teal-500 bg-teal-50/40' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="fb_mode" value="sandbox" {{ $fbMode === 'sandbox' ? 'checked' : '' }} class="mt-0.5 text-teal-600 focus:ring-teal-500">
                            <div>
                                <div class="text-sm font-semibold text-slate-900">Sandbox (โหมดทดสอบปลอดภัย)</div>
                                <div class="text-xs text-slate-500">จำลองการโพสต์และบันทึกลง Log โดยไม่โพสต์จริง</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition {{ $fbMode === 'live' ? 'border-blue-500 bg-blue-50/40' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="fb_mode" value="live" {{ $fbMode === 'live' ? 'checked' : '' }} class="mt-0.5 text-blue-600 focus:ring-blue-500">
                            <div>
                                <div class="text-sm font-semibold text-slate-900">Live (เชื่อมต่อ Facebook จริง)</div>
                                <div class="text-xs text-slate-500">ส่งคำขอไปยัง Facebook Graph API v21.0 จริง</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="fb_page_id" class="block text-sm font-medium text-slate-700 mb-1.5">Facebook Page ID</label>
                        <input
                            type="text"
                            id="fb_page_id"
                            name="fb_page_id"
                            value="{{ $fbPageId }}"
                            placeholder="เช่น 102938475610293"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                        >
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="fb_access_token" class="block text-sm font-medium text-slate-700">Page Access Token</label>
                            @if($hasFbToken)
                                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">บันทึก Token แล้ว</span>
                            @endif
                        </div>
                        <input
                            type="password"
                            id="fb_access_token"
                            name="fb_access_token"
                            value=""
                            autocomplete="new-password"
                            placeholder="{{ $hasFbToken ? '•••••••• (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)' : 'วาง Long-lived Page Access Token' }}"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                        >
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 3: Hospital Website API --}}
        <section id="website-settings" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="font-heading font-semibold text-base text-slate-900">3. การเชื่อมต่อเว็บไซต์โรงพยาบาล (Hospital Website API)</h2>
                        <p class="text-xs text-slate-500">เลือกใช้บอร์ดข่าวในตัว หรือเชื่อมต่อ WordPress / Custom REST Webhook</p>
                    </div>
                </div>
                <button type="button"
                        id="btn-test-website"
                        onclick="runConnectionTest('website')"
                        class="inline-flex items-center gap-2 rounded-xl border border-teal-200 bg-teal-50 hover:bg-teal-100 text-teal-800 text-xs font-semibold px-3.5 py-2 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>ทดสอบการเชื่อมต่อเว็บไซต์</span>
                </button>
            </div>

            <div class="p-6 space-y-5">
                <div id="test-result-website" class="hidden rounded-xl px-4 py-3 text-sm border"></div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">รูปแบบการเผยแพร่บนเว็บไซต์</label>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition {{ $webMode === 'builtin' ? 'border-teal-500 bg-teal-50/40' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="web_mode" value="builtin" {{ $webMode === 'builtin' ? 'checked' : '' }} class="mt-0.5 text-teal-600 focus:ring-teal-500">
                            <div>
                                <div class="text-sm font-semibold text-slate-900">บอร์ดข่าวในตัว (/news)</div>
                                <div class="text-xs text-slate-500">แสดงผลทันทีที่หน้า /news และ /api/v1/announcements</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition {{ $webMode === 'wordpress' ? 'border-teal-500 bg-teal-50/40' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="web_mode" value="wordpress" {{ $webMode === 'wordpress' ? 'checked' : '' }} class="mt-0.5 text-teal-600 focus:ring-teal-500">
                            <div>
                                <div class="text-sm font-semibold text-slate-900">WordPress REST API</div>
                                <div class="text-xs text-slate-500">อัปโหลดสื่อและสร้างโพสต์ผ่าน /wp-json/wp/v2</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition {{ $webMode === 'webhook' ? 'border-teal-500 bg-teal-50/40' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="web_mode" value="webhook" {{ $webMode === 'webhook' ? 'checked' : '' }} class="mt-0.5 text-teal-600 focus:ring-teal-500">
                            <div>
                                <div class="text-sm font-semibold text-slate-900">Custom REST API / Webhook</div>
                                <div class="text-xs text-slate-500">ส่ง JSON payload ไปยัง URL ปลายทางของโรงพยาบาล</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="web_endpoint_url" class="block text-sm font-medium text-slate-700 mb-1.5">Endpoint URL (สำหรับ WordPress / Webhook)</label>
                        <input
                            type="url"
                            id="web_endpoint_url"
                            name="web_endpoint_url"
                            value="{{ $webEndpointUrl }}"
                            placeholder="https://hospital.go.th/wp-json/wp/v2 หรือ Webhook URL"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                        >
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="web_auth_token" class="block text-sm font-medium text-slate-700">Auth Token / Application Password</label>
                            @if($hasWebToken)
                                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">บันทึก Token แล้ว</span>
                            @endif
                        </div>
                        <input
                            type="password"
                            id="web_auth_token"
                            name="web_auth_token"
                            value=""
                            autocomplete="new-password"
                            placeholder="{{ $hasWebToken ? '•••••••• (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)' : 'Bearer Token หรือ username:app_password' }}"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                        >
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 4: MOPH Notify (LINE OA หมอพร้อม) --}}
        <section id="moph-notify-settings" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="font-heading font-bold text-slate-900 text-base">4. การแจ้งเตือน MOPH Notify (LINE OA หมอพร้อม)</h3>
                        <p class="text-xs text-slate-500">ส่งแจ้งเตือนแบบ Flex Message เข้ากลุ่ม LINE เจ้าหน้าที่ไอทีผ่าน API หมอพร้อม (POST /api/notify/send)</p>
                    </div>
                </div>
                <button
                    type="button"
                    id="btn-test-moph-notify"
                    onclick="runConnectionTest('moph-notify')"
                    class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold px-3.5 py-2 transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                    </svg>
                    <span>ทดสอบส่ง MOPH Notify</span>
                </button>
            </div>

            <div class="p-6 space-y-5">
                <div id="test-result-moph-notify" class="hidden rounded-xl px-4 py-3 text-sm border"></div>

                <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition {{ $mophEnabled ? 'border-emerald-500 bg-emerald-50/40' : 'border-slate-200 hover:bg-slate-50' }}">
                    <input type="hidden" name="moph_notify_enabled" value="0">
                    <input type="checkbox" name="moph_notify_enabled" value="1" {{ $mophEnabled ? 'checked' : '' }} class="rounded text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <div class="text-sm font-semibold text-slate-900">เปิดใช้งานการแจ้งเตือนผ่าน MOPH Notify</div>
                        <div class="text-xs text-slate-500">เมื่อเปิดใช้งาน ระบบจะส่งข้อความแจ้งเตือนเข้ากลุ่ม LINE ตามเงื่อนไขที่เลือกด้านล่าง</div>
                    </div>
                </label>

                <div>
                    <label for="moph_notify_url" class="block text-sm font-medium text-slate-700 mb-1.5">Base URL Endpoint (PROD)</label>
                    <input
                        type="url"
                        id="moph_notify_url"
                        name="moph_notify_url"
                        value="{{ $mophUrl }}"
                        placeholder="https://morpromt2f.moph.go.th"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 outline-none"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">ระบบจะเติม <span class="font-mono">/api/notify/send</span> ต่อท้ายให้อัตโนมัติ</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="moph_notify_client_key" class="block text-sm font-medium text-slate-700">client-key</label>
                            @if($hasMophClientKey)
                                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">บันทึกแล้ว</span>
                            @endif
                        </div>
                        <input
                            type="password"
                            id="moph_notify_client_key"
                            name="moph_notify_client_key"
                            value=""
                            autocomplete="new-password"
                            placeholder="{{ $hasMophClientKey ? '•••••••• (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)' : 'client-key จากเมนูหน่วยบริการ ใน CMS MOPH Notify' }}"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 outline-none"
                        >
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="moph_notify_secret_key" class="block text-sm font-medium text-slate-700">secret-key</label>
                            @if($hasMophSecretKey)
                                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">บันทึกแล้ว</span>
                            @endif
                        </div>
                        <input
                            type="password"
                            id="moph_notify_secret_key"
                            name="moph_notify_secret_key"
                            value=""
                            autocomplete="new-password"
                            placeholder="{{ $hasMophSecretKey ? '•••••••• (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)' : 'secret-key จากเมนูหน่วยบริการ ใน CMS MOPH Notify' }}"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 outline-none"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">เงื่อนไขการแจ้งเตือน</label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="hidden" name="moph_notify_on_submit" value="0">
                            <input type="checkbox" name="moph_notify_on_submit" value="1" {{ $mophOnSubmit ? 'checked' : '' }} class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <div class="text-sm font-semibold text-slate-800">แจ้งเตือนเมื่อมีคำขอใหม่ส่งเข้ามา</div>
                                <div class="text-xs text-slate-500">ส่งภาพพรีวิว + ข้อมูลผู้ส่ง + ปุ่มกดเข้าหน้าอนุมัติทันที</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="hidden" name="moph_notify_on_publish" value="0">
                            <input type="checkbox" name="moph_notify_on_publish" value="1" {{ $mophOnPublish ? 'checked' : '' }} class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <div class="text-sm font-semibold text-slate-800">แจ้งเตือนเมื่ออนุมัติและเผยแพร่สำเร็จ</div>
                                <div class="text-xs text-slate-500">ส่งสรุปยืนยันการโพสต์ขึ้น Facebook / เว็บไซต์แล้ว</div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
        </section>

        {{-- Save Bar --}}
        <div class="flex items-center justify-between gap-4 bg-white rounded-2xl border border-slate-200 px-6 py-4 shadow-sm">
            <p class="text-xs text-slate-500">หมายเหตุ: กรุณากดบันทึกการตั้งค่าก่อนกดปุ่มทดสอบการเชื่อมต่อหากมีการเปลี่ยนแปลงค่า</p>
            <button type="submit"
                    class="rounded-xl bg-teal-700 hover:bg-teal-800 active:bg-teal-900 text-white font-heading font-semibold text-sm px-6 py-2.5 shadow-sm transition shrink-0">
                บันทึกการตั้งค่าทั้งหมด
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    // Sync color pickers with hex inputs
    [
        ['primary_color_picker', 'primary_color'],
        ['secondary_color_picker', 'secondary_color'],
    ].forEach(([pickerId, inputId]) => {
        const picker = document.getElementById(pickerId);
        const input = document.getElementById(inputId);
        if (!picker || !input) return;
        picker.addEventListener('input', () => {
            input.value = picker.value.toUpperCase();
        });
        input.addEventListener('input', () => {
            if (/^#[0-9A-Fa-f]{6}$/.test(input.value.trim())) {
                picker.value = input.value.trim();
            }
        });
    });

    async function runConnectionTest(channel) {
        const urls = {
            facebook: @json(route('it.settings.test-facebook')),
            website: @json(route('it.settings.test-website')),
            'moph-notify': @json(route('it.settings.test-moph-notify')),
        };
        const url = urls[channel];
        const btn = document.getElementById('btn-test-' + channel);
        const box = document.getElementById('test-result-' + channel);
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (!btn || !box) return;

        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span>กำลังทดสอบการเชื่อมต่อ...</span>';
        box.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'bg-rose-50', 'border-rose-200', 'text-rose-800');
        box.classList.add('bg-slate-50', 'border-slate-200', 'text-slate-600');
        box.textContent = 'กำลังเชื่อมต่อกับปลายทาง...';

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({}),
            });

            const data = await response.json();
            box.classList.remove('bg-slate-50', 'border-slate-200', 'text-slate-600');

            if (data.ok) {
                box.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
                box.textContent = '✓ เชื่อมต่อสำเร็จ: ' + (data.message || 'พร้อมใช้งาน');
            } else {
                box.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-800');
                box.textContent = '✕ เชื่อมต่อไม่สำเร็จ: ' + (data.message || 'กรุณาตรวจสอบการตั้งค่า');
            }
        } catch (err) {
            box.classList.remove('bg-slate-50', 'border-slate-200', 'text-slate-600');
            box.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-800');
            box.textContent = '✕ เกิดข้อผิดพลาดในการเรียกทดสอบการเชื่อมต่อ';
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    }
</script>
@endpush
