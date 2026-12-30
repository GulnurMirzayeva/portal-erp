@extends('layouts.erp')

@section('title', 'Xoş gəlmisiniz — Portal ERP')
@section('page-title', 'PORTAL ERP')

@section('content')
<div style="max-width: 540px; margin: 48px auto; background: #ffffff; border: 1px solid #e2e8e4; border-radius: 14px; padding: 36px 28px; text-align: center; box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);">
    <div style="width: 56px; height: 56px; margin: 0 auto 16px; border-radius: 14px; background: #eaf5ea; color: #107c41; display: flex; align-items: center; justify-content: center;">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
        </svg>
    </div>
    <h3 style="font-size: 18px; font-weight: 700; color: #1e293b; margin: 0 0 8px;">Hesabınız aktivdir</h3>
    <p style="font-size: 13.5px; color: #64748b; margin: 0 0 22px; line-height: 1.55;">
        Salam, <strong>{{ auth()->user()->name }}</strong>. Hələlik hesabınız üçün heç bir modul icazəsi təyin edilməyib.
        İcazələr əlavə olunduqdan sonra müvafiq bölmələr avtomatik açılacaq.
    </p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" style="background: #107c41; color: #ffffff; border: none; border-radius: 8px; padding: 9px 20px; font-size: 13px; font-weight: 600; cursor: pointer;">
            Çıxış et
        </button>
    </form>
</div>
@endsection
