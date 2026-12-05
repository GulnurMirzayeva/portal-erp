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
@endphp

<style>
    .emp-profile-wrap {
        display: flex;
        flex-direction: column;
        gap: 18px;
        padding-bottom: 32px;
    }
    .emp-hero {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 22px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        flex-wrap: wrap;
    }
    .emp-hero-left {
        display: flex;
        align-items: center;
        gap: 16px;
        min-width: 0;
    }
    .emp-avatar-lg {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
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

    /* Quick Stats */
    .emp-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }
    @media (max-width: 960px) {
        .emp-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .emp-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 15px 18px;
    }
    .emp-stat-k {
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .emp-stat-v {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin-top: 6px;
        line-height: 1.2;
    }
    .emp-stat-c {
        font-size: 11.5px;
        color: #94a3b8;
        margin-top: 3px;
    }

    /* Main 2-column Grid */
    .emp-body-grid {
        display: grid;
        grid-template-columns: 1.1fr 1fr;
        gap: 18px;
        align-items: start;
    }
    @media (max-width: 960px) {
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
    .emp-tag:hover {
        opacity: 0.9;
    }
    .emp-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .emp-table th {
        text-align: left;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #94a3b8;
        padding: 8px 10px;
        border-bottom: 1px solid #f1f5f9;
    }
    .emp-table td {
        padding: 9px 10px;
        border-bottom: 1px solid #f8fafc;
        color: #1e293b;
        font-weight: 500;
    }
    .emp-table tr:last-child td {
        border-bottom: none;
    }
    .emp-empty {
        font-size: 13px;
        color: #94a3b8;
        text-align: center;
        padding: 18px 8px;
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
                    <span>
                        {{ $primaryRole ? $primaryRole->getNameForGender($employee->gender ?? 'male') : 'Vəzifə təyin edilməyib' }}
                    </span>
                    <span>&bull;</span>
                    <span>{{ $primaryBranch ? $primaryBranch->name : 'Baş Ofis (Portal Games)' }}</span>
                    @if($employee->phone)
                        <span>&bull;</span>
                        <span><i class="bi bi-telephone"></i> {{ $employee->phone }}</span>
                    @endif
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

    {{-- 4 Quick Stat Cards --}}
    <div class="emp-stats-grid">
        <div class="emp-stat-card">
            <div class="emp-stat-k">İşə qəbul tarixi</div>
            <div class="emp-stat-v">{{ $employee->hire_date ? $employee->hire_date->format('d.m.Y') : '—' }}</div>
            <div class="emp-stat-c">
                @if($employee->hire_date)
                    {{ $employee->hire_date->diffForHumans(null, true) }}
                @else
                    qeyd edilməyib
                @endif
            </div>
        </div>
        <div class="emp-stat-card">
            <div class="emp-stat-k">Bu ay iş günü</div>
            <div class="emp-stat-v" style="color:#107c41;">{{ $monthStats['worked_days'] }}</div>
            <div class="emp-stat-c">QR giriş qeydi olan gün</div>
        </div>
        <div class="emp-stat-card">
            <div class="emp-stat-k">Bu ay gecikmə</div>
            <div class="emp-stat-v" style="color:{{ $monthStats['late_count'] > 0 ? '#d97706' : '#0f172a' }};">
                {{ $monthStats['late_count'] }}
            </div>
            <div class="emp-stat-c">
                {{ $monthStats['late_minutes'] > 0 ? 'cəmi ' . $monthStats['late_minutes'] . ' dəqiqə' : 'gecikmə yoxdur' }}
            </div>
        </div>
        <div class="emp-stat-card">
            <div class="emp-stat-k">QR / Cihaz</div>
            <div class="emp-stat-v" style="font-size:17px;margin-top:9px;">
                @if(!$employee->requires_qr)
                    Tələb olunmur
                @elseif($hasDevice)
                    <span style="color:#107c41;">Cihaz bağlıdır</span>
                @else
                    <span style="color:#64748b;">Bağlanmayıb</span>
                @endif
            </div>
            <div class="emp-stat-c">
                @if($employee->work_start_time && $employee->work_end_time)
                    Saat: {{ substr($employee->work_start_time, 0, 5) }} - {{ substr($employee->work_end_time, 0, 5) }}
                @else
                    Vəzifə qrafikinə əsasən
                @endif
            </div>
        </div>
    </div>

    {{-- Main Content Grid --}}
    <div class="emp-body-grid">
        {{-- Left Column --}}
        <div class="emp-col">
            {{-- Əsas Məlumatlar --}}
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
                            <div class="emp-info-val">{{ $employee->hire_date ? $employee->hire_date->format('d.m.Y') : '—' }}</div>
                        </div>
                        <div>
                            <div class="emp-info-label">Status</div>
                            <div class="emp-info-val">
                                {{ $employee->status_label }}
                                @if($employee->dismissal_date)
                                    ({{ $employee->dismissal_date->format('d.m.Y') }})
                                @endif
                            </div>
                        </div>
                        @if($canEdit)
                            <div>
                                <div class="emp-info-label">QR PIN kod</div>
                                <div class="emp-info-val" style="font-family:ui-monospace,monospace;">{{ $employee->pin_code ?: '—' }}</div>
                            </div>
                        @endif
                        <div>
                            <div class="emp-info-label">Sabit iş saatı</div>
                            <div class="emp-info-val">
                                @if($employee->work_start_time && $employee->work_end_time)
                                    {{ substr($employee->work_start_time, 0, 5) }} – {{ substr($employee->work_end_time, 0, 5) }}
                                    @if($employee->grace_period_minutes)
                                        <span style="font-size:11.5px;color:#64748b;">(+{{ $employee->grace_period_minutes }} dəq güzəşt)</span>
                                    @endif
                                @else
                                    —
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
        </div>

        {{-- Right Column --}}
        <div class="emp-col">
            {{-- Son QR Hərəkətləri --}}
            <div class="emp-card">
                <div class="emp-card-head">
                    <h3 class="emp-card-title"><i class="bi bi-qr-code-scan"></i> Son QR Hərəkətləri</h3>
                </div>
                <div class="emp-card-body" style="padding:10px 14px;">
                    @if($recentLogs->isNotEmpty())
                        <table class="emp-table">
                            <thead>
                                <tr>
                                    <th>Tarix</th>
                                    <th>Filial</th>
                                    <th>Hərəkət</th>
                                    <th>Saat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentLogs as $log)
                                    @php
                                        $typeLabel = match ($log->type) {
                                            'check_in' => 'Giriş',
                                            'check_out' => 'Çıxış',
                                            'break_out' => 'Fasilə çıxış',
                                            'break_in' => 'Fasilə dönüş',
                                            default => $log->type,
                                        };
                                    @endphp
                                    <tr>
                                        <td>{{ $log->date ? $log->date->format('d.m.Y') : '—' }}</td>
                                        <td>{{ $log->branch_name ?: $log->branch?->name ?: '—' }}</td>
                                        <td>
                                            {{ $typeLabel }}
                                            @if($log->late_minutes > 0)
                                                <span class="emp-badge" style="background:#fef3c7;color:#b45309;font-size:10px;padding:1px 6px;margin-left:4px;">
                                                    +{{ $log->late_minutes }} dəq
                                                </span>
                                            @endif
                                        </td>
                                        <td style="font-family:ui-monospace,monospace;">
                                            {{ $log->scanned_at ? $log->scanned_at->format('H:i') : '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="emp-empty">Hələ QR davamiyyət qeydi yoxdur.</div>
                    @endif
                </div>
            </div>

            {{-- Status və Vəzifə Tarixçəsi --}}
            <div class="emp-card">
                <div class="emp-card-head">
                    <h3 class="emp-card-title"><i class="bi bi-clock-history"></i> Status və Vəzifə Tarixçəsi</h3>
                </div>
                <div class="emp-card-body" style="padding:10px 14px;">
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
                                @foreach($employee->statusHistories->take(10) as $hist)
                                    <tr>
                                        <td>{{ $hist->effective_date ? $hist->effective_date->format('d.m.Y') : $hist->created_at->format('d.m.Y') }}</td>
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
    </div>
</div>
@endsection
