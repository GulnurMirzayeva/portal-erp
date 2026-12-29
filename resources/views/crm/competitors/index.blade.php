@extends('layouts.erp')

@section('title', 'Rəqib Analizi — ' . $year . ' (' . ($tab === 'prices' ? 'Qiymətlər' : 'Sosial Şəbəkələr') . ')')
@section('page-title', 'RƏQİB ANALİZİ')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ERP</a></li>
    <li class="breadcrumb-item"><a href="{{ route('crm.index') }}">CRM</a></li>
    <li class="breadcrumb-item active">Rəqib Analizi</li>
@endsection

@push('css')
<style>
    .comp-wrapper {
        padding-bottom: 36px;
        font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }

    /* Alert Banner */
    .comp-alert-success {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        border-radius: 8px;
        padding: 10px 14px;
        margin-bottom: 12px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .comp-alert-close {
        background: transparent;
        border: none;
        color: #065f46;
        font-size: 18px;
        line-height: 1;
        cursor: pointer;
        padding: 0 4px;
    }

    /* 1. Top Year & Tab Selector Bar (matching expenses branch-pill bar) */
    .comp-selector-card {
        background: #ffffff;
        border: 1px solid #e2e8e4;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        padding: 10px 14px;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .comp-pill-group {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .comp-pill-label {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        color: #6b7a70;
        letter-spacing: 0.4px;
        margin-right: 4px;
    }

    .branch-pill {
        border-radius: 5px;
        padding: 6px 14px;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid #dcdcdc;
        background: #ffffff;
        color: #495057;
        transition: all 0.15s ease;
    }
    .branch-pill:hover {
        background: #eef7ee;
        border-color: #107c41;
        color: #107c41;
    }
    .branch-pill.active {
        background: #107c41;
        color: #ffffff;
        border-color: #107c41;
        box-shadow: 0 2px 6px rgba(16, 124, 65, 0.25);
    }

    /* 2. Green Excel Ribbon Toolbar (matching expenses .excel-ribbon) */
    .excel-ribbon {
        background: #107c41;
        color: #ffffff;
        padding: 10px 18px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 12px;
        flex-wrap: wrap;
    }

    .excel-ribbon-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 600;
        font-size: 14px;
        letter-spacing: 0.2px;
    }

    .excel-ribbon-badge {
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #ffffff;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
    }

    .excel-ribbon-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .excel-search-input {
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.35);
        color: #ffffff;
        font-size: 12.5px;
        padding: 6px 12px;
        border-radius: 4px;
        width: 220px;
        outline: none;
        transition: all 0.15s ease;
    }
    .excel-search-input::placeholder {
        color: rgba(255, 255, 255, 0.75);
    }
    .excel-search-input:focus {
        background: #ffffff;
        color: #1e293b;
        border-color: #ffffff;
    }
    .excel-search-input:focus::placeholder {
        color: #94a3b8;
    }

    .excel-btn {
        background: rgba(255, 255, 255, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.35);
        color: #ffffff;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .excel-btn:hover {
        background: rgba(255, 255, 255, 0.28);
        color: #ffffff;
        border-color: #ffffff;
    }

    .excel-btn-save {
        background: #ffffff;
        color: #107c41 !important;
        font-weight: 700;
        border: 1px solid #ffffff;
    }
    .excel-btn-save:hover {
        background: #f0fdf4;
        color: #0b5e30 !important;
    }

    /* 3. Excel Workbook Container (matching expenses .excel-container) */
    .excel-container {
        background: #ffffff;
        border: 1px solid #d4d4d4;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        overflow: hidden;
    }

    .excel-top-scrollbar-wrap {
        overflow-x: auto;
        overflow-y: hidden;
        height: 12px;
        background: #f1f3f4;
        border-bottom: 1px solid #e0e0e0;
    }
    .excel-top-scrollbar-inner {
        height: 1px;
    }

    .excel-table-wrapper {
        overflow: auto;
        max-height: calc(100vh - 295px);
        min-height: 420px;
        background: #ffffff;
        position: relative;
    }

    table.excel-table {
        border-collapse: separate;
        border-spacing: 0;
        width: max-content;
        min-width: 100%;
        font-size: 12.5px;
        color: #212529;
        margin: 0;
    }

    table.excel-table th,
    table.excel-table td {
        border-right: 1px solid #d4d4d4;
        border-bottom: 1px solid #d4d4d4;
        padding: 5px 8px;
        text-align: center;
        white-space: nowrap;
        vertical-align: middle;
        background: #ffffff;
    }

    /* Excel Sticky Headers */
    table.excel-table thead tr.header-row-1 th {
        position: sticky;
        top: 0;
        z-index: 20;
        background: #f1f3f4;
        color: #1e293b;
        font-weight: 700;
        font-size: 12.5px;
        height: 32px;
        border-bottom: 1px solid #c4c9cf;
    }

    table.excel-table thead tr.header-row-2 th {
        position: sticky;
        top: 32px;
        z-index: 20;
        background: #f8f9fa;
        color: #5f6368;
        font-weight: 600;
        font-size: 11.5px;
        height: 27px;
        border-bottom: 2px solid #adb5bd;
    }

    /* Sticky Row Index & Left Columns */
    .row-idx-col {
        position: sticky;
        left: 0;
        z-index: 16;
        width: 38px;
        min-width: 38px;
        max-width: 38px;
        background: #f8f9fa !important;
        color: #6c757d;
        font-weight: 600;
        font-size: 11px;
        user-select: none;
        border-right: 1px solid #c4c9cf !important;
    }

    .sticky-col-1 {
        position: sticky;
        left: 38px;
        z-index: 15;
        min-width: 155px;
        max-width: 175px;
        font-weight: 700;
        color: #1e293b;
        background: #ffffff !important;
        border-right: 1.5px solid #adb5bd !important;
        white-space: normal !important;
        line-height: 1.25;
    }

    .sticky-col-2 {
        position: sticky;
        left: 193px;
        z-index: 15;
        min-width: 150px;
        max-width: 175px;
        background: #ffffff !important;
        border-right: 1.5px solid #adb5bd !important;
        text-align: left !important;
        color: #334155;
    }

    .sticky-col-3 {
        position: sticky;
        left: 343px;
        z-index: 15;
        min-width: 66px;
        background: #ffffff !important;
        border-right: 2px solid #94a3b8 !important;
    }

    table.excel-table thead th.row-idx-col,
    table.excel-table thead th.sticky-col-1,
    table.excel-table thead th.sticky-col-2,
    table.excel-table thead th.sticky-col-3 {
        z-index: 30 !important;
        background: #e9ecef !important;
        color: #1e293b;
    }

    /* Category Divider Row */
    .excel-cat-row td {
        background: #e8f5e9 !important;
        color: #0b5e30 !important;
        font-weight: 700;
        font-size: 12.5px;
        text-align: left !important;
        padding: 6px 14px !important;
        border-top: 2px solid #a5d6a7;
        border-bottom: 1.5px solid #a5d6a7;
        letter-spacing: 0.2px;
    }

    /* Company group divider */
    .company-group-end td {
        border-bottom: 2px solid #94a3b8 !important;
    }

    /* Month divider */
    .month-sep-right {
        border-right: 2px solid #adb5bd !important;
    }

    /* Own brand row (Portal Games) */
    .own-company-row td {
        background: #ecfdf5 !important;
    }
    .own-company-row td.sticky-col-1,
    .own-company-row td.sticky-col-2,
    .own-company-row td.sticky-col-3 {
        background: #d1fae5 !important;
        color: #065f46 !important;
    }

    table.excel-table tbody tr:not(.excel-cat-row):hover td:not(.cell-color-red):not(.cell-color-yellow) {
        background-color: #fafbfc;
    }

    /* Editable Cells */
    td.excel-cell {
        min-width: 56px;
        cursor: cell;
        outline: none;
        transition: background-color 0.12s ease;
    }
    td.excel-cell-promo {
        min-width: 74px;
        font-size: 11.5px;
        color: #475569;
    }
    td.excel-cell-social {
        min-width: 74px;
    }
    td.excel-cell:focus {
        background-color: #ffffff !important;
        box-shadow: inset 0 0 0 2px #107c41;
        position: relative;
        z-index: 4;
    }
    td.excel-cell.saved-flash {
        background-color: #bbf7d0 !important;
    }
    td.excel-cell.cell-locked {
        cursor: default !important;
    }

    /* Exact Excel highlight colors */
    td.cell-color-red {
        background-color: #ef4444 !important;
        color: #ffffff !important;
        font-weight: 700;
    }
    td.cell-color-yellow {
        background-color: #fde047 !important;
        color: #0f172a !important;
        font-weight: 700;
    }

    /* Social Link Style */
    .comp-link-anchor {
        color: #107c41;
        font-weight: 600;
        text-decoration: underline;
        font-size: 12px;
    }
    .comp-link-anchor:hover {
        color: #0b5e30;
    }
    .comp-link-btn {
        background: transparent;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        font-size: 12px;
        padding: 0 3px;
    }
    .comp-link-btn:hover {
        color: #107c41;
    }

    /* Item / Platform row inner flex & delete button */
    .item-cell-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .del-row-btn {
        opacity: 0;
        color: #dc3545;
        cursor: pointer;
        padding: 1px 4px;
        border-radius: 4px;
        border: none;
        background: transparent;
        font-size: 14px;
        line-height: 1;
        transition: all 0.15s ease;
    }
    tr:hover .del-row-btn {
        opacity: 0.75;
    }
    .del-row-btn:hover {
        opacity: 1 !important;
        background: #ffe3e3;
    }

    /* 4. Bottom Excel Sheet Tabs Bar (exact match to expenses .excel-sheets-bar) */
    .excel-sheets-bar {
        background: #f1f3f4;
        border-top: 1px solid #d4d4d4;
        padding: 4px 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 12px;
        flex-wrap: wrap;
    }

    .excel-tabs-scroll-container {
        display: flex;
        align-items: center;
        gap: 4px;
        overflow-x: auto;
        white-space: nowrap;
        padding: 3px 2px 4px 2px;
    }

    .excel-tab {
        background: #e9ecef;
        color: #495057;
        font-weight: 500;
        padding: 5px 13px;
        border-radius: 4px 4px 0 0;
        border: 1px solid #ced4da;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        flex-shrink: 0;
        user-select: none;
        transition: all 0.15s ease;
        font-size: 12px;
    }
    .excel-tab:hover {
        background: #f8f9fa;
        color: #107c41;
        border-color: #adb5bd;
    }
    .excel-tab.active {
        background: #ffffff;
        color: #107c41;
        font-weight: 700;
        border-color: #ced4da #ced4da transparent #ced4da;
        border-bottom: 3px solid #107c41;
        box-shadow: 0 -1px 3px rgba(0, 0, 0, 0.04);
    }

    .excel-sheets-summary {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
        white-space: nowrap;
        padding-left: 12px;
        border-left: 1px solid #d4d4d4;
        font-size: 12px;
        color: #495057;
    }
    .excel-stat-divider {
        color: #ced4da;
    }

    /* Right-Click Cell Color Context Menu */
    #cellColorMenu {
        position: fixed;
        display: none;
        z-index: 10070;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.18);
        padding: 5px;
        min-width: 185px;
    }
    #cellColorMenu button {
        width: 100%;
        border: none;
        background: transparent;
        text-align: left;
        padding: 7px 10px;
        border-radius: 5px;
        font-size: 12.5px;
        font-weight: 600;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
    }
    #cellColorMenu button:hover {
        background: #f1f5f9;
    }
    .swatch {
        width: 14px;
        height: 14px;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
        display: inline-block;
        flex-shrink: 0;
    }

    /* Native ERP Custom Modal (matching expenses .expense-modal-backdrop) */
    .comp-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10050;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .comp-modal-backdrop.is-open {
        display: flex;
    }
    .comp-modal-dialog {
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.2), 0 0 0 1px rgba(0, 0, 0, 0.05);
        width: 100%;
        max-width: 440px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .comp-modal-header {
        padding: 14px 18px;
        border-bottom: 1px solid #eef2f6;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #fafbfc;
    }
    .comp-modal-title {
        font-size: 14.5px;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }
    .comp-modal-close {
        background: transparent;
        border: none;
        color: #94a3b8;
        font-size: 20px;
        line-height: 1;
        cursor: pointer;
        padding: 2px 6px;
        border-radius: 4px;
    }
    .comp-modal-close:hover {
        background: #f1f5f9;
        color: #1e293b;
    }
    .comp-modal-body {
        padding: 18px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .comp-field label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 5px;
    }
    .comp-input {
        width: 100%;
        height: 38px;
        padding: 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        font-size: 13px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        transition: border-color 0.15s;
    }
    .comp-input:focus {
        border-color: #107c41;
        box-shadow: 0 0 0 3px rgba(16, 124, 65, 0.12);
    }
    .comp-checkbox-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }
    .comp-checkbox-label {
        display: inline-flex !important;
        align-items: center;
        gap: 6px;
        font-size: 13px !important;
        font-weight: 500 !important;
        color: #1e293b !important;
        cursor: pointer;
        margin-bottom: 0 !important;
    }
    .comp-modal-footer {
        padding: 12px 18px;
        border-top: 1px solid #eef2f6;
        background: #fafbfc;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
    }
    .comp-btn-cancel {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #475569;
        padding: 7px 14px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    .comp-btn-cancel:hover {
        background: #f1f5f9;
    }
    .comp-btn-submit {
        background: #107c41;
        border: 1px solid #0b5e30;
        color: #ffffff;
        padding: 7px 16px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    .comp-btn-submit:hover {
        background: #0b5e30;
    }

    /* Floating Toast Notification */
    #excelToast {
        display: none;
        position: fixed;
        top: 20px;
        right: 25px;
        z-index: 10090;
        background: #107c41;
        color: #ffffff;
        padding: 10px 18px;
        border-radius: 6px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
        font-size: 13px;
        font-weight: 600;
        align-items: center;
        gap: 8px;
    }
</style>
@endpush

@section('content')
@php
    $totalCompanies = 0;
    $totalRows = 0;
    if ($tab === 'prices') {
        foreach ($priceGroups as $comps) {
            $totalCompanies += count($comps);
            foreach ($comps as $c) { $totalRows += count($c['items']); }
        }
    } else {
        foreach ($socialGroups as $comps) {
            $totalCompanies += count($comps);
            foreach ($comps as $c) { $totalRows += count($c['accounts']); }
        }
    }
@endphp

<div class="comp-wrapper">
    {{-- Toast --}}
    <div id="excelToast">
        <span>✓</span>
        <span id="toastMessage">Yadda saxlanıldı</span>
    </div>

    @if(session('success'))
        <div class="comp-alert-success" id="compFlashAlert">
            <span>✓ {{ session('success') }}</span>
            <button type="button" class="comp-alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    @endif

    {{-- 1. TOP SELECTOR BAR (Years + Sheet Type) --}}
    <div class="comp-selector-card">
        <div class="comp-pill-group">
            <span class="comp-pill-label">İl:</span>
            @foreach($availableYears as $y)
                <a href="{{ route('crm.competitors.index', ['year' => $y, 'tab' => $tab]) }}"
                   class="branch-pill {{ $y == $year ? 'active' : '' }}">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <span>{{ $y }}</span>
                </a>
            @endforeach
        </div>

        <div class="comp-pill-group">
            <a href="{{ route('crm.competitors.index', ['year' => $year, 'tab' => 'prices']) }}"
               class="branch-pill {{ $tab === 'prices' ? 'active' : '' }}">
                Qiymətlər
            </a>
            <a href="{{ route('crm.competitors.index', ['year' => $year, 'tab' => 'social']) }}"
               class="branch-pill {{ $tab === 'social' ? 'active' : '' }}">
                Sosial Şəbəkələr
            </a>
        </div>
    </div>

    {{-- 2. GREEN EXCEL RIBBON TOOLBAR --}}
    <div class="excel-ribbon">
        <div class="excel-ribbon-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2">
                <rect width="18" height="18" x="3" y="3" rx="2"></rect>
                <path d="M3 9h18"></path>
                <path d="M3 15h18"></path>
                <path d="M9 3v18"></path>
                <path d="M15 3v18"></path>
            </svg>
            <span>Rəqib Analizi — {{ $year }} {{ $tab === 'prices' ? 'Qiymətlər' : 'Sosial Şəbəkələr' }}</span>
            <span class="excel-ribbon-badge">{{ $totalCompanies }} şirkət • {{ $totalRows }} sətir</span>
        </div>

        <div class="excel-ribbon-actions">
            <input type="text" id="compSearchInput" class="excel-search-input"
                   placeholder="Şirkət və ya oyun axtar..."
                   oninput="filterCompetitorRows(this.value)">

            @if($canEdit)
                @if($tab === 'prices')
                    <button type="button" class="excel-btn excel-btn-save" onclick="openCompModal('addPriceItemModal')">
                        + Yeni Şirkət / Oyun
                    </button>
                @else
                    <button type="button" class="excel-btn excel-btn-save" onclick="openCompModal('addSocialCompanyModal')">
                        + Yeni Şirkət (Sosial)
                    </button>
                @endif
            @endif
        </div>
    </div>

    {{-- 3. EXCEL WORKBOOK CONTAINER --}}
    <div class="excel-container">
        {{-- Synchronized Top Horizontal Scrollbar --}}
        <div class="excel-top-scrollbar-wrap" id="topScrollWrap">
            <div class="excel-top-scrollbar-inner" id="topScrollInner"></div>
        </div>

        <div class="excel-table-wrapper" id="mainTableWrap">
            @if($tab === 'prices')
                {{-- TAB 1: PRICES (Цены) --}}
                <table class="excel-table" id="competitorActiveTable">
                    <thead>
                        <tr class="header-row-1">
                            <th rowspan="2" class="row-idx-col">#</th>
                            <th rowspan="2" class="sticky-col-1">Şirkət adı</th>
                            <th rowspan="2" class="sticky-col-2">Oyunlar / Xidmət</th>
                            @foreach($monthsAz as $mNum => $mName)
                                <th colspan="3" class="month-sep-right">{{ $mName }}</th>
                            @endforeach
                        </tr>
                        <tr class="header-row-2">
                            @foreach($monthsAz as $mNum => $mName)
                                <th>Həftəiçi</th>
                                <th>Həftəsonu</th>
                                <th class="month-sep-right">Aksiya</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @php $rowNum = 0; @endphp
                        @forelse($priceGroups as $category => $companies)
                            <tr class="excel-cat-row" data-cat-row="1">
                                <td colspan="39">{{ $category }}</td>
                            </tr>

                            @foreach($companies as $comp)
                                @php $rowCount = count($comp['items']); @endphp
                                @foreach($comp['items'] as $idx => $entry)
                                    @php
                                        $rowNum++;
                                        $item = $entry['model'];
                                        $isLast = ($idx === $rowCount - 1);
                                        $searchKey = mb_strtolower($comp['company_name'] . ' ' . ($item->item_name ?? '') . ' ' . $category);
                                    @endphp
                                    <tr data-search="{{ $searchKey }}"
                                        class="{{ $comp['is_own'] ? 'own-company-row' : '' }} {{ $isLast ? 'company-group-end' : '' }}">
                                        <td class="row-idx-col">{{ $rowNum }}</td>
                                        @if($idx === 0)
                                            <td rowspan="{{ $rowCount }}" class="sticky-col-1">
                                                {{ $comp['company_name'] }}
                                            </td>
                                        @endif
                                        <td class="sticky-col-2">
                                            <div class="item-cell-inner">
                                                <span>{{ $item->item_name ?? '—' }}</span>
                                                @if($canEdit && empty($entry['months']))
                                                    <button type="button" class="del-row-btn" title="Boş sətri sil"
                                                            onclick="deletePriceItem({{ $item->id }})">&times;</button>
                                                @endif
                                            </div>
                                        </td>

                                        @foreach($monthsAz as $mNum => $mName)
                                            @php
                                                $p = $entry['months'][$mNum] ?? null;
                                                $wdColor = $p && $p->weekday_color ? 'cell-color-' . $p->weekday_color : '';
                                                $weColor = $p && $p->weekend_color ? 'cell-color-' . $p->weekend_color : '';
                                                $prColor = $p && $p->promo_color ? 'cell-color-' . $p->promo_color : '';

                                                $wdLocked = $p && (trim((string)($p->weekday_price ?? '')) !== '' || !empty($p->weekday_color));
                                                $weLocked = $p && (trim((string)($p->weekend_price ?? '')) !== '' || !empty($p->weekend_color));
                                                $prLocked = $p && (trim((string)($p->promo_note ?? '')) !== '' || !empty($p->promo_color));
                                            @endphp
                                            <td class="excel-cell {{ $wdColor }} {{ $wdLocked ? 'cell-locked' : '' }}"
                                                contenteditable="{{ ($canEdit && !$wdLocked) ? 'true' : 'false' }}"
                                                data-locked="{{ $wdLocked ? '1' : '0' }}"
                                                data-type="price"
                                                data-item-id="{{ $item->id }}"
                                                data-month="{{ $mNum }}"
                                                data-field="weekday_price"
                                                data-color-field="weekday_color"
                                                title="{{ $wdLocked ? 'Yazılmış məlumat redaktə oluna bilməz' : '' }}"
                                                onblur="savePriceCell(this)"
                                                oncontextmenu="openColorMenu(event, this)">{{ $p->weekday_price ?? '' }}</td>

                                            <td class="excel-cell {{ $weColor }} {{ $weLocked ? 'cell-locked' : '' }}"
                                                contenteditable="{{ ($canEdit && !$weLocked) ? 'true' : 'false' }}"
                                                data-locked="{{ $weLocked ? '1' : '0' }}"
                                                data-type="price"
                                                data-item-id="{{ $item->id }}"
                                                data-month="{{ $mNum }}"
                                                data-field="weekend_price"
                                                data-color-field="weekend_color"
                                                title="{{ $weLocked ? 'Yazılmış məlumat redaktə oluna bilməz' : '' }}"
                                                onblur="savePriceCell(this)"
                                                oncontextmenu="openColorMenu(event, this)">{{ $p->weekend_price ?? '' }}</td>

                                            <td class="excel-cell excel-cell-promo month-sep-right {{ $prColor }} {{ $prLocked ? 'cell-locked' : '' }}"
                                                contenteditable="{{ ($canEdit && !$prLocked) ? 'true' : 'false' }}"
                                                data-locked="{{ $prLocked ? '1' : '0' }}"
                                                data-type="price"
                                                data-item-id="{{ $item->id }}"
                                                data-month="{{ $mNum }}"
                                                data-field="promo_note"
                                                data-color-field="promo_color"
                                                title="{{ $prLocked ? 'Yazılmış məlumat redaktə oluna bilməz' : '' }}"
                                                onblur="savePriceCell(this)"
                                                oncontextmenu="openColorMenu(event, this)">{{ $p->promo_note ?? '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="39" style="padding: 48px 16px; color: #6b7a70; text-align: center;">
                                    {{ $year }}-ci il üçün qiymət datası hələ əlavə edilməyib. Yuxarıdan <strong>+ Yeni Şirkət / Oyun</strong> düyməsi ilə əlavə edə və ya SQL yükləyə bilərsiniz.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                {{-- TAB 2: SOCIAL MEDIA (Соц. сети) --}}
                <table class="excel-table" id="competitorActiveTable">
                    <thead>
                        <tr class="header-row-1">
                            <th class="row-idx-col">#</th>
                            <th class="sticky-col-1">Şirkət</th>
                            <th class="sticky-col-2">Platforma</th>
                            <th class="sticky-col-3">Link</th>
                            @foreach($monthsAz as $mNum => $mName)
                                <th class="excel-cell-social">{{ $mName }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @php $rowNum = 0; @endphp
                        @forelse($socialGroups as $category => $companies)
                            <tr class="excel-cat-row" data-cat-row="1">
                                <td colspan="16">{{ $category }}</td>
                            </tr>

                            @foreach($companies as $comp)
                                @php $rowCount = count($comp['accounts']); @endphp
                                @foreach($comp['accounts'] as $idx => $entry)
                                    @php
                                        $rowNum++;
                                        $acc = $entry['model'];
                                        $isLast = ($idx === $rowCount - 1);
                                        $searchKey = mb_strtolower($comp['company_name'] . ' ' . $acc->platform . ' ' . $category);
                                    @endphp
                                    <tr data-search="{{ $searchKey }}"
                                        class="{{ $comp['is_own'] ? 'own-company-row' : '' }} {{ $isLast ? 'company-group-end' : '' }}">
                                        <td class="row-idx-col">{{ $rowNum }}</td>
                                        @if($idx === 0)
                                            <td rowspan="{{ $rowCount }}" class="sticky-col-1">
                                                {{ $comp['company_name'] }}
                                            </td>
                                        @endif
                                        <td class="sticky-col-2">
                                            <div class="item-cell-inner">
                                                <span>{{ $acc->platform }}</span>
                                                @if($canEdit && empty($entry['months']))
                                                    <button type="button" class="del-row-btn" title="Boş sətri sil"
                                                            onclick="deleteSocialAccount({{ $acc->id }})">&times;</button>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="sticky-col-3">
                                            @if($acc->profile_url)
                                                <a href="{{ $acc->profile_url }}" target="_blank" rel="noopener" class="comp-link-anchor">Link</a>
                                            @else
                                                @if($canEdit)
                                                    <button type="button" class="comp-link-btn" title="Link əlavə et"
                                                            onclick="editSocialLink({{ $acc->id }}, '')">-</button>
                                                @else
                                                    <span style="color:#94a3b8;">-</span>
                                                @endif
                                            @endif
                                        </td>

                                        @foreach($monthsAz as $mNum => $mName)
                                            @php
                                                $mRec = $entry['months'][$mNum] ?? null;
                                                $cClass = $mRec && $mRec->cell_color ? 'cell-color-' . $mRec->cell_color : '';
                                                $sLocked = $mRec && (trim((string)($mRec->value ?? '')) !== '' || !empty($mRec->cell_color));
                                            @endphp
                                            <td class="excel-cell excel-cell-social {{ $cClass }} {{ $sLocked ? 'cell-locked' : '' }}"
                                                contenteditable="{{ ($canEdit && !$sLocked) ? 'true' : 'false' }}"
                                                data-locked="{{ $sLocked ? '1' : '0' }}"
                                                data-type="social"
                                                data-account-id="{{ $acc->id }}"
                                                data-month="{{ $mNum }}"
                                                data-field="value"
                                                data-color-field="cell_color"
                                                title="{{ $sLocked ? 'Yazılmış məlumat redaktə oluna bilməz' : '' }}"
                                                onblur="saveSocialCell(this)"
                                                oncontextmenu="openColorMenu(event, this)">{{ $mRec->value ?? '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="16" style="padding: 48px 16px; color: #6b7a70; text-align: center;">
                                    {{ $year }}-ci il üçün sosial şəbəkə datası hələ əlavə edilməyib. Yuxarıdan <strong>+ Yeni Şirkət (Sosial)</strong> düyməsi ilə əlavə edə və ya SQL yükləyə bilərsiniz.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        {{-- 4. BOTTOM EXCEL SHEET TABS BAR (Google Sheets / Excel style) --}}
        <div class="excel-sheets-bar">
            <div class="excel-tabs-scroll-container">
                @foreach($availableYears as $y)
                    <a href="{{ route('crm.competitors.index', ['year' => $y, 'tab' => 'prices']) }}"
                       class="excel-tab {{ ($y == $year && $tab === 'prices') ? 'active' : '' }}">
                        {{ $y }} Qiymətlər
                    </a>
                    <a href="{{ route('crm.competitors.index', ['year' => $y, 'tab' => 'social']) }}"
                       class="excel-tab {{ ($y == $year && $tab === 'social') ? 'active' : '' }}">
                        {{ $y }} Sosial Şəbəkələr
                    </a>
                @endforeach
            </div>

            <div class="excel-sheets-summary">
                <span>Şirkət: <strong>{{ $totalCompanies }}</strong></span>
                <span class="excel-stat-divider">|</span>
                <span>Sətir: <strong>{{ $totalRows }}</strong></span>
                @if($canEdit)
                    <span class="excel-stat-divider">|</span>
                    <span style="color:#6b7a70;">Sağ klik: sarı/qırmızı rəng</span>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- RIGHT-CLICK CELL COLOR MENU --}}
<div id="cellColorMenu">
    <button type="button" onclick="applyCellColor(null)"><span class="swatch" style="background:#ffffff;"></span> Normal (Ağ)</button>
    <button type="button" onclick="applyCellColor('yellow')"><span class="swatch" style="background:#fde047;"></span> Sarı (Dəyişiklik / Diqqət)</button>
    <button type="button" onclick="applyCellColor('red')"><span class="swatch" style="background:#ef4444;"></span> Qırmızı (Bağlı / İşləmir)</button>
</div>

{{-- MODAL: ADD PRICE ITEM --}}
@if($canEdit)
<div id="addPriceItemModal" class="comp-modal-backdrop" onclick="closeModalOnBackdrop(event, 'addPriceItemModal')">
    <div class="comp-modal-dialog" role="dialog" aria-modal="true">
        <form method="POST" action="{{ route('crm.competitors.storePriceItem') }}">
            @csrf
            <input type="hidden" name="year" value="{{ $year }}">
            <div class="comp-modal-header">
                <h4 class="comp-modal-title">Yeni Şirkət / Oyun əlavə et ({{ $year }})</h4>
                <button type="button" class="comp-modal-close" onclick="closeCompModal('addPriceItemModal')">&times;</button>
            </div>
            <div class="comp-modal-body">
                <div class="comp-field">
                    <label>Kateqoriya</label>
                    <input type="text" name="category" class="comp-input" list="priceCatList" value="Kvestlər" required>
                    <datalist id="priceCatList">
                        <option value="Kvestlər">
                        <option value="Kinoteatrlar">
                        <option value="Boulinq">
                        <option value="Digər əyləncələr">
                        <option value="Kartinq">
                        <option value="VR">
                        <option value="PaintBall">
                        <option value="Laliga">
                        @foreach($priceCategories as $c)
                            <option value="{{ $c }}">
                        @endforeach
                    </datalist>
                </div>
                <div class="comp-field">
                    <label>Şirkət adı</label>
                    <input type="text" name="company_name" class="comp-input" placeholder="Məs: Phobia games" required>
                </div>
                <div class="comp-field">
                    <label>Oyun / Xidmət adı</label>
                    <input type="text" name="item_name" class="comp-input" placeholder="Məs: Cinema (boş qala bilər)">
                </div>
                <div class="comp-field">
                    <label class="comp-checkbox-label">
                        <input type="checkbox" name="is_own" value="1">
                        <span>Öz brendimizdir (yaşıl vurğu)</span>
                    </label>
                </div>
            </div>
            <div class="comp-modal-footer">
                <button type="button" class="comp-btn-cancel" onclick="closeCompModal('addPriceItemModal')">Ləğv et</button>
                <button type="submit" class="comp-btn-submit">Əlavə et</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: ADD SOCIAL COMPANY --}}
<div id="addSocialCompanyModal" class="comp-modal-backdrop" onclick="closeModalOnBackdrop(event, 'addSocialCompanyModal')">
    <div class="comp-modal-dialog" role="dialog" aria-modal="true">
        <form method="POST" action="{{ route('crm.competitors.storeSocialCompany') }}">
            @csrf
            <input type="hidden" name="year" value="{{ $year }}">
            <div class="comp-modal-header">
                <h4 class="comp-modal-title">Yeni Şirkət əlavə et — Sosial ({{ $year }})</h4>
                <button type="button" class="comp-modal-close" onclick="closeCompModal('addSocialCompanyModal')">&times;</button>
            </div>
            <div class="comp-modal-body">
                <div class="comp-field">
                    <label>Kateqoriya</label>
                    <input type="text" name="category" class="comp-input" list="socialCatList" value="Oyunlar" required>
                    <datalist id="socialCatList">
                        <option value="Oyunlar">
                        <option value="Kinoteatrlar">
                        <option value="Boulinq">
                        <option value="Digər əyləncələr">
                        <option value="Kartinq">
                        <option value="VR">
                        <option value="PaintBall">
                        <option value="Laliga">
                        @foreach($socialCategories as $c)
                            <option value="{{ $c }}">
                        @endforeach
                    </datalist>
                </div>
                <div class="comp-field">
                    <label>Şirkət adı</label>
                    <input type="text" name="company_name" class="comp-input" placeholder="Məs: Phobia" required>
                </div>
                <div class="comp-field">
                    <label>Platformalar</label>
                    <div class="comp-checkbox-row">
                        @foreach(['Instagram', 'Tik Tok', 'Facebook', 'Telegram', 'Sayt'] as $pl)
                            <label class="comp-checkbox-label">
                                <input type="checkbox" name="platforms[]" value="{{ $pl }}"
                                       {{ in_array($pl, ['Instagram', 'Tik Tok', 'Facebook', 'Sayt']) ? 'checked' : '' }}>
                                <span>{{ $pl }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="comp-field">
                    <label class="comp-checkbox-label">
                        <input type="checkbox" name="is_own" value="1">
                        <span>Öz brendimizdir (yaşıl vurğu)</span>
                    </label>
                </div>
            </div>
            <div class="comp-modal-footer">
                <button type="button" class="comp-btn-cancel" onclick="closeCompModal('addSocialCompanyModal')">Ləğv et</button>
                <button type="submit" class="comp-btn-submit">Əlavə et</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const activeYear = {{ (int)$year }};
const canEditCompetitors = {{ $canEdit ? 'true' : 'false' }};
let contextTargetCell = null;
let toastTimer = null;

function showExcelToast(msg) {
    const t = document.getElementById('excelToast');
    const m = document.getElementById('toastMessage');
    if (!t || !m) return;
    m.textContent = msg;
    t.style.display = 'flex';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { t.style.display = 'none'; }, 1800);
}

function openCompModal(id) {
    const el = document.getElementById(id);
    if (el) {
        el.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }
}

function closeCompModal(id) {
    const el = document.getElementById(id);
    if (el) {
        el.classList.remove('is-open');
        document.body.style.overflow = '';
    }
}

function closeModalOnBackdrop(e, id) {
    if (e.target && e.target.id === id) closeCompModal(id);
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeCompModal('addPriceItemModal');
        closeCompModal('addSocialCompanyModal');
        const menu = document.getElementById('cellColorMenu');
        if (menu) menu.style.display = 'none';
    }
});

