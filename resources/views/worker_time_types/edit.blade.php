@extends('layouts.erp')

@section('title', 'İş Vaxtı Tipini Redaktə Et — Portal ERP')
@section('page-title', 'İŞ VAXTI TİPİNİ REDAKTƏ ET')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ERP</a></li>
    <li class="breadcrumb-item"><a href="{{ route('worker-time-types.index') }}">İş Vaxtı & Smen Tipləri</a></li>
    <li class="breadcrumb-item active">{{ $timeType->name }}</li>
@endsection

@section('content')
<div class="att-wrapper" style="max-width: 900px; margin: 0 auto;">
    <div class="att-top-bar">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: #eff6ff; color: #2563eb; border: 1.5px solid #bfdbfe; display: flex; align-items: center; justify-content: center;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
            </div>
            <div>
                <h5 class="att-top-title">«{{ $timeType->name }}» — Redaktə</h5>
                <p class="att-top-desc">Smen saatlarını, filial əhatəsini, gecikmə bağışlama dəqiqəsini və tabel qaydalarını yeniləyin.</p>
            </div>
        </div>
        <a href="{{ route('worker-time-types.index') }}" class="att-btn att-btn-outline" style="height: 38px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Siyahıya Qayıt
        </a>
    </div>

    <form action="{{ route('worker-time-types.update', $timeType) }}" method="POST">
        @csrf
        @method('PUT')
        @include('worker_time_types._form')

        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
            <a href="{{ route('worker-time-types.index') }}" class="att-btn att-btn-outline">İmtina</a>
            <button type="submit" class="att-btn att-btn-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                Dəyişiklikləri Yadda Saxla
            </button>
        </div>
    </form>
</div>
@endsection
