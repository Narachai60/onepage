@extends('layouts.it')

@section('title', 'จัดการผู้ใช้งานหลังบ้าน')
@section('page_title', 'จัดการผู้ใช้งาน (IT Admin & Staff)')
@section('page_subtitle', 'เพิ่ม แก้ไข เปลี่ยนรหัสผ่าน และกำหนดสิทธิ์เจ้าหน้าที่ที่สามารถอนุมัติและจัดการระบบได้')

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-heading font-bold text-slate-900 text-base">รายชื่อผู้ใช้งานหลังบ้านทั้งหมด ({{ $users->count() }} คน)</h3>
                <p class="text-xs text-slate-500">ทุกบัญชีในรายการนี้สามารถล็อกอินเข้าสู่ระบบหลังบ้านได้ที่ <span class="font-mono">/it/login</span></p>
            </div>
            <a href="{{ route('it.users.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-heading font-semibold text-sm px-4 py-2.5 shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>เพิ่มผู้ใช้งานใหม่</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase font-heading">
                    <tr>
                        <th class="px-6 py-3 text-left font-semibold">ชื่อ-สกุล</th>
                        <th class="px-6 py-3 text-left font-semibold">Username</th>
                        <th class="px-6 py-3 text-left font-semibold">อีเมล</th>
                        <th class="px-6 py-3 text-left font-semibold">สิทธิ์</th>
                        <th class="px-6 py-3 text-center font-semibold">อนุมัติแล้ว</th>
                        <th class="px-6 py-3 text-right font-semibold">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-teal-100 text-teal-800 font-heading font-bold flex items-center justify-center shrink-0">
                                        {{ mb_substr($u->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="font-semibold text-slate-900 flex items-center gap-2">
                                            <span>{{ $u->name }}</span>
                                            @if(auth()->id() === $u->id)
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-100 text-sky-800">คุณ</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-400">สร้างเมื่อ {{ $u->created_at?->format('d/m/Y') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-mono text-slate-700">{{ $u->username }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $u->email }}</td>
                            <td class="px-6 py-4">
                                @if($u->role === 'admin')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        ผู้ดูแลระบบ (Admin)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        เจ้าหน้าที่ไอที (IT Staff)
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center font-semibold text-slate-700">
                                {{ $u->reviewed_submissions_count }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('it.users.edit', $u) }}"
                                       class="rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold px-3 py-1.5 transition">
                                        แก้ไข
                                    </a>
                                    @if(auth()->id() !== $u->id)
                                        <form method="POST" action="{{ route('it.users.destroy', $u) }}"
                                              onsubmit="return confirm('ยืนยันการลบผู้ใช้งาน {{ addslashes($u->name) }} ({{ $u->username }}) หรือไม่?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold px-3 py-1.5 transition">
                                                ลบ
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