// Synchronized top horizontal scrollbar
(function syncScrollbars() {
    const topWrap = document.getElementById('topScrollWrap');
    const topInner = document.getElementById('topScrollInner');
    const mainWrap = document.getElementById('mainTableWrap');
    const tbl = document.getElementById('competitorActiveTable');
    if (!topWrap || !topInner || !mainWrap || !tbl) return;

    function updateWidth() {
        topInner.style.width = tbl.scrollWidth + 'px';
    }
    updateWidth();
    window.addEventListener('resize', updateWidth);

    let syncingTop = false, syncingMain = false;
    topWrap.addEventListener('scroll', () => {
        if (syncingMain) return;
        syncingTop = true;
        mainWrap.scrollLeft = topWrap.scrollLeft;
        syncingTop = false;
    });
    mainWrap.addEventListener('scroll', () => {
        if (syncingTop) return;
        syncingMain = true;
        topWrap.scrollLeft = mainWrap.scrollLeft;
        syncingMain = false;
    });
})();

function flashCell(el) {
    el.classList.add('saved-flash');
    setTimeout(() => el.classList.remove('saved-flash'), 450);
}

function lockCellEl(el) {
    el.dataset.locked = '1';
    el.contentEditable = 'false';
    el.classList.add('cell-locked');
    el.title = 'Yazılmış məlumat redaktə oluna bilməz';
}

