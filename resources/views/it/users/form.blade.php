@php
    $isEdit = $user->exists;
@endphp

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden max-w-2xl">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70">
        <h3 class="font-heading font-bold text-slate-900 text-base">
            {{ $isEdit ? "แก้ไขข้อมูลผู้ใช้งาน: {$user->name}" : 'สร้างบัญชีผู้ใช้งานหลังบ้านใหม่' }}
        </h3>
        <p class="text-xs text-slate-500">กรอกข้อมูลสำหรับเข้าสู่ระบบจัดการ Onepage โรงพยาบาล</p>
    </div>

    <form method="POST" action="{{ $isEdit ? route('it.users.update', $user) : route('it.users.store') }}" class="p-6 space-y-5">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">ชื่อ-สกุล <span class="text-rose-500">*</span></label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $user->name) }}"
                required
                placeholder="เช่น นายสมชาย ไอทีดี"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
            >
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="username" class="block text-sm font-medium text-slate-700 mb-1.5">Username (สำหรับล็อกอิน) <span class="text-rose-500">*</span></label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="{{ old('username', $user->username) }}"
                    required
                    placeholder="เช่น it_somchai"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                >
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">อีเมล <span class="text-rose-500">*</span></label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email', $user->email) }}"
                    required
                    placeholder="somchai@mwg.moph.go.th"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                >
            </div>
        </div>

        <div>
            <label for="role" class="block text-sm font-medium text-slate-700 mb-1.5">ระดับสิทธิ์การใช้งาน <span class="text-rose-500">*</span></label>
            <select
                id="role"
                name="role"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
            >
                <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>ผู้ดูแลระบบ (Admin) — จัดการได้ทุกเมนู</option>
                <option value="it_staff" {{ old('role', $user->role) === 'it_staff' ? 'selected' : '' }}>เจ้าหน้าที่ไอที (IT Staff) — ตรวจสอบและอนุมัติโพสต์</option>
            </select>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">
                    {{ $isEdit ? 'รหัสผ่านใหม่ (เว้นว่างถ้าไม่เปลี่ยน)' : 'รหัสผ่าน' }}
                    @if(!$isEdit)<span class="text-rose-500">*</span>@endif
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    {{ $isEdit ? '' : 'required' }}
                    autocomplete="new-password"
                    placeholder="อย่างน้อย 6 ตัวอักษร"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                >
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1.5">
                    ยืนยันรหัสผ่าน
                    @if(!$isEdit)<span class="text-rose-500">*</span>@endif
                </label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    {{ $isEdit ? '' : 'required' }}
                    autocomplete="new-password"
                    placeholder="กรอกรหัสผ่านอีกครั้ง"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                >
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
            <a href="{{ route('it.users.index') }}"
               class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold px-4 py-2.5 transition">
                ยกเลิก
            </a>
            <button type="submit"
                    class="rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-heading font-semibold text-sm px-6 py-2.5 shadow-sm transition">
                {{ $isEdit ? 'บันทึกการแก้ไข' : 'สร้างผู้ใช้งาน' }}
            </button>
        </div>
    </form>
</div>
