@extends('layouts.erp')

@section('title', 'İş Vaxtı & Smen Tipləri — Portal ERP')
@section('page-title', 'İŞ VAXTI VƏ SMEN TİPLƏRİ')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ERP</a></li>
    <li class="breadcrumb-item"><a href="javascript:void(0);">HR / Kadrlar</a></li>
    <li class="breadcrumb-item active">İş Vaxtı & Smen Tipləri</li>
@endsection

@push('css')
<style>
    .att-wrapper {
        padding-bottom: 40px;
        width: 100%;
    }
    .att-top-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 20px 24px;
        margin-bottom: 22px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .att-top-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .att-top-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: #ecfdf5;
        color: #059669;
        border: 1.5px solid #a7f3d0;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .att-top-title {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 4px 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .att-top-desc {
        font-size: 13px;
        color: #64748b;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .att-pill-tag {
        background: #ecfdf5;
        color: #059669;
        border: 1px solid #a7f3d0;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .att-pulse-dot {
        width: 6px;
        height: 6px;
        background: #10b981;
        border-radius: 50%;
        display: inline-block;
        box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.35);
    }
    .att-pill-count {
        background: #eff6ff;
        color: #1e40af;
        border: 1px solid #bfdbfe;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 700;
    }

    .att-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        font-size: 13px;
        font-weight: 700;
        height: 42px;
        padding: 0 18px;
        border-radius: 12px;
        cursor: pointer;
        border: 1.5px solid transparent;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none !important;
        box-sizing: border-box;
        white-space: nowrap;
    }
    .att-btn-primary {
        background: #107c41;
        color: #ffffff !important;
        border-color: #0d6334;
        box-shadow: 0 4px 12px rgba(16, 124, 65, 0.22);
    }
    .att-btn-primary:hover {
        background: #0d6334;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(16, 124, 65, 0.3);
    }
    .att-btn-outline {
        background: #ffffff;
        color: #334155 !important;
        border-color: #cbd5e1;
    }
    .att-btn-outline:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a !important;
    }
    .att-btn-sm {
        height: 32px;
        padding: 0 12px;
        font-size: 12px;
        border-radius: 9px;
    }
    .att-btn-danger-soft {
        background: #fef2f2;
        color: #dc2626 !important;
        border-color: #fecaca;
    }
    .att-btn-danger-soft:hover {
        background: #fee2e2;
        border-color: #fca5a5;
    }

    /* Stat Cards */
    .att-stats-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 14px;
        margin-bottom: 22px;
    }
    @media (max-width: 1200px) {
        .att-stats-grid { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 680px) {
        .att-stats-grid { grid-template-columns: repeat(2, 1fr); }
    }
    .att-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.015);
    }
    .att-stat-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }
    .att-stat-val {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
    }
    .att-stat-sub {
        font-size: 11.5px;
        color: #94a3b8;
        margin-top: 3px;
    }
    .att-stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    /* Filter Card */
    .att-filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 18px 22px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.015);
    }
    .att-filter-grid {
        display: grid;
        grid-template-columns: 1.4fr 1.1fr 1fr 0.9fr auto;
        gap: 12px;
        align-items: end;
    }
    @media (max-width: 1024px) {
        .att-filter-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 640px) {
        .att-filter-grid { grid-template-columns: 1fr; }
    }
    .att-filter-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }
    .att-input, .att-select {
        width: 100%;
        height: 40px;
        padding: 0 13px;
        border: 1.5px solid #cbd5e1;
        border-radius: 11px;
        font-size: 13.5px;
        font-weight: 500;
        color: #0f172a;
        background: #f8fafc;
        transition: all 0.2s;
        outline: none;
    }
    .att-input:focus, .att-select:focus {
        background: #ffffff;
        border-color: #107c41;
        box-shadow: 0 0 0 3px rgba(16, 124, 65, 0.12);
    }

    /* Table Card */
    .att-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    }
    .att-table-header {
        padding: 16px 22px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        background: #f8fafc;
    }
    .att-table-title {
        font-size: 14.5px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .att-table-wrap {
        overflow-x: auto;
    }
    .att-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }
    .att-table th {
        text-align: left;
        padding: 12px 16px;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .att-table td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #1e293b;
    }
    .att-table tbody tr:hover {
        background: #f8fafc;
    }

    .code-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 44px;
        padding: 4px 11px;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: 0.3px;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.12);
    }
    .time-range-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        padding: 4px 11px;
        border-radius: 9px;
        font-weight: 700;
        font-size: 12.5px;
        white-space: nowrap;
    }
    .untimed-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        padding: 4px 11px;
        border-radius: 9px;
        font-weight: 700;
        font-size: 12px;
        white-space: nowrap;
    }
    .branch-pill-global {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #f8fafc;
        color: #334155;
        border: 1px solid #cbd5e1;
        padding: 4px 10px;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }
    .branch-pill-specific {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        padding: 4px 10px;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }
    .mini-flag {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .flag-work { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .flag-off  { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
    .flag-paid { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .flag-unpaid { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }

    .status-toggle-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.15s;
    }
    .status-active {
        background: #ecfdf5;
        color: #059669;
        border-color: #a7f3d0;
    }
    .status-inactive {
        background: #fef2f2;
        color: #dc2626;
        border-color: #fecaca;
    }
    .status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }
    .att-alert {
        border-radius: 14px;
        padding: 13px 18px;
        margin-bottom: 18px;
        font-size: 13.5px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .att-alert-success {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
    }
    .att-alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }
    .att-empty {
        text-align: center;
        padding: 52px 24px;
        color: #64748b;
    }
</style>
@endpush

@section('content')
@php
    $canManage = auth()->user()->hasAnyRole(['Admin', 'HR']) || auth()->user()->can('worker-time-types.create');
    $canEdit = auth()->user()->hasAnyRole(['Admin', 'HR']) || auth()->user()->can('worker-time-types.edit');
    $canDelete = auth()->user()->hasAnyRole(['Admin', 'HR']) || auth()->user()->can('worker-time-types.delete');
@endphp

<div class="att-wrapper">
    @if(session('success'))
        <div class="att-alert att-alert-success">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="att-alert att-alert-error">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Top Action Bar --}}
    <div class="att-top-bar">
        <div class="att-top-left">
            <div class="att-top-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
            </div>
            <div>
                <h5 class="att-top-title">
                    İş Vaxtı & Smen Tipləri
                </h5>
                <div class="att-top-desc">
                    <span>Smen saatları (1-ci smen, 2-ci smen, Full) və saatsız tabel statusları (Off, Məzuniyyət, İcazəli).</span>
                    <span class="att-pill-tag"><span class="att-pulse-dot"></span> QR & Tabel Mənbəyi</span>
                    <span class="att-pill-count">Cəmi {{ $timeTypes->count() }} tip</span>
                </div>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            @if($canManage)
                <a href="{{ route('worker-time-types.create') }}" class="att-btn att-btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    Yeni İş Vaxtı Tipi
                </a>
            @endif
        </div>
    </div>

    {{-- Stat Cards --}}
    <div class="att-stats-grid">
        <div class="att-stat-card">
            <div>
                <div class="att-stat-label">Cəmi Tip</div>
                <div class="att-stat-val">{{ $stats['total'] }}</div>
                <div class="att-stat-sub">Bütün qrafik tipləri</div>
            </div>
            <div class="att-stat-icon" style="background: #f1f5f9; color: #334155;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
            </div>
        </div>

        <div class="att-stat-card">
            <div>
                <div class="att-stat-label">Saatlı Smenlər</div>
                <div class="att-stat-val" style="color: #107c41;">{{ $stats['timed'] }}</div>
                <div class="att-stat-sub">Saat aralığı olanlar</div>
            </div>
            <div class="att-stat-icon" style="background: #ecfdf5; color: #059669;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </div>
        </div>

        <div class="att-stat-card">
            <div>
                <div class="att-stat-label">Saatsız Statuslar</div>
                <div class="att-stat-val" style="color: #64748b;">{{ $stats['untimed'] }}</div>
                <div class="att-stat-sub">Off, Məzuniyyət, İcazə</div>
            </div>
            <div class="att-stat-icon" style="background: #fffbeb; color: #d97706;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
            </div>
        </div>

        <div class="att-stat-card">
            <div>
                <div class="att-stat-label">Bütün Filiallar</div>
                <div class="att-stat-val" style="color: #2563eb;">{{ $stats['global'] }}</div>
                <div class="att-stat-sub">Ümumi (defolt) tiplər</div>
            </div>
            <div class="att-stat-icon" style="background: #eff6ff; color: #2563eb;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
            </div>
        </div>

        <div class="att-stat-card">
            <div>
                <div class="att-stat-label">Filial Özəl</div>
                <div class="att-stat-val" style="color: #7c3aed;">{{ $stats['branch_specific'] }}</div>
                <div class="att-stat-sub">Spesifik filial saatı</div>
            </div>
            <div class="att-stat-icon" style="background: #f5f3ff; color: #7c3aed;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
            </div>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="att-filter-card">
        <form method="GET" action="{{ route('worker-time-types.index') }}" class="att-filter-grid">
            <div>
                <label class="att-filter-label">Axtarış (Ad / Kod)</label>
                <input type="text" name="search" value="{{ $search }}" class="att-input" placeholder="Məs: 1-ci smen, Full, Off...">
            </div>

            <div>
                <label class="att-filter-label">Filial Əhatəsi</label>
                <select name="branch_id" class="att-select">
                    <option value="all" {{ $branchFilter === 'all' ? 'selected' : '' }}>Hamısı (Ümumi + Filial özəl)</option>
                    <option value="global" {{ $branchFilter === 'global' ? 'selected' : '' }}>Yalnız Bütün Filiallar (Ümumi)</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string)$branchFilter === (string)$b->id ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="att-filter-label">Saat Rejimi</label>
                <select name="mode" class="att-select">
                    <option value="all" {{ $mode === 'all' ? 'selected' : '' }}>Hamısı</option>
                    <option value="timed" {{ $mode === 'timed' ? 'selected' : '' }}>Saatlı (Smenlər)</option>
                    <option value="untimed" {{ $mode === 'untimed' ? 'selected' : '' }}>Saatsız (Off / M / İcazə)</option>
                </select>
            </div>

            <div>
                <label class="att-filter-label">Status</label>
                <select name="status" class="att-select">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Hamısı</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Yalnız Aktivlər</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Deaktivlər</option>
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="att-btn att-btn-primary" style="height: 40px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    Axtar
                </button>
                <a href="{{ route('worker-time-types.index') }}" class="att-btn att-btn-outline" style="height: 40px;">Sıfırla</a>
            </div>
        </form>
    </div>

    {{-- Table Card --}}
    <div class="att-table-card">
        <div class="att-table-header">
            <h6 class="att-table-title">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#107c41" stroke-width="2.2"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                İş Vaxtı & Smen Tipləri Reyestri
            </h6>
            <span style="font-size: 12px; color: #64748b; font-weight: 600;">
                Sıralama: Tabel sırası üzrə
            </span>
        </div>

        @if($timeTypes->isEmpty())
            <div class="att-empty">
                <div style="width: 56px; height: 56px; border-radius: 16px; background: #f1f5f9; color: #94a3b8; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </div>
                <div style="font-size: 15px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">İş vaxtı tipi tapılmadı</div>
                <div style="font-size: 13px; color: #64748b; margin-bottom: 16px;">
                    Yuxarıdakı «Yeni İş Vaxtı Tipi» düyməsi ilə istədiyiniz smen və ya tabel statusunu əlavə edə bilərsiniz.
                </div>
            </div>
        @else
            <div class="att-table-wrap">
                <table class="att-table">
                    <thead>
                        <tr>
                            <th>Sıra</th>
                            <th>İş Vaxtı / Smen Adı</th>
                            <th>Tabel Kodu</th>
                            <th>Filial Əhatəsi</th>
                            <th>Saat Aralığı</th>
                            <th>Bağışlama</th>
                            <th>Tabel & Maaş</th>
                            <th>Status</th>
                            @if($canEdit || $canDelete)
                                <th style="text-align: right;">Əməliyyatlar</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($timeTypes as $type)
                            <tr>
                                <td style="font-weight: 700; color: #94a3b8; width: 60px;">#{{ $type->sort_order }}</td>
                                <td>
                                    <div style="font-weight: 800; color: #0f172a; font-size: 14px;">{{ $type->name }}</div>
                                    @if($type->description)
                                        <div style="font-size: 12px; color: #64748b; margin-top: 2px;">{{ $type->description }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="code-badge" style="background: {{ $type->badge_color ?: '#107c41' }};">
                                        {{ $type->short_code }}
                                    </span>
                                </td>
                                <td>
                                    @if($type->attendance_branch_id)
                                        <span class="branch-pill-specific">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                                            {{ $type->branch_scope_label }}
                                        </span>
                                    @else
                                        <span class="branch-pill-global">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line></svg>
                                            Bütün filiallar
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($type->has_time)
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                <span class="time-range-pill">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                                    {{ $type->time_range }}
                                                </span>
                                                @if($type->duration_label)
                                                    <span style="font-size: 11.5px; color: #64748b; font-weight: 600;">
                                                        ({{ $type->duration_label }}@if($type->isOvernightShift()), gecə @endif)
                                                    </span>
                                                @endif
                                            </div>
                                            @if($type->weekend_time_range)
                                                <div style="font-size: 11.5px; color: #1d4ed8; font-weight: 600;">
                                                    Həftəsonu: {{ $type->weekend_time_range }}
                                                </div>
                                            @endif
                                            @if($type->holiday_time_range)
                                                <div style="font-size: 11.5px; color: #b45309; font-weight: 600;">
                                                    Bayram: {{ $type->holiday_time_range }}
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="untimed-pill">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                            Saatsız status
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($type->has_time)
                                        <span style="font-weight: 700; color: #0f172a;">{{ (int) ($type->grace_period_minutes ?? 0) }} dəq</span>
                                    @else
                                        <span style="color: #cbd5e1;">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        @if($type->is_working_day)
                                            <span class="mini-flag flag-work">İş günü</span>
                                        @else
                                            <span class="mini-flag flag-off">Qeyri-iş</span>
                                        @endif

                                        @if($type->is_paid)
                                            <span class="mini-flag flag-paid">Ödənişli</span>
                                        @else
                                            <span class="mini-flag flag-unpaid">Ödənişsiz</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($canEdit)
                                        <button type="button"
                                                class="status-toggle-btn {{ $type->is_active ? 'status-active' : 'status-inactive' }}"
                                                data-toggle-url="{{ route('worker-time-types.toggle', $type) }}"
                                                onclick="toggleTimeTypeStatus(this)">
                                            <span class="status-dot"></span>
                                            <span class="status-text">{{ $type->is_active ? 'Aktiv' : 'Deaktiv' }}</span>
                                        </button>
                                    @else
                                        <span class="status-toggle-btn {{ $type->is_active ? 'status-active' : 'status-inactive' }}" style="cursor: default;">
                                            <span class="status-dot"></span>
                                            {{ $type->is_active ? 'Aktiv' : 'Deaktiv' }}
                                        </span>
                                    @endif
                                </td>
                                @if($canEdit || $canDelete)
                                    <td style="text-align: right; white-space: nowrap;">
                                        <div style="display: inline-flex; gap: 6px; align-items: center;">
                                            @if($canEdit)
                                                <a href="{{ route('worker-time-types.edit', $type) }}" class="att-btn att-btn-outline att-btn-sm">
                                                    Redaktə
                                                </a>
                                            @endif
                                            @if($canDelete)
                                                <form action="{{ route('worker-time-types.destroy', $type) }}" method="POST" style="margin: 0;"
                                                      onsubmit="return confirm('«{{ addslashes($type->name) }}» iş vaxtı tipini silmək istədiyinizə əminsiniz?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="att-btn att-btn-danger-soft att-btn-sm">Sil</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleTimeTypeStatus(btn) {
    const url = btn.getAttribute('data-toggle-url');
    btn.disabled = true;

    fetch(url, {
        method: 'PATCH',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const textEl = btn.querySelector('.status-text');
            if (data.is_active) {
                btn.classList.remove('status-inactive');
                btn.classList.add('status-active');
                if (textEl) textEl.textContent = 'Aktiv';
            } else {
                btn.classList.remove('status-active');
                btn.classList.add('status-inactive');
                if (textEl) textEl.textContent = 'Deaktiv';
            }
        }
    })
    .catch(() => alert('Status dəyişdirilərkən xəta baş verdi.'))
    .finally(() => {
        btn.disabled = false;
    });
}
</script>
@endpush