function savePriceCell(el) {
    if (!canEditCompetitors || el.dataset.locked === '1') return;
    const val = el.innerText.trim();
    if (val === '') return;

    fetch("{{ route('crm.competitors.savePriceCell') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({
            item_id: parseInt(el.dataset.itemId, 10),
            year: activeYear,
            month: parseInt(el.dataset.month, 10),
            field: el.dataset.field,
            value: val
        })
    }).then(r => r.json()).then(d => {
        if (d.success) {
            flashCell(el);
            if (d.locked) lockCellEl(el);
            showExcelToast('Yadda saxlanıldı');
        } else if (d.message) {
            alert(d.message);
            location.reload();
        }
    });
}

function saveSocialCell(el) {
    if (!canEditCompetitors || el.dataset.locked === '1') return;
    const val = el.innerText.trim();
    if (val === '') return;

    fetch("{{ route('crm.competitors.saveSocialCell') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({
            account_id: parseInt(el.dataset.accountId, 10),
            year: activeYear,
            month: parseInt(el.dataset.month, 10),
            field: 'value',
            value: val
        })
    }).then(r => r.json()).then(d => {
        if (d.success) {
            flashCell(el);
            if (d.locked) lockCellEl(el);
            showExcelToast('Yadda saxlanıldı');
        } else if (d.message) {
            alert(d.message);
            location.reload();
        }
    });
}

