@extends('layouts.erp')

@section('title', $employee->full_name . ' — İşçi Profili')
@section('page_title', 'İŞÇİ PROFİLİ')
@section('breadcrumb')
    <span class="sep">/</span>
    <span>HR / İşçilər</span>
    <span class="sep">/</span>
    <a href="{{ route('employees.index') }}" style="color:inherit;text-decoration:none;">İşçilər Siyahısı</a>
    <span class="sep">/</span>
    <span>{{ $employee->full_name }}</span>
@endsection

@section('content')
@php
    $primaryRole = $employee->resolvedPrimaryRole();
    $primaryBranch = $employee->branches->firstWhere('pivot.is_primary', true) ?: $employee->branches->first();
    $initial = mb_strtoupper(mb_substr($employee->first_name ?: $employee->full_name, 0, 1));
    $statusStyle = match ($employee->status) {
        'active' => ['bg' => '#dcfce7', 'color' => '#166534'],
        'dismissed' => ['bg' => '#fee2e2', 'color' => '#991b1b'],
        default => ['bg' => '#f1f5f9', 'color' => '#475569'],
    };
    $hasDevice = !empty($employee->registered_device_uuid) || !empty($attWorker?->registered_device_uuid);

    $norm = $report['standard_norm'];
    $plan = $report['shift_plan'];
    $actual = $report['actual'];
    $extras = $report['extras'];
    $rows = $report['daily_rows'];
    $fmt = [\App\Services\EmployeeWorkHoursService::class, 'formatMinutes'];
@endphp

