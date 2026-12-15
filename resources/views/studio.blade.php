@extends('layouts.public')

@section('title', 'สร้าง Onepage — ' . ($branding['hospital_name'] ?? 'Hospital Onepage Studio'))
@section('nav_container_class', 'w-full px-4 sm:px-6')
@section('body_class', 'bg-slate-100 text-slate-900 antialiased h-screen overflow-hidden flex flex-col')
@section('hide_footer', true)

@push('vite')
    @vite(['resources/css/app.css', 'resources/js/studio.js'])
@endpush

@section('content')
    <div
        id="studio-app"
        data-branding='@json($branding ?? [])'
        class="flex-1 min-h-0"
    >
        <div class="h-[calc(100vh-4rem)] flex items-center justify-center bg-slate-100 p-6">
            <div class="text-center space-y-3">
                <div class="w-10 h-10 border-4 border-teal-200 border-t-teal-700 rounded-full animate-spin mx-auto"></div>
                <p class="text-sm font-medium text-slate-600">กำลังเปิด Onepage Studio...</p>
            </div>
        </div>
    </div>
@endsection
