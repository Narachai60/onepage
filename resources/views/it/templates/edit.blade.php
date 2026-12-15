@extends('layouts.it')

@section('title', 'แก้ไขเทมเพลต: ' . $template->name)
@section('page_title', 'แก้ไขเทมเพลต Onepage')
@section('page_subtitle', $template->name)

@section('header_actions')
    <a href="{{ route('it.templates.index') }}"
       class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium px-3.5 py-2 transition">
        <span>&larr; กลับรายการเทมเพลต</span>
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('it.templates.update', $template) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('it.templates.form', ['template' => $template])
    </form>
@endsection
