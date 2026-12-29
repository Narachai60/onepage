@extends('layouts.it')

@section('title', 'แก้ไขผู้ใช้งาน')
@section('page_title', 'แก้ไขข้อมูลผู้ใช้งาน')
@section('page_subtitle', 'อัปเดตชื่อ สิทธิ์การใช้งาน หรือเปลี่ยนรหัสผ่าน')

@section('content')
    @include('it.users.form')
@endsection
