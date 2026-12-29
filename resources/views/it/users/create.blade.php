@extends('layouts.it')

@section('title', 'เพิ่มผู้ใช้งานใหม่')
@section('page_title', 'เพิ่มผู้ใช้งานหลังบ้าน')
@section('page_subtitle', 'สร้างบัญชีเจ้าหน้าที่ไอทีหรือผู้ดูแลระบบเพิ่มเติม')

@section('content')
    @include('it.users.form')
@endsection