<style>
    .emp-profile-wrap {
        display: flex;
        flex-direction: column;
        gap: 18px;
        padding-bottom: 36px;
    }
    .emp-hero {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .emp-hero-left {
        display: flex;
        align-items: center;
        gap: 16px;
        min-width: 0;
    }
    .emp-avatar-lg {
        width: 58px;
        height: 58px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 23px;
        font-weight: 800;
        flex-shrink: 0;
        background: #ecfdf5;
        color: #107c41;
        border: 1.5px solid #a7f3d0;
    }
    .emp-avatar-lg.is-female {
        background: #fdf2f8;
        color: #be185d;
        border-color: #fbcfe8;
    }
    .emp-hero-name {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .emp-hero-sub {
        font-size: 13px;
        color: #64748b;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .emp-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11.5px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
    }
    .emp-hero-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .emp-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 15px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        transition: all 0.15s;
    }
    .emp-btn:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .emp-btn-primary {
        background: #107c41;
        border-color: #107c41;
        color: #ffffff;
    }
    .emp-btn-primary:hover {
        background: #0d6635;
        border-color: #0d6635;
        color: #ffffff;
    }

    /* Monthly Work Hours Analytics Section */
    .emp-analytics-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px 20px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .emp-analytics-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .emp-analytics-title {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .emp-analytics-title i {
        color: #107c41;
    }
    .emp-month-select {
        padding: 7px 12px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        cursor: pointer;
        outline: none;
    }
    .emp-month-select:focus {
        border-color: #107c41;
    }

    /* 3 Main Hours Cards */
    .emp-hours-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }
    @media (max-width: 960px) {
        .emp-hours-grid { grid-template-columns: 1fr; }
    }
    .emp-hour-box {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        gap: 6px;
        cursor: pointer;
        transition: all 0.15s;
    }
    .emp-hour-box:hover {
        border-color: #107c41;
        background: #ffffff;
        box-shadow: 0 4px 14px rgba(16, 124, 65, 0.08);
    }
    .emp-hour-box.is-primary {
        background: #f0fdf4;
        border-color: #bbf7d0;
    }
    .emp-hour-k {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .emp-hour-v {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .emp-hour-v.is-green { color: #107c41; }
    .emp-hour-sub {
        font-size: 12px;
        color: #64748b;
        line-height: 1.35;
    }
    .emp-progress-track {
        height: 7px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
        margin-top: 4px;
    }
    .emp-progress-fill {
        height: 100%;
        border-radius: 999px;
        background: #107c41;
        transition: width 0.25s ease;
    }
    .emp-breakdown-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 4px;
    }
    .emp-mini-pill {
        font-size: 11px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #334155;
    }

    /* 4 Clickable Detail Metric Cards */
    .emp-extras-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }
    @media (max-width: 960px) {
        .emp-extras-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .emp-extra-card {
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        padding: 12px 14px;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.15s;
    }
    .emp-extra-card:hover {
        border-color: #107c41;
        background: #f8fafc;
    }
    .emp-extra-k {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .emp-extra-v {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        margin-top: 4px;
    }
    .emp-extra-c {
        font-size: 11.5px;
        color: #94a3b8;
        margin-top: 2px;
    }

    /* Main 2-column Grid */
    .emp-body-grid {
        display: grid;
        grid-template-columns: 0.9fr 1.35fr;
        gap: 18px;
        align-items: start;
    }
    @media (max-width: 1024px) {
        .emp-body-grid { grid-template-columns: 1fr; }
    }
    .emp-col {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }
    .emp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
    }
    .emp-card-head {
        padding: 14px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    .emp-card-title {
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .emp-card-title i {
        color: #107c41;
    }
    .emp-card-body {
        padding: 18px 20px;
    }
    .emp-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px 18px;
    }
    @media (max-width: 560px) {
        .emp-info-grid { grid-template-columns: 1fr; }
    }
    .emp-info-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #94a3b8;
        margin-bottom: 3px;
    }
    .emp-info-val {
        font-size: 13.5px;
        font-weight: 600;
        color: #0f172a;
    }
    .emp-tag-list {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
    }
    .emp-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 12.5px;
        font-weight: 600;
        padding: 5px 11px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #1e293b;
        text-decoration: none;
    }
    .emp-tag.is-primary {
        background: #dcfce7;
        color: #166534;
    }

    /* Filter Pills & Daily Table */
    .emp-filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 12px 16px 6px;
    }
    .emp-filter-btn {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.12s;
    }
    .emp-filter-btn:hover {
        border-color: #107c41;
        color: #107c41;
    }
    .emp-filter-btn.active {
        background: #107c41;
        border-color: #107c41;
        color: #ffffff;
    }
    .emp-table-wrap {
        overflow-x: auto;
        padding: 6px 14px 14px;
    }
    .emp-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .emp-table th {
        text-align: left;
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #94a3b8;
        padding: 8px 8px;
        border-bottom: 1px solid #f1f5f9;
        white-space: nowrap;
    }
    .emp-table td {
        padding: 9px 8px;
        border-bottom: 1px solid #f8fafc;
        color: #1e293b;
        font-weight: 500;
        vertical-align: middle;
    }
    .emp-table tr:last-child td {
        border-bottom: none;
    }
    .emp-table tr.is-hidden {
        display: none;
    }
    .emp-pill-xs {
        display: inline-block;
        font-size: 10.5px;
        font-weight: 700;
        padding: 1px 7px;
        border-radius: 999px;
        white-space: nowrap;
    }
    .emp-empty {
        font-size: 13px;
        color: #94a3b8;
        text-align: center;
        padding: 20px 8px;
    }
</style>

<div class="emp-profile-wrap">
    {{-- Top Profile Header --}}
    <div class="emp-hero">
        <div class="emp-hero-left">
            <div class="emp-avatar-lg {{ $employee->gender === 'female' ? 'is-female' : '' }}">
                {{ $initial }}
            </div>
            <div>
                <h2 class="emp-hero-name">
                    <span>{{ $employee->full_name }}</span>
                    <span class="emp-badge" style="background:{{ $statusStyle['bg'] }};color:{{ $statusStyle['color'] }};">
                        {{ $employee->status_label }}
                    </span>
                    @if($employee->is_intern)
                        <span class="emp-badge" style="background:#fef3c7;color:#b45309;">Stajor</span>
                    @endif
                </h2>
                <div class="emp-hero-sub">
                    <span>{{ $primaryRole ? $primaryRole->getNameForGender($employee->gender ?? 'male') : 'Vəzifə təyin edilməyib' }}</span>
                    <span>&bull;</span>
                    <span>{{ $primaryBranch ? $primaryBranch->name : 'Baş Ofis (Portal Games)' }}</span>
                    @if($employee->phone)
                        <span>&bull;</span>
                        <span><i class="bi bi-telephone"></i> {{ $employee->phone }}</span>
                    @endif
                    <span>&bull;</span>
                    <span>
                        @if(!$employee->requires_qr)
                            QR tələb olunmur
                        @elseif($hasDevice)
                            <span style="color:#107c41;font-weight:700;">QR cihaz bağlıdır</span>
                        @else
                            QR cihaz bağlanmayıb
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <div class="emp-hero-actions">
            <a href="{{ route('structure.index') }}" class="emp-btn">
                <i class="bi bi-diagram-3"></i> Struktura qayıt
            </a>
            @if($canEdit)
                <a href="{{ route('employees.edit', $employee) }}" class="emp-btn emp-btn-primary">
                    <i class="bi bi-pencil-square"></i> Redaktə et
                </a>
            @endif
        </div>
    </div>

    {{-- Aylıq İş Saatı Analizi (3 əsas kart + 4 detal kartı + Son 6 ay seçici) --}}
    <div class="emp-analytics-card">
        <div class="emp-analytics-top">
            <h3 class="emp-analytics-title">
                <i class="bi bi-clock-history"></i>
                Aylıq İş Saatı Analizi — {{ $report['selected_month_label'] }}
            </h3>
            <form method="GET" action="{{ route('employees.show', $employee) }}" style="margin:0;">
                <select name="month" class="emp-month-select" onchange="this.form.submit()" aria-label="Ay seçimi (son 6 ay)">
                    @foreach($report['available_months'] as $m)
                        <option value="{{ $m['value'] }}" {{ $m['value'] === $report['selected_month'] ? 'selected' : '' }}>
                            {{ $m['label'] }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        {{-- 3 Əsas Saat Bloku --}}
        <div class="emp-hours-grid">
            {{-- 1. Standart Aylıq Norma --}}
            <div class="emp-hour-box" data-jump-filter="all">
                <div class="emp-hour-k">
                    <span>1. Standart Aylıq Norma</span>
                    <span style="font-weight:600;color:#94a3b8;">{{ $norm['weekly_off_days'] }} off/həftə</span>
                </div>
                @if($norm['is_configured'])
                    <div class="emp-hour-v">{{ $norm['formatted'] }}</div>
                    <div class="emp-hour-sub">
                        @if($norm['has_weekend_times'])
                            {{ $norm['working_weekdays'] }} həftəiçi × {{ $norm['daily_formatted'] }} ({{ $norm['window_label'] }})
                            + {{ $norm['working_weekends'] }} həftəsonu × {{ $norm['weekend_daily_formatted'] }} ({{ $norm['weekend_window_label'] }})
                            · {{ $norm['off_days'] }} off
                        @else
                            {{ $norm['working_days'] }} iş günü × {{ $norm['daily_formatted'] }}
                            ({{ $norm['window_label'] }} · {{ $norm['off_days'] }} off çıxılıb)
                        @endif
                    </div>
                @else
                    <div class="emp-hour-v" style="font-size:17px;color:#64748b;margin-top:4px;">Təyin edilməyib</div>
                    <div class="emp-hour-sub">
                        İşçi redaktəsindən standart saat təyin etdikdə avtomatik hesablanır ({{ $norm['working_days'] }} iş günü · {{ $norm['off_days'] }} off).
                    </div>
                @endif
            </div>

            {{-- 2. Smenlər Üzrə Plan Saatı --}}
            <div class="emp-hour-box" data-jump-filter="shift_plan">
                <div class="emp-hour-k">
                    <span>2. Smenlər Üzrə Plan</span>
                    <span style="font-weight:600;color:#94a3b8;">{{ $plan['days'] }} smen</span>
                </div>
                <div class="emp-hour-v">{{ $plan['formatted'] }}</div>
                <div class="emp-hour-sub">QR / Tabeldə seçilmiş saatlı smenlərin toplamı</div>
                @if(!empty($plan['breakdown']))
                    <div class="emp-breakdown-pills">
                        @foreach($plan['breakdown'] as $sName => $sCount)
                            <span class="emp-mini-pill">{{ $sCount }}× {{ $sName }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- 3. Faktiki İşlənmiş Saat (Smen daxili) --}}
            <div class="emp-hour-box is-primary" data-jump-filter="all">
                <div class="emp-hour-k">
                    <span style="color:#166534;">3. Faktiki İşlənmiş (Smen Daxili)</span>
                    <span style="color:#166534;">{{ $actual['worked_days'] }} gün</span>
                </div>
                <div class="emp-hour-v is-green">{{ $actual['formatted'] }}</div>
                <div class="emp-hour-sub" style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                    @if($actual['comparison_target_minutes'] > 0)
                        <span>
                            Fərq:
                            <strong style="color:{{ $actual['balance_minutes'] < 0 ? '#dc2626' : '#107c41' }};">
                                {{ $actual['balance_formatted'] }}
                            </strong>
                            ({{ $actual['progress_pct'] }}%)
                        </span>
                    @else
                        <span>Fasilələr çıxılmaqla smen daxili iş saatı</span>
                    @endif
                    @if($extras['hourly_leave_minutes'] > 0)
                        <span class="emp-pill-xs" style="background:#e0f2fe;color:#0369a1;" data-jump-filter="hourly_leave">
                            {{ $extras['hourly_leave_formatted'] }} icazəli
                        </span>
                    @endif
                    @if($actual['missing_checkout_days'] > 0)
                        <span class="emp-pill-xs" style="background:#fee2e2;color:#b91c1c;" data-jump-filter="missing_checkout">
                            {{ $actual['missing_checkout_days'] }} çıxışsız
                        </span>
                    @endif
                </div>
                @if($actual['comparison_target_minutes'] > 0)
                    <div class="emp-progress-track">
                        <div class="emp-progress-fill" style="width:{{ $actual['progress_pct'] }}%;"></div>
                    </div>
                @endif
            </div>
        </div>

        {{-- 4 Kliklənən Detal Kartı --}}
        <div class="emp-extras-grid">
            <div class="emp-extra-card" data-jump-filter="early_arrival">
                <div class="emp-extra-k">Tez gəlmə (Erkən giriş)</div>
                <div class="emp-extra-v" style="color:{{ $extras['early_arrival_minutes'] > 0 ? '#0369a1' : '#0f172a' }};">
                    {{ $extras['early_arrival_formatted'] }}
                </div>
                <div class="emp-extra-c">{{ $extras['early_arrival_days'] }} gün · smendən tez giriş</div>
            </div>

            <div class="emp-extra-card" data-jump-filter="overtime">
                <div class="emp-extra-k">Artıq qalma (Gec çıxış)</div>
                <div class="emp-extra-v" style="color:{{ $extras['overtime_minutes'] > 0 ? '#107c41' : '#0f172a' }};">
                    {{ $extras['overtime_formatted'] }}
                </div>
                <div class="emp-extra-c">{{ $extras['overtime_days'] }} gün · smendən artıq qeyd</div>
            </div>

            <div class="emp-extra-card" data-jump-filter="late">
                <div class="emp-extra-k">Gecikmə & Tez çıxma</div>
                <div class="emp-extra-v" style="color:{{ ($extras['late_minutes'] + $extras['early_leave_minutes']) > 0 ? '#d97706' : '#0f172a' }};">
                    {{ $fmt($extras['late_minutes'] + $extras['early_leave_minutes']) }}
                </div>
                <div class="emp-extra-c">
                    {{ $extras['late_days'] }} gecikmə · {{ $extras['early_leave_days'] }} tez çıxma
                    @if($extras['excused_count'] > 0 || $extras['unexcused_count'] > 0)
                        · {{ $extras['excused_count'] }} üzrlü / {{ $extras['unexcused_count'] }} üzrsüz
                    @endif
                </div>
            </div>

            <div class="emp-extra-card" data-jump-filter="break">
                <div class="emp-extra-k">Fasilə & Saatlıq İcazə</div>
                <div class="emp-extra-v" style="color:{{ ($extras['break_minutes'] + $extras['hourly_leave_minutes']) > 0 ? '#7c3aed' : '#0f172a' }};">
                    {{ $extras['break_formatted'] }}
                </div>
                <div class="emp-extra-c">
                    {{ $extras['break_count'] }} fasilə
                    @if($extras['hourly_leave_minutes'] > 0)
                        · <span style="color:#0369a1;font-weight:700;">{{ $extras['hourly_leave_formatted'] }} icazə ({{ $extras['hourly_leave_count'] }} dəfə)</span>
                    @else
                        · iş saatından çıxılıb
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Main 2-Column Content Grid --}}
    <div class="emp-body-grid">
        {{-- Left Column --}}
        <div class="emp-col">
            {{-- Əsas Məlumatlar (QR PIN, Sabit iş saatı və Status çıxarıldı) --}}
            <div class="emp-card">
                <div class="emp-card-head">
                    <h3 class="emp-card-title"><i class="bi bi-person-vcard"></i> Əsas Məlumatlar</h3>
                    <span style="font-size:11.5px;color:#94a3b8;font-family:ui-monospace,monospace;">ID #{{ $employee->id }}</span>
                </div>
                <div class="emp-card-body">
                    <div class="emp-info-grid">
                        <div>
                            <div class="emp-info-label">Ad Soyad</div>
                            <div class="emp-info-val">{{ $employee->full_name }}</div>
                        </div>
                        <div>
                            <div class="emp-info-label">Tabel qısa adı</div>
                            <div class="emp-info-val">{{ $employee->tabel_name }}</div>
                        </div>
                        <div>
                            <div class="emp-info-label">Telefon</div>
                            <div class="emp-info-val">{{ $employee->phone ?: '—' }}</div>
                        </div>
                        <div>
                            <div class="emp-info-label">Cinsiyyət</div>
                            <div class="emp-info-val">{{ $employee->gender_label }}</div>
                        </div>
                        <div>
                            <div class="emp-info-label">İşə qəbul tarixi</div>
                            <div class="emp-info-val">
                                {{ $employee->hire_date ? $employee->hire_date->format('d.m.Y') : '—' }}
                            </div>
                        </div>
                        <div>
                            <div class="emp-info-label">Həftəlik Off Günü</div>
                            <div class="emp-info-val">{{ $norm['weekly_off_days'] }} gün / həftə</div>
                        </div>
                        <div>
                            <div class="emp-info-label">Məzuniyyət Balansı ({{ $vacationBalance['year'] }})</div>
                            <div class="emp-info-val" style="color:#107c41;">
                                {{ $vacationBalance['remaining'] }} / {{ $vacationBalance['limit'] }} gün qalıb
                                @if($vacationBalance['used'] > 0)
                                    <span style="font-size:11.5px;color:#64748b;font-weight:500;">({{ $vacationBalance['used'] }} istifadə edilib)</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if(!empty($employee->note))
                        <div style="margin-top:16px;padding-top:14px;border-top:1px solid #f1f5f9;">
                            <div class="emp-info-label">Qeyd</div>
                            <div style="font-size:13px;color:#334155;white-space:pre-line;">{{ $employee->note }}</div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Vəzifələr, Filiallar və Oyunlar --}}
            <div class="emp-card">
                <div class="emp-card-head">
                    <h3 class="emp-card-title"><i class="bi bi-briefcase"></i> Vəzifələr, Filiallar və Oyunlar</h3>
                    @if($employee->tabel_role_label)
                        <span class="emp-badge" style="background:#f1f5f9;color:#475569;font-family:ui-monospace,monospace;">
                            {{ $employee->tabel_role_label }}
                        </span>
                    @endif
                </div>
                <div class="emp-card-body" style="display:flex;flex-direction:column;gap:16px;">
                    <div>
                        <div class="emp-info-label" style="margin-bottom:7px;">Vəzifələr</div>
                        @if($employee->workerTypes->isNotEmpty())
                            <div class="emp-tag-list">
                                @foreach($employee->workerTypes as $wt)
                                    <span class="emp-tag {{ $primaryRole && $primaryRole->id === $wt->id ? 'is-primary' : '' }}">
                                        {{ $wt->getNameForGender($employee->gender ?? 'male') }}
                                        @if($primaryRole && $primaryRole->id === $wt->id)
                                            <span style="font-size:10.5px;opacity:0.8;">(əsas)</span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <div style="font-size:13px;color:#94a3b8;">Vəzifə təyin edilməyib</div>
                        @endif
                    </div>

                    <div>
                        <div class="emp-info-label" style="margin-bottom:7px;">Filiallar</div>
                        @if($employee->branches->isNotEmpty())
                            <div class="emp-tag-list">
                                @foreach($employee->branches as $b)
                                    <a href="{{ route('structure.index', ['scope' => $b->id]) }}"
                                       class="emp-tag {{ $primaryBranch && $primaryBranch->id === $b->id ? 'is-primary' : '' }}">
                                        <i class="bi bi-building"></i>
                                        {{ $b->name }}
                                        @if($primaryBranch && $primaryBranch->id === $b->id && $employee->branches->count() > 1)
                                            <span style="font-size:10.5px;opacity:0.8;">(əsas)</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="emp-tag-list">
                                <a href="{{ route('structure.index', ['scope' => 'office']) }}" class="emp-tag is-primary">
                                    <i class="bi bi-building"></i> Baş Ofis (Portal Games)
                                </a>
                            </div>
                        @endif
                    </div>

                    @if($employee->games->isNotEmpty())
                        <div>
                            <div class="emp-info-label" style="margin-bottom:7px;">Təhkim olunmuş oyunlar</div>
                            <div class="emp-tag-list">
                                @foreach($employee->games as $g)
                                    <span class="emp-tag">{{ $g->game_name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- İşçinin Sənədləri (İzahatlar, Ərizələr, İcazələr, Məzuniyyətlər) --}}
            <div class="emp-card">
                <div class="emp-card-head">
                    <h3 class="emp-card-title"><i class="bi bi-folder2-open"></i> Sənədlər</h3>
                    <a href="{{ route('hr-documents.index', ['employee_id' => $employee->id]) }}" style="font-size:12px;font-weight:700;color:#107c41;text-decoration:none;">
                        Hamısına bax <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
                <div class="emp-table-wrap">
                    @if($recentDocuments->isNotEmpty())
                        <table class="emp-table">
                            <thead>
                                <tr>
                                    <th>Növ</th>
                                    <th>Tarix</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentDocuments as $doc)
                                    @php
                                        $docPill = match ($doc->status) {
                                            'approved' => 'background:#dcfce7;color:#166534;',
                                            'rejected' => 'background:#fee2e2;color:#b91c1c;',
                                            default => 'background:#fef3c7;color:#b45309;',
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <div style="font-weight:700;">{{ $doc->sub_type_label }}</div>
                                            @if($doc->description)
                                                <div style="font-size:11px;color:#64748b;">{{ \Illuminate\Support\Str::limit($doc->description, 50) }}</div>
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;">
                                            {{ $doc->start_date->format('d.m.Y') }}
                                            @if($doc->end_date && $doc->end_date->ne($doc->start_date))
                                                – {{ $doc->end_date->format('d.m.Y') }}
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <span class="emp-pill-xs" style="{{ $docPill }}">{{ $doc->status_label }}</span>
                                            @if($doc->file_path)
                                                <a href="{{ route('hr-documents.file', $doc) }}" target="_blank" style="margin-left:4px;color:#107c41;" title="Fayla bax">
                                                    <i class="bi bi-paperclip"></i>
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="emp-empty">Bu işçi üzrə sənəd qeydi yoxdur.</div>
                    @endif
                </div>
            </div>

            {{-- Status və Vəzifə Tarixçəsi --}}
            <div class="emp-card">
                <div class="emp-card-head">
                    <h3 class="emp-card-title"><i class="bi bi-journal-text"></i> Status və Vəzifə Tarixçəsi</h3>
                </div>
                <div class="emp-table-wrap">
                    @if($employee->statusHistories->isNotEmpty())
                        <table class="emp-table">
                            <thead>
                                <tr>
                                    <th>Tarix</th>
                                    <th>Hadisə</th>
                                    <th>Qeyd</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($employee->statusHistories->take(8) as $hist)
                                    <tr>
                                        <td style="white-space:nowrap;">{{ $hist->effective_date ? $hist->effective_date->format('d.m.Y') : $hist->created_at->format('d.m.Y') }}</td>
                                        <td>{{ $hist->event_type }}</td>
                                        <td style="color:#64748b;">{{ $hist->note ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="emp-empty">Tarixçə qeydi yoxdur.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right Column: Aylıq Gün-Gün Detallı Cədvəl --}}
        <div class="emp-col">
            <div class="emp-card" id="dailyBreakdownCard">
                <div class="emp-card-head">
                    <h3 class="emp-card-title">
                        <i class="bi bi-calendar3"></i>
                        Gün-Gün Saat Detalları — {{ $report['selected_month_label'] }}
                    </h3>
                    <span style="font-size:12px;color:#64748b;">{{ count($rows) }} gün qeydi</span>
                </div>

                <div class="emp-filter-bar" id="dailyFilterBar">
                    <button type="button" class="emp-filter-btn active" data-filter="all">Hamısı</button>
                    <button type="button" class="emp-filter-btn" data-filter="shift_plan">Smen planı</button>
                    <button type="button" class="emp-filter-btn" data-filter="missing_checkout">Çıxışsız</button>
                    <button type="button" class="emp-filter-btn" data-filter="early_arrival">Tez gəlmə</button>
                    <button type="button" class="emp-filter-btn" data-filter="overtime">Artıq qalma</button>
                    <button type="button" class="emp-filter-btn" data-filter="late">Gecikmə / Tez çıxma</button>
                    <button type="button" class="emp-filter-btn" data-filter="break">Fasilə</button>
                    <button type="button" class="emp-filter-btn" data-filter="hourly_leave">Saatlıq icazə</button>
                </div>

                <div class="emp-table-wrap">
                    @if(!empty($rows))
                        <table class="emp-table" id="dailyBreakdownTable">
                            <thead>
                                <tr>
                                    <th>Tarix</th>
                                    <th>Smen (Plan)</th>
                                    <th>Giriş – Çıxış</th>
                                    <th>Smen Daxili</th>
                                    <th>Tez / Artıq</th>
                                    <th>Fasilə & Qeyd</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $r)
                                    @php
                                        $tags = ['all'];
                                        if ($r['has_shift_plan']) $tags[] = 'shift_plan';
                                        if ($r['missing_checkout']) $tags[] = 'missing_checkout';
                                        if ($r['early_arrival_minutes'] > 0) $tags[] = 'early_arrival';
                                        if ($r['overtime_minutes'] > 0) $tags[] = 'overtime';
                                        if ($r['has_late_or_early']) $tags[] = 'late';
                                        if ($r['has_break']) $tags[] = 'break';
                                        if ($r['has_hourly_leave']) $tags[] = 'hourly_leave';
                                    @endphp
                                    <tr data-row-tags="{{ implode(' ', $tags) }}">
                                        <td style="white-space:nowrap;">
                                            <div style="font-weight:700;color:#0f172a;">{{ $r['date_label'] }}</div>
                                            <div style="font-size:11px;color:#94a3b8;">{{ $r['weekday'] }}{{ $r['branch_name'] ? ' · ' . $r['branch_name'] : '' }}</div>
                                        </td>
                                        <td>
                                            <div style="font-weight:700;">{{ $r['shift_name'] }}</div>
                                            @if($r['shift_window'])
                                                <div style="font-size:11px;color:#64748b;font-family:ui-monospace,monospace;">
                                                    {{ $r['shift_window'] }} ({{ $fmt($r['plan_minutes']) }})
                                                </div>
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;font-family:ui-monospace,monospace;">
                                            @if($r['check_in'])
                                                <span>{{ $r['check_in'] }}</span>
                                                <span style="color:#94a3b8;">–</span>
                                                @if($r['check_out'])
                                                    <span>{{ $r['check_out'] }}</span>
                                                    @if($r['is_overnight_checkout'])
                                                        <span class="emp-pill-xs" style="background:#e0f2fe;color:#0369a1;font-family:inherit;">+1g</span>
                                                    @endif
                                                @else
                                                    <span class="emp-pill-xs" style="background:#fee2e2;color:#b91c1c;font-family:inherit;">Çıxış vurulmayıb</span>
                                                @endif
                                            @else
                                                <span style="color:#94a3b8;">—</span>
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;">
                                            @if($r['missing_checkout'])
                                                <span style="color:#b91c1c;font-weight:700;">0 dəq</span>
                                            @elseif($r['worked_minutes'] > 0)
                                                <strong style="color:#107c41;">{{ $fmt($r['worked_minutes']) }}</strong>
                                            @else
                                                <span style="color:#94a3b8;">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div style="display:flex;flex-direction:column;gap:3px;align-items:flex-start;">
                                                @if($r['early_arrival_minutes'] > 0)
                                                    <span class="emp-pill-xs" style="background:#e0f2fe;color:#0369a1;">
                                                        -{{ $fmt($r['early_arrival_minutes']) }} tez
                                                    </span>
                                                @endif
                                                @if($r['overtime_minutes'] > 0)
                                                    <span class="emp-pill-xs" style="background:#dcfce7;color:#166534;">
                                                        +{{ $fmt($r['overtime_minutes']) }} artıq
                                                    </span>
                                                @endif
                                                @if($r['early_arrival_minutes'] === 0 && $r['overtime_minutes'] === 0)
                                                    <span style="color:#94a3b8;">—</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div style="display:flex;flex-direction:column;gap:3px;align-items:flex-start;">
                                                @if($r['hourly_leave_minutes'] > 0)
                                                    <span class="emp-pill-xs" style="background:#e0f2fe;color:#0369a1;"
                                                          title="{{ implode(', ', $r['hourly_leave_reasons']) }}">
                                                        {{ $fmt($r['hourly_leave_minutes']) }} icazəli
                                                    </span>
                                                @endif
                                                @if($r['break_minutes'] > 0)
                                                    <span class="emp-pill-xs" style="background:#f3e8ff;color:#6b21a8;"
                                                          title="{{ implode(', ', $r['break_reasons']) }}">
                                                        -{{ $fmt($r['break_minutes']) }} fasilə
                                                    </span>
                                                @endif
                                                @if($r['late_minutes'] > 0)
                                                    <span class="emp-pill-xs" style="background:#fef3c7;color:#b45309;">
                                                        +{{ $r['late_minutes'] }} dəq gecikmə
                                                    </span>
                                                @endif
                                                @if($r['early_leave_minutes'] > 0)
                                                    <span class="emp-pill-xs" style="background:#ffedd5;color:#c2410c;">
                                                        -{{ $r['early_leave_minutes'] }} dəq tez çıxma
                                                    </span>
                                                @endif
                                                @if($r['hr_review_status'] === 'excused')
                                                    <span class="emp-pill-xs" style="background:#dcfce7;color:#166534;">Üzrlü</span>
                                                @elseif($r['hr_review_status'] === 'unexcused')
                                                    <span class="emp-pill-xs" style="background:#fee2e2;color:#b91c1c;">Üzrsüz</span>
                                                @endif
                                                @if($r['break_minutes'] === 0 && $r['hourly_leave_minutes'] === 0 && $r['late_minutes'] === 0 && $r['early_leave_minutes'] === 0 && !$r['hr_review_status'])
                                                    <span style="color:#94a3b8;">—</span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="emp-empty" id="dailyFilterEmpty" style="display:none;">
                            Seçilmiş filtr üzrə bu ayda qeyd yoxdur.
                        </div>
                    @else
                        <div class="emp-empty">Seçilmiş ay üzrə smen və ya QR davamiyyət qeydi yoxdur.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const filterButtons = document.querySelectorAll('#dailyFilterBar [data-filter]');
    const tableRows = document.querySelectorAll('#dailyBreakdownTable tbody tr');
    const emptyMsg = document.getElementById('dailyFilterEmpty');
    const breakdownCard = document.getElementById('dailyBreakdownCard');

    function applyFilter(filterKey, scrollToTable = false) {
        filterButtons.forEach(btn => {
            btn.classList.toggle('active', btn.dataset.filter === filterKey);
        });

        let visibleCount = 0;
        tableRows.forEach(tr => {
            const tags = (tr.dataset.rowTags || '').split(' ');
            const show = filterKey === 'all' || tags.includes(filterKey);
            tr.classList.toggle('is-hidden', !show);
            if (show) visibleCount++;
        });

        if (emptyMsg) {
            emptyMsg.style.display = (tableRows.length > 0 && visibleCount === 0) ? 'block' : 'none';
        }

        if (scrollToTable && breakdownCard) {
            breakdownCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    filterButtons.forEach(btn => {
        btn.addEventListener('click', () => applyFilter(btn.dataset.filter, false));
    });

    document.querySelectorAll('[data-jump-filter]').forEach(card => {
        card.addEventListener('click', (e) => {
            e.stopPropagation();
            applyFilter(card.dataset.jumpFilter, true);
        });
    });
})();
</script>
@endpush