function editSocialLink(accountId, currentUrl) {
    const newUrl = prompt('Profil / Sayt linkini daxil edin (yazıldıqdan sonra dəyişdirilə bilməz):', currentUrl || '');
    if (newUrl === null || newUrl.trim() === '') return;
    fetch("{{ route('crm.competitors.saveSocialCell') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ account_id: accountId, field: 'profile_url', value: newUrl.trim() })
    }).then(r => r.json()).then(d => {
        if (d.success) location.reload();
        else if (d.message) alert(d.message);
    });
}

function openColorMenu(e, el) {
    if (!canEditCompetitors || el.dataset.locked === '1') return;
    e.preventDefault();
    contextTargetCell = el;
    const menu = document.getElementById('cellColorMenu');
    menu.style.display = 'block';
    menu.style.left = Math.min(e.clientX, window.innerWidth - 200) + 'px';
    menu.style.top = Math.min(e.clientY, window.innerHeight - 130) + 'px';
}

document.addEventListener('click', () => {
    const menu = document.getElementById('cellColorMenu');
    if (menu) menu.style.display = 'none';
});

function applyCellColor(color) {
    if (!contextTargetCell || contextTargetCell.dataset.locked === '1') return;
    const el = contextTargetCell;
    if (!color) return;

    const url = el.dataset.type === 'price'
        ? "{{ route('crm.competitors.savePriceCell') }}"
        : "{{ route('crm.competitors.saveSocialCell') }}";

    const payload = el.dataset.type === 'price'
        ? { item_id: parseInt(el.dataset.itemId, 10), year: activeYear, month: parseInt(el.dataset.month, 10), field: el.dataset.colorField, value: color }
        : { account_id: parseInt(el.dataset.accountId, 10), year: activeYear, month: parseInt(el.dataset.month, 10), field: 'cell_color', value: color };

    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    }).then(r => r.json()).then(d => {
        if (d.success) {
            el.classList.remove('cell-color-red', 'cell-color-yellow');
            if (color === 'red') el.classList.add('cell-color-red');
            if (color === 'yellow') el.classList.add('cell-color-yellow');
            if (d.locked) lockCellEl(el);
            showExcelToast('Xana rəngi yadda saxlanıldı');
        } else if (d.message) {
            alert(d.message);
        }
    });
}

function deletePriceItem(id) {
    if (!confirm('Bu sətri və ona aid qiymətləri silmək istədiyinizə əminsiniz?')) return;
    fetch("{{ url('/crm/competitors/price-item') }}/" + id, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    }).then(r => r.json()).then(d => { if (d.success) location.reload(); });
}

function deleteSocialAccount(id) {
    if (!confirm('Bu sosial şəbəkə sətrini silmək istədiyinizə əminsiniz?')) return;
    fetch("{{ url('/crm/competitors/social-account') }}/" + id, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    }).then(r => r.json()).then(d => { if (d.success) location.reload(); });
}

function filterCompetitorRows(query) {
    const q = query.trim().toLowerCase();
    document.querySelectorAll('#competitorActiveTable tbody tr[data-search]').forEach(tr => {
        tr.style.display = (!q || tr.dataset.search.includes(q)) ? '' : 'none';
    });
}
</script>
@endpush
