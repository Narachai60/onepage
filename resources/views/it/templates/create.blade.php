@extends('layouts.it')

@section('title', 'สร้างเทมเพลตใหม่')
@section('page_title', 'สร้างเทมเพลต Onepage ใหม่')
@section('page_subtitle', 'กำหนดโครงสร้าง สีอัตลักษณ์ และขนาดเริ่มต้นสำหรับเทมเพลต')

@section('header_actions')
    <a href="{{ route('it.templates.index') }}"
       class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium px-3.5 py-2 transition">
        <span>&larr; กลับรายการเทมเพลต</span>
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('it.templates.store') }}" enctype="multipart/form-data">
        @csrf
        @include('it.templates.form')
    </form>
@endsection
