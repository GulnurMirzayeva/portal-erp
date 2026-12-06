@extends('layouts.erp')

@section('title', 'Tabel — Aylıq və Gündəlik Davamiyyət — Portal ERP')
@section('page-title', 'TABEL (AYLIQ VƏ GÜNDƏLİK)')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ERP</a></li>
    <li class="breadcrumb-item"><a href="javascript:void(0);">HR / İşçilər</a></li>
    <li class="breadcrumb-item active">Tabel</li>
@endsection

@push('css')
<style>
    .tbl-wrapper { padding-bottom: 40px; width: 100%; }
    .tbl-top-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 18px 22px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    }
    .tbl-tabs {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 12px;
        gap: 4px;
    }
    .tbl-tab {
        padding: 8px 16px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        color: #475569;
        text-decoration: none !important;
        transition: all 0.16s;
    }
    .tbl-tab.active {
        background: #107c41;
        color: #ffffff !important;
        box-shadow: 0 2px 8px rgba(16, 124, 65, 0.25);
    }
    .tbl-filter-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 14px 18px;
        margin-bottom: 18px;
        display: flex;
        align-items: flex-end;
        gap: 12px;
        flex-wrap: wrap;
    }
    .tbl-field-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        margin-bottom: 5px;
    }
    .tbl-ctrl {
        height: 38px;
        padding: 0 12px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        background: #f8fafc;
        outline: none;
    }
    .tbl-ctrl:focus { border-color: #107c41; background: #fff; }
    .tbl-btn {
        height: 38px;
        padding: 0 16px;
        border-radius: 10px;
        border: 1.5px solid #0d6334;
        background: #107c41;
        color: #fff;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }
    .tbl-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    }
    .tbl-scroll { overflow-x: auto; max-height: 75vh; }
    .tbl-matrix {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 12.5px;
    }
    .tbl-matrix th, .tbl-matrix td {
        border-right: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
        padding: 7px 10px;
        vertical-align: middle;
    }
    .tbl-matrix thead th {
        position: sticky;
        top: 0;
        background: #f8fafc;
        z-index: 3;
        font-weight: 800;
        color: #0f172a;
        text-align: center;
        white-space: nowrap;
        padding: 11px 12px;
    }
    .tbl-matrix .sticky-col {
        position: sticky;
        left: 0;
        background: #ffffff;
        z-index: 2;
        font-weight: 700;
        color: #334155;
        white-space: nowrap;
        min-width: 125px;
    }
    .tbl-matrix thead .sticky-col { z-index: 4; background: #f8fafc; text-align: left; }
    .row-weekend td { background: #f8fafc; }
    .row-holiday td { background: #fffbeb; }
    .cell-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 3px;
        min-width: 132px;
    }
    .cell-input-row {
        display: flex;
        align-items: center;
        gap: 4px;
        width: 100%;
    }
    .cell-select {
        flex: 1;
        min-width: 0;
        padding: 4px 6px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f1f5f9;
        font-size: 12px;
        font-weight: 700;
        color: #0f172a;
        cursor: pointer;
        text-align: center;
        transition: border-color 0.15s, background 0.15s;
    }
    .cell-select:focus { outline: none; border-color: #107c41; background: #fff; }
    .cell-select.is-dirty { border-color: #d97706; background: #fffbeb; }
    .cell-save-btn {
        flex-shrink: 0;
        height: 26px;
        padding: 0 7px;
        border-radius: 7px;
        border: 1px solid #0d6334;
        background: #107c41;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        white-space: nowrap;
    }
    .cell-save-btn:hover { background: #0d6334; }
    .cell-save-btn:disabled { opacity: 0.6; cursor: wait; }
    .cell-static {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        background: #f1f5f9;
        color: #334155;
    }
    .edited-sign {
        font-size: 10px;
        color: #94a3b8;
        font-weight: 600;
        letter-spacing: 0.2px;
        line-height: 1;
    }
    .day-tag {
        display: inline-block;
        font-size: 9.5px;
        font-weight: 700;
        padding: 1px 5px;
        border-radius: 5px;
        margin-left: 4px;
    }
    .tag-wk { background: #e0e7ff; color: #3730a3; }
    .tag-hol { background: #fef3c7; color: #b45309; }

    /* Daily Table */
    .daily-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .daily-table th {
        background: #f8fafc;
        padding: 12px 14px;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
        white-space: nowrap;
    }
    .daily-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #1e293b;
    }
    .daily-table tbody tr:hover { background: #f8fafc; }
    .pill-mini {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .pill-curator { background: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }
    .pill-late { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .pill-early { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .pill-over { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .pill-excused { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
    .pill-unexcused { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .review-btn {
        border: 1px solid #cbd5e1;
        background: #fff;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 7px;
        cursor: pointer;
    }
    .review-btn-ok { color: #059669; border-color: #a7f3d0; background: #ecfdf5; }
    .review-btn-no { color: #dc2626; border-color: #fecaca; background: #fef2f2; }
</style>
@endpush

@section('content')
@php
    $canEdit = auth()->user()->hasAnyRole(['Admin', 'HR']) || auth()->user()->can('tabel.edit');
    $branchIdForSave = is_int($selectedBranchId) ? $selectedBranchId : null;
@endphp

<div class="tbl-wrapper">
    {{-- Top Bar & View Mode Tabs --}}
    <div class="tbl-top-bar">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="width: 44px; height: 44px; border-radius: 13px; background: #ecfdf5; color: #059669; border: 1.5px solid #a7f3d0; display: flex; align-items: center; justify-content: center;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
            </div>
            <div>
                <h5 style="margin: 0 0 2px 0; font-size: 17.5px; font-weight: 800; color: #0f172a;">
                    İşçilərin İş Günləri & Davamiyyət Tabeli
                </h5>
                <div style="font-size: 12.5px; color: #64748b;">
                    QR skanlarından avtomatik dolur; QR oxudulmayan günlər <strong>Off</strong> kimi düşür. HR düzəliş etdikdə <code>edited</code> işarəsi görünür.
                </div>
            </div>
        </div>

        <div class="tbl-tabs">
            <a href="{{ route('tabel.index', ['view' => 'monthly', 'branch_id' => $selectedBranchId, 'month' => $month]) }}"
               class="tbl-tab {{ $viewMode === 'monthly' ? 'active' : '' }}">
                Aylıq Tabel
            </a>
            <a href="{{ route('tabel.index', ['view' => 'daily', 'branch_id' => $selectedBranchId, 'date' => $date]) }}"
               class="tbl-tab {{ $viewMode === 'daily' ? 'active' : '' }}">
                Gündəlik Tabel
            </a>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('tabel.index') }}" class="tbl-filter-bar">
        <input type="hidden" name="view" value="{{ $viewMode }}">
        <div>
            <label class="tbl-field-label">Filial / Ofis</label>
            <select name="branch_id" class="tbl-ctrl" onchange="this.form.submit()">
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ (string)$selectedBranchId === (string)$b->id ? 'selected' : '' }}>
                        {{ $b->name }}
                    </option>
                @endforeach
                <option value="office" {{ $selectedBranchId === 'office' ? 'selected' : '' }}>Mərkəzi Ofis (Filialsız)</option>
            </select>
        </div>

        @if($viewMode === 'monthly')
            <div>
                <label class="tbl-field-label">Ay</label>
                <input type="month" name="month" value="{{ $month }}" class="tbl-ctrl" onchange="this.form.submit()">
            </div>
        @else
            <div>
                <label class="tbl-field-label">Tarix</label>
                <input type="date" name="date" value="{{ $date }}" class="tbl-ctrl" onchange="this.form.submit()">
            </div>
        @endif

        <button type="submit" class="tbl-btn">Göstər</button>
    </form>

    {{-- ==================== AYLIQ TABEL (MATRİS) ==================== --}}
    @if($viewMode === 'monthly' && $monthlyData)
        <div class="tbl-card">
            <div style="padding: 14px 18px; border-bottom: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <strong style="font-size: 14px; color: #0f172a;">
                    İşçilərin iş günləri — {{ $monthlyData['month_title'] }} ({{ $employees->count() }} işçi)
                </strong>
                <span style="font-size: 12px; color: #64748b;">
                    Xananı dəyişdikdə yanında çıxan <strong>Yadda saxla</strong> düyməsinə klikləyin.
                </span>
            </div>

            @if($employees->isEmpty())
                <div style="padding: 40px; text-align: center; color: #64748b;">Bu filialda aktiv işçi tapılmadı.</div>
            @else
                <div class="tbl-scroll">
                    <table class="tbl-matrix">
                        <thead>
                            <tr>
                                <th class="sticky-col">Günlər</th>
                                @foreach($employees as $emp)
                                    <th>
                                        <div>{{ $emp->full_name }}</div>
                                        <div style="font-size: 11px; color: #64748b; font-weight: 700;">
                                            {{ $emp->tabel_role_label ?: '—' }}
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($monthlyData['days'] as $day)
                                <tr class="{{ $day['is_holiday'] ? 'row-holiday' : ($day['is_weekend'] ? 'row-weekend' : '') }}">
                                    <td class="sticky-col">
                                        <a href="{{ route('tabel.index', ['view' => 'daily', 'branch_id' => $selectedBranchId, 'date' => $day['date']]) }}"
                                           style="color: inherit; text-decoration: none;" title="Bu günün detallı davamiyyətinə bax">
                                            {{ $day['label'] }}
                                        </a>
                                        @if($day['is_holiday'])
                                            <span class="day-tag tag-hol">Bayram</span>
                                        @elseif($day['is_weekend'])
                                            <span class="day-tag tag-wk">H/S</span>
                                        @endif
                                    </td>
                                    @foreach($employees as $emp)
                                        @php
                                            $sched = $monthlyData['schedules']->get($emp->id . '_' . $day['date']);
                                            $pId = $emp->portal_worker_id ?: $emp->id;
                                            $attW = $attWorkersByPortalId->get($pId);
                                            $hasDayCheckIn = $attW
                                                ? $monthlyData['monthLogs']->get($attW->id . '_' . $day['date'], collect())->contains('type', 'check_in')
                                                : false;
                                            $selectedTypeId = $sched?->worker_time_type_id;
                                            $statusCode = $sched?->status_code ?: ($hasDayCheckIn ? 'İşdə' : null);
                                            $isEdited = (bool) ($sched?->is_edited);
                                            $editedTooltip = $isEdited && $sched?->edited_at
                                                ? ('Redaktə: ' . ($sched->editedBy?->name ?: 'HR') . ' · ' . $sched->edited_at->format('d.m H:i'))
                                                : '';
                                            $defaultAutoText = $hasDayCheckIn ? 'İşdə' : ($day['is_past_or_today'] ? 'Off' : '—');
                                            $selectedValue = $selectedTypeId ? (string)$selectedTypeId : ($statusCode ?: ($day['is_past_or_today'] ? 'Off' : ''));
                                        @endphp
                                        <td>
                                            <div class="cell-box" data-cell-box>
                                                @if($canEdit)
                                                    <div class="cell-input-row">
                                                        <select class="cell-select"
                                                                data-employee-id="{{ $emp->id }}"
                                                                data-branch-id="{{ $branchIdForSave ?? '' }}"
                                                                data-date="{{ $day['date'] }}"
                                                                data-initial-value="{{ $selectedValue }}"
                                                                onchange="onTabelCellChange(this)">
                                                            <option value="" {{ $selectedValue === '' ? 'selected' : '' }}>—</option>
                                                            <option value="Off" {{ $selectedValue === 'Off' ? 'selected' : '' }}>Off</option>
                                                            @if($statusCode && !$selectedTypeId && $statusCode !== 'Off')
                                                                <option value="{{ $statusCode }}" selected>{{ $statusCode }}</option>
                                                            @endif
                                                            @foreach($timeTypes as $tt)
                                                                @php
                                                                    $isDupOff = !$tt->has_time && (str_starts_with(mb_strtolower(trim($tt->name)), 'off') || str_starts_with(mb_strtolower((string)$tt->slug), 'off'));
                                                                @endphp
                                                                @if(!$isDupOff || (string)$selectedTypeId === (string)$tt->id)
                                                                    <option value="{{ $tt->id }}" {{ (string)$selectedTypeId === (string)$tt->id ? 'selected' : '' }}>
                                                                        {{ $tt->name }}
                                                                    </option>
                                                                @endif
                                                            @endforeach
                                                        </select>
                                                        <button type="button" class="cell-save-btn" data-save-btn style="display:none;" onclick="saveTabelCell(this)" title="Yadda saxla">✓</button>
                                                    </div>
                                                @else
                                                    <span class="cell-static">
                                                        {{ $sched ? $sched->display_label : $defaultAutoText }}
                                                    </span>
                                                @endif
                                                <span class="edited-sign" data-edited-sign style="{{ $isEdited ? '' : 'display:none;' }}" title="{{ $editedTooltip }}">edited</span>
                                                @php
                                                    $cellHourlyLeaves = $monthlyData['hourlyLeaves']->get($emp->id . '_' . $day['date'], collect());
                                                    $cellHourlyHours = (float) $cellHourlyLeaves->sum('hours_count');
                                                @endphp
                                                @if($cellHourlyHours > 0)
                                                    <span style="font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;background:#e0f2fe;color:#0369a1;"
                                                          title="{{ $cellHourlyLeaves->pluck('description')->filter()->implode(', ') ?: 'Təsdiqlənmiş saatlıq icazə' }}">
                                                        {{ rtrim(rtrim(number_format($cellHourlyHours, 1, '.', ''), '0'), '.') }}s icazə
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- ==================== GÜNDƏLİK TABEL (İŞÇİLƏRİN DAVAMİYYƏTİ) ==================== --}}
    @if($viewMode === 'daily' && $dailyData)
        <div class="tbl-card">
            <div style="padding: 14px 18px; border-bottom: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <strong style="font-size: 14px; color: #0f172a;">
                    İşçilərin Davamiyyəti — {{ $dailyData['formatted_date'] }}
                    @if($dailyData['is_holiday'])
                        <span class="day-tag tag-hol">Bayram</span>
                    @elseif($dailyData['is_weekend'])
                        <span class="day-tag tag-wk">Həftəsonu</span>
                    @endif
                </strong>
                <span style="font-size: 12px; color: #64748b;">Cəmi {{ count($dailyData['rows']) }} işçi</span>
            </div>

            <div style="overflow-x: auto;">
                <table class="daily-table">
                    <thead>
                        <tr>
                            <th>№</th>
                            <th>Ad Soyad</th>
                            <th>Vəzifə</th>
                            <th>Oyun</th>
                            <th>Smen / Status</th>
                            <th>Giriş saatı</th>
                            <th>Çıxış saatı</th>
                            <th>Qısa Ayrılmalar</th>
                            <th>İzahat / Ərizə & HR Təsdiqi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dailyData['rows'] as $idx => $row)
                            @php
                                $emp = $row['employee'];
                                $sched = $row['schedule'];
                                $firstIn = $row['first_check_in'];
                                $lastOut = $row['last_check_out'];
                                $selectedTypeId = $sched?->worker_time_type_id ?: $firstIn?->worker_time_type_id;
                                $statusCode = $sched?->status_code ?: ($firstIn ? 'İşdə' : null);
                                $isEdited = (bool) ($sched?->is_edited);
                                $editedTooltip = $isEdited && $sched?->edited_at
                                    ? ('Redaktə: ' . ($sched->editedBy?->name ?: 'HR') . ' · ' . $sched->edited_at->format('d.m H:i'))
                                    : '';
                                $selectedValue = $selectedTypeId ? (string)$selectedTypeId : ($statusCode ?: ($dailyData['is_past_or_today'] ? 'Off' : ''));
                            @endphp
                            <tr>
                                <td style="color: #94a3b8; font-weight: 700;">{{ $idx + 1 }}</td>
                                <td>
                                    <div style="font-weight: 800; color: #0f172a;">
                                        {{ $emp->full_name }}
                                        @if($row['is_curator'])
                                            <span class="pill-mini pill-curator" style="margin-left: 4px;">Kurator</span>
                                        @endif
                                    </div>
                                    @if($row['is_curator'] && count($row['visited_branches']) > 0)
                                        <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                            Filiallar: {{ implode(' → ', $row['visited_branches']) }}
                                        </div>
                                    @endif
                                </td>
                                <td style="font-weight: 600; color: #475569;">{{ $emp->tabel_role_label ?: '—' }}</td>
                                <td style="color: #475569;">
                                    {{ $emp->games->pluck('game_name')->filter()->implode(', ') ?: '—' }}
                                </td>
                                <td>
                                    <div style="display: inline-flex; flex-direction: column; align-items: flex-start; gap: 3px; min-width: 155px;" data-cell-box>
                                        @if($canEdit)
                                            <div class="cell-input-row">
                                                <select class="cell-select"
                                                        data-employee-id="{{ $emp->id }}"
                                                        data-branch-id="{{ $branchIdForSave ?? '' }}"
                                                        data-date="{{ $dailyData['date'] }}"
                                                        data-initial-value="{{ $selectedValue }}"
                                                        onchange="onTabelCellChange(this)">
                                                    <option value="" {{ $selectedValue === '' ? 'selected' : '' }}>—</option>
                                                    <option value="Off" {{ $selectedValue === 'Off' ? 'selected' : '' }}>Off</option>
                                                    @if($statusCode && !$selectedTypeId && $statusCode !== 'Off')
                                                        <option value="{{ $statusCode }}" selected>{{ $statusCode }}</option>
                                                    @endif
                                                    @foreach($timeTypes as $tt)
                                                        @php
                                                            $isDupOff = !$tt->has_time && (str_starts_with(mb_strtolower(trim($tt->name)), 'off') || str_starts_with(mb_strtolower((string)$tt->slug), 'off'));
                                                        @endphp
                                                        @if(!$isDupOff || (string)$selectedTypeId === (string)$tt->id)
                                                            <option value="{{ $tt->id }}" {{ (string)$selectedTypeId === (string)$tt->id ? 'selected' : '' }}>
                                                                {{ $tt->name }}
                                                            </option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                                <button type="button" class="cell-save-btn" data-save-btn style="display:none;" onclick="saveTabelCell(this)" title="Yadda saxla">Yadda saxla</button>
                                            </div>
                                        @else
                                            <span class="cell-static">{{ $sched ? $sched->display_label : ($dailyData['is_past_or_today'] ? 'Off' : '—') }}</span>
                                        @endif
                                        <span class="edited-sign" data-edited-sign style="{{ $isEdited ? '' : 'display:none;' }}" title="{{ $editedTooltip }}">edited</span>
                                    </div>
                                </td>
                                <td>
                                    @if($firstIn)
                                        <div style="font-weight: 800; color: #059669;">
                                            {{ $firstIn->scanned_at->format('H:i') }}
                                            @if($row['is_curator'])
                                                <span style="font-size: 11px; color: #64748b; font-weight: 600;">({{ $firstIn->branch_name }})</span>
                                            @endif
                                        </div>
                                        @if($firstIn->late_minutes > 0)
                                            <span class="pill-mini pill-late">+{{ $firstIn->late_minutes }} dəq gec</span>
                                        @endif
                                    @else
                                        <span style="color: #94a3b8;">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($lastOut)
                                        <div style="font-weight: 800; color: #dc2626;">
                                            {{ $lastOut->scanned_at->format('H:i') }}
                                            @if(!empty($row['is_overnight_checkout']))
                                                <span style="font-size: 10.5px; color: #64748b; font-weight: 700;" title="Gecəyarısını keçən çıxış ({{ $lastOut->scanned_at->format('d.m') }})">(+1 gün)</span>
                                            @endif
                                            @if($row['is_curator'])
                                                <span style="font-size: 11px; color: #64748b; font-weight: 600;">({{ $lastOut->branch_name }})</span>
                                            @endif
                                        </div>
                                        @if($lastOut->early_leave_minutes > 0)
                                            <span class="pill-mini pill-early">-{{ $lastOut->early_leave_minutes }} dəq tez</span>
                                        @elseif($lastOut->overtime_minutes > 0)
                                            <span class="pill-mini pill-over">+{{ $lastOut->overtime_minutes }} dəq gec</span>
                                        @endif
                                    @else
                                        <span style="color: #94a3b8;">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if(!empty($row['breaks']))
                                        @foreach($row['breaks'] as $br)
                                            <div style="font-size: 11.5px; margin-bottom: 3px;">
                                                <strong>{{ $br['out_time'] }}–{{ $br['in_time'] }}</strong>
                                                @if($br['minutes'] !== null) ({{ $br['minutes'] }} dəq) @endif
                                                <div style="color: #64748b;">{{ $br['reason'] }}</div>
                                            </div>
                                        @endforeach
                                    @else
                                        <span style="color: #cbd5e1;">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if(!empty($row['hourly_leaves']) && $row['hourly_leaves']->isNotEmpty())
                                        @foreach($row['hourly_leaves'] as $hl)
                                            <div style="margin-bottom: 6px; padding: 6px 8px; border-radius: 8px; background: #f0f9ff; border: 1px solid #bae6fd;">
                                                <div style="font-size: 11.5px; font-weight: 700; color: #0369a1;">
                                                    Saatlıq icazə: {{ rtrim(rtrim(number_format((float)$hl->hours_count, 1, '.', ''), '0'), '.') }} saat (Təsdiqləndi)
                                                </div>
                                                @if($hl->description)
                                                    <div style="font-size: 12px; color: #334155; margin-top: 2px;">{{ $hl->description }}</div>
                                                @endif
                                            </div>
                                        @endforeach
                                    @endif
                                    @forelse($row['review_logs'] as $rl)
                                        <div style="margin-bottom: 6px; padding: 6px 8px; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0;" data-review-box="{{ $rl->id }}">
                                            <div style="font-size: 11.5px; font-weight: 700; color: #334155;">
                                                {{ $rl->type === 'check_in' ? 'Gecikmə izahatı' : 'Tez çıxma ərizəsi' }}:
                                            </div>
                                            <div style="font-size: 12px; color: #0f172a; margin: 2px 0 5px 0;">
                                                {{ $rl->reason ?: 'İzahat yazılmayıb' }}
                                            </div>
                                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                <span data-review-badge class="pill-mini {{ $rl->hr_review_status === 'excused' ? 'pill-excused' : ($rl->hr_review_status === 'unexcused' ? 'pill-unexcused' : 'pill-early') }}">
                                                    {{ $rl->hr_review_status === 'excused' ? 'Üzrlü' : ($rl->hr_review_status === 'unexcused' ? 'Üzrsüz' : 'Gözləyir') }}
                                                </span>
                                                @if($canEdit)
                                                    <button type="button" class="review-btn review-btn-ok" onclick="reviewAttendanceLog({{ $rl->id }}, 'excused')">Üzrlü</button>
                                                    <button type="button" class="review-btn review-btn-no" onclick="reviewAttendanceLog({{ $rl->id }}, 'unexcused')">Üzrsüz</button>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <span style="color: #cbd5e1;">—</span>
                                    @endforelse
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" style="text-align: center; padding: 36px; color: #64748b;">Bu filialda aktiv işçi tapılmadı.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function onTabelCellChange(selectEl) {
    const box = selectEl.closest('[data-cell-box]');
    const saveBtn = box ? box.querySelector('[data-save-btn]') : null;
    const isDirty = selectEl.value !== (selectEl.dataset.initialValue || '');

    selectEl.classList.toggle('is-dirty', isDirty);
    if (saveBtn) {
        saveBtn.style.display = isDirty ? 'inline-flex' : 'none';
    }
}

function saveTabelCell(btnEl) {
    const box = btnEl.closest('[data-cell-box]');
    const selectEl = box ? box.querySelector('select.cell-select') : null;
    const editedEl = box ? box.querySelector('[data-edited-sign]') : null;
    if (!selectEl) return;

    const val = selectEl.value;
    const isNumericId = /^\d+$/.test(val);

    selectEl.disabled = true;
    btnEl.disabled = true;

    fetch("{{ route('tabel.save-cell') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            employee_id: Number(selectEl.dataset.employeeId),
            attendance_branch_id: selectEl.dataset.branchId ? Number(selectEl.dataset.branchId) : null,
            date: selectEl.dataset.date,
            worker_time_type_id: isNumericId ? Number(val) : null,
            status_code: isNumericId ? null : (val || 'Off')
        })
    })
    .then(async r => {
        const data = await r.json();
        if (!r.ok || !data.success) {
            throw new Error(data.message || 'Xəta');
        }
        return data;
    })
    .then(data => {
        selectEl.dataset.initialValue = val;
        selectEl.classList.remove('is-dirty');
        btnEl.style.display = 'none';
        if (editedEl) {
            editedEl.style.display = '';
            editedEl.title = data.edited_tooltip || 'Redaktə edilib';
        }
    })
    .catch(() => alert('Tabel yenilənərkən xəta baş verdi.'))
    .finally(() => {
        selectEl.disabled = false;
        btnEl.disabled = false;
    });
}

function reviewAttendanceLog(logId, status) {
    fetch(`/hr/tabel/logs/${logId}/review`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        },
        body: JSON.stringify({ status })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const box = document.querySelector(`[data-review-box="${logId}"]`);
            const badge = box ? box.querySelector('[data-review-badge]') : null;
            if (badge) {
                badge.textContent = data.label;
                badge.className = 'pill-mini ' + (status === 'excused' ? 'pill-excused' : 'pill-unexcused');
            }
        }
    })
    .catch(() => alert('Təsdiq zamanı xəta baş verdi.'));
}
</script>
@endpush
