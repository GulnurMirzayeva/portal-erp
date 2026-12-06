@extends('layouts.erp')

@php
    $typePlurals = \App\Models\HrDocument::TYPE_PLURALS;
    $typeSingulars = \App\Models\HrDocument::TYPES;
    $subTypes = \App\Models\HrDocument::SUB_TYPES;
    $activeTitle = $typePlurals[$activeType] ?? 'Sənədlər';
    $activeSingular = $typeSingulars[$activeType] ?? 'Sənəd';
@endphp

@section('title', 'Sənədlər — ' . $activeTitle)
@section('page-title', 'SƏNƏDLƏR — ' . mb_strtoupper($activeTitle, 'UTF-8'))
@section('breadcrumb')
    <span class="sep">/</span>
    <span>HR / İşçilər</span>
    <span class="sep">/</span>
    <span>Sənədlər</span>
    <span class="sep">/</span>
    <span>{{ $activeTitle }}</span>
@endsection

@section('content')
<style>
    .doc-wrap { display: flex; flex-direction: column; gap: 16px; padding-bottom: 36px; }
    .doc-top {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }
    .doc-title { font-size: 19px; font-weight: 800; color: #0f172a; margin: 0; }
    .doc-sub { font-size: 12.5px; color: #64748b; margin-top: 3px; }
    .doc-btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 9px 16px; border-radius: 10px; font-size: 13px; font-weight: 700;
        border: 1px solid #e2e8f0; background: #ffffff; color: #334155; cursor: pointer; text-decoration: none;
        transition: all 0.15s;
    }
    .doc-btn:hover { background: #f8fafc; border-color: #cbd5e1; color: #0f172a; }
    .doc-btn-primary { background: #107c41; border-color: #107c41; color: #ffffff; }
    .doc-btn-primary:hover { background: #0d6635; border-color: #0d6635; color: #ffffff; }

    /* Tabs */
    .doc-tabs {
        display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 6px;
    }
    .doc-tab {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 700;
        color: #475569; text-decoration: none; transition: all 0.15s;
    }
    .doc-tab:hover { background: #f1f5f9; color: #0f172a; }
    .doc-tab.active { background: #107c41; color: #ffffff; }
    .doc-tab-cnt {
        font-size: 11px; font-weight: 700; padding: 1px 7px; border-radius: 999px;
        background: #f1f5f9; color: #64748b;
    }
    .doc-tab.active .doc-tab-cnt { background: rgba(255,255,255,0.22); color: #ffffff; }

    /* Filter Bar */
    .doc-filters {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;
        padding: 12px 16px; display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap;
    }
    .doc-filter-group { display: flex; flex-direction: column; gap: 4px; min-width: 150px; }
    .doc-filter-label { font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; }
    .doc-input {
        padding: 7px 11px; border: 1px solid #cbd5e1; border-radius: 8px;
        font-size: 13px; color: #0f172a; background: #ffffff; outline: none;
    }
    .doc-input:focus { border-color: #107c41; }

    /* Card & Table */
    .doc-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; }
    .doc-card-head {
        padding: 14px 18px; border-bottom: 1px solid #f1f5f9;
        display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
    }
    .doc-card-title { font-size: 14px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px; }
    .doc-table-wrap { overflow-x: auto; }
    .doc-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .doc-table th {
        text-align: left; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;
        color: #94a3b8; padding: 10px 14px; border-bottom: 1px solid #f1f5f9; white-space: nowrap;
    }
    .doc-table td { padding: 11px 14px; border-bottom: 1px solid #f8fafc; vertical-align: middle; color: #1e293b; }
    .doc-table tr:last-child td { border-bottom: none; }
    .doc-pill {
        display: inline-flex; align-items: center; gap: 4px;
        font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; white-space: nowrap;
    }
    .doc-pill-approved { background: #dcfce7; color: #166534; }
    .doc-pill-rejected { background: #fee2e2; color: #b91c1c; }
    .doc-pill-pending { background: #fef3c7; color: #b45309; }
    .doc-pill-info { background: #e0f2fe; color: #0369a1; }
    .doc-mini-btn {
        border: 1px solid #e2e8f0; background: #ffffff; color: #334155;
        font-size: 11.5px; font-weight: 700; padding: 4px 9px; border-radius: 7px; cursor: pointer;
        text-decoration: none; display: inline-flex; align-items: center; gap: 4px;
    }
    .doc-mini-btn:hover { border-color: #107c41; color: #107c41; }
    .doc-mini-btn.is-approve { border-color: #bbf7d0; background: #f0fdf4; color: #166534; }
    .doc-mini-btn.is-reject { border-color: #fecaca; background: #fef2f2; color: #b91c1c; }
    .doc-empty { text-align: center; color: #94a3b8; font-size: 13px; padding: 28px 14px; }

    /* Modal */
    .doc-modal-bg {
        display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.45);
        z-index: 1050; align-items: center; justify-content: center; padding: 16px;
    }
    .doc-modal-bg.open { display: flex; }
    .doc-modal {
        background: #ffffff; border-radius: 14px; width: 100%; max-width: 560px; max-height: 90vh;
        overflow-y: auto; box-shadow: 0 20px 50px rgba(15,23,42,0.22); border: 1px solid #e2e8f0;
    }
    .doc-modal-head {
        padding: 16px 20px; border-bottom: 1px solid #f1f5f9;
        display: flex; align-items: center; justify-content: space-between;
    }
    .doc-modal-body { padding: 18px 20px; display: flex; flex-direction: column; gap: 13px; }
    .doc-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    @media (max-width: 560px) { .doc-form-grid { grid-template-columns: 1fr; } }
</style>

<div class="doc-wrap">
    @if(session('success'))
        <div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:11px 16px;border-radius:10px;font-size:13px;font-weight:600;">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:11px 16px;border-radius:10px;font-size:13px;font-weight:600;">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Top Bar --}}
    <div class="doc-top">
        <div>
            <h2 class="doc-title">Sənədlər — {{ $activeTitle }}</h2>
            <div class="doc-sub">
                @if($activeType === 'vacation')
                    Təsdiqlənmiş məzuniyyətlər avtomatik Aylıq Tabelə işlənir və ödənişli məzuniyyət balansından çıxılır.
                @elseif($activeType === 'leave')
                    Təsdiqlənmiş günlük icazələr avtomatik Aylıq Tabelə «İcazəli» kimi işlənir.
                @elseif($activeType === 'explanation')
                    Həm QR-dan gələn gecikmə izahatları, həm də HR tərəfindən daxil edilən izahatlar.
                @else
                    Həm QR-dan gələn tez çıxma ərizələri, həm də HR tərəfindən daxil edilən rəsmi ərizələr.
                @endif
            </div>
        </div>
        @if($canManage)
            <button type="button" class="doc-btn doc-btn-primary" id="openNewDocBtn">
                <i class="bi bi-plus-lg"></i> Yeni {{ $activeSingular }} Əlavə Et
            </button>
        @endif
    </div>

    {{-- 4 Document Type Tabs --}}
    <div class="doc-tabs">
        @foreach($typePlurals as $tKey => $tLabel)
            <a href="{{ route('hr-documents.index', ['type' => $tKey]) }}"
               class="doc-tab {{ $activeType === $tKey ? 'active' : '' }}">
                <span>{{ $tLabel }}</span>
                <span class="doc-tab-cnt">{{ $typeCounts[$tKey] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('hr-documents.index') }}" class="doc-filters">
        <input type="hidden" name="type" value="{{ $activeType }}">

        <div class="doc-filter-group">
            <label class="doc-filter-label">Filial</label>
            <select name="branch_id" class="doc-input">
                <option value="">Bütün filiallar</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ (string)$filters['branch_id'] === (string)$b->id ? 'selected' : '' }}>
                        {{ $b->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="doc-filter-group" style="min-width:190px;">
            <label class="doc-filter-label">İşçi</label>
            <select name="employee_id" class="doc-input">
                <option value="">Bütün işçilər</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ (string)$filters['employee_id'] === (string)$emp->id ? 'selected' : '' }}>
                        {{ $emp->full_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="doc-filter-group">
            <label class="doc-filter-label">Status</label>
            <select name="status" class="doc-input">
                <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>Hamısı</option>
                <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Gözləmədə</option>
                <option value="approved" {{ $filters['status'] === 'approved' ? 'selected' : '' }}>Təsdiqləndi / Üzrlü</option>
                <option value="rejected" {{ $filters['status'] === 'rejected' ? 'selected' : '' }}>Rədd edildi / Üzrsüz</option>
            </select>
        </div>

        <div class="doc-filter-group">
            <label class="doc-filter-label">Ay</label>
            <input type="month" name="month" value="{{ $filters['month'] }}" class="doc-input">
        </div>

        <button type="submit" class="doc-btn doc-btn-primary" style="padding:7px 14px;">Göstər</button>
        @if($filters['branch_id'] || $filters['employee_id'] || $filters['status'] !== 'all' || $filters['month'])
            <a href="{{ route('hr-documents.index', ['type' => $activeType]) }}" class="doc-btn" style="padding:7px 12px;">Sıfırla</a>
        @endif
    </form>

    {{-- Əsas HR Sənədlər Cədvəli --}}
    <div class="doc-card">
        <div class="doc-card-head">
            <h3 class="doc-card-title">
                <i class="bi bi-file-earmark-text" style="color:#107c41;"></i>
                {{ $activeTitle }} Siyahısı ({{ $documents->total() }})
            </h3>
        </div>
        <div class="doc-table-wrap">
            @if($documents->count() > 0)
                <table class="doc-table">
                    <thead>
                        <tr>
                            <th>İşçi</th>
                            <th>Növ</th>
                            <th>Tarix / Müddət</th>
                            @if($activeType === 'vacation')
                                <th>İllik Balans</th>
                            @endif
                            <th>Səbəb / Qeyd</th>
                            <th>Fayl</th>
                            <th>Status</th>
                            @if($canManage)
                                <th style="text-align:right;">Əməliyyat</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($documents as $doc)
                            @php
                                $pillClass = match ($doc->status) {
                                    'approved' => 'doc-pill-approved',
                                    'rejected' => 'doc-pill-rejected',
                                    default => 'doc-pill-pending',
                                };
                                $empBal = $vacationBalances[$doc->employee_id] ?? null;
                            @endphp
                            <tr>
                                <td>
                                    @if($doc->employee)
                                        <a href="{{ route('employees.show', $doc->employee) }}" style="font-weight:700;color:#0f172a;text-decoration:none;">
                                            {{ $doc->employee->full_name }}
                                        </a>
                                        <div style="font-size:11px;color:#94a3b8;">
                                            {{ $doc->employee->branches->pluck('name')->implode(', ') ?: 'Baş Ofis' }}
                                        </div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight:700;">{{ $doc->sub_type_label }}</div>
                                    @if($doc->title)
                                        <div style="font-size:11.5px;color:#64748b;">{{ $doc->title }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:600;">
                                        {{ $doc->start_date->format('d.m.Y') }}
                                        @if($doc->end_date && $doc->end_date->ne($doc->start_date))
                                            – {{ $doc->end_date->format('d.m.Y') }}
                                        @endif
                                    </div>
                                    <div style="font-size:11px;color:#64748b;">
                                        @if($doc->hours_count)
                                            {{ $doc->hours_count }} saat
                                        @else
                                            {{ $doc->days_count }} gün
                                        @endif
                                        @if($doc->synced_to_tabel)
                                            · <span style="color:#107c41;font-weight:700;">Tabeldə var</span>
                                        @endif
                                    </div>
                                </td>
                                @if($activeType === 'vacation')
                                    <td style="white-space:nowrap;">
                                        @if($empBal)
                                            <span class="doc-pill doc-pill-info">
                                                {{ $empBal['remaining'] }} / {{ $empBal['limit'] }} gün qalıb
                                            </span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endif
                                <td style="max-width:260px;font-size:12.5px;color:#475569;">
                                    {{ $doc->description ?: '—' }}
                                </td>
                                <td style="white-space:nowrap;">
                                    @if($doc->file_path)
                                        <a href="{{ route('hr-documents.file', $doc) }}" target="_blank" class="doc-mini-btn">
                                            <i class="bi bi-paperclip"></i> Bax
                                        </a>
                                    @else
                                        <span style="color:#94a3b8;">—</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <span class="doc-pill {{ $pillClass }}">{{ $doc->status_label }}</span>
                                </td>
                                @if($canManage)
                                    <td style="text-align:right;white-space:nowrap;">
                                        <div style="display:inline-flex;gap:5px;align-items:center;">
                                            @if($doc->status !== 'approved')
                                                <form method="POST" action="{{ route('hr-documents.review', $doc) }}" style="margin:0;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="approved">
                                                    <button type="submit" class="doc-mini-btn is-approve" title="Təsdiqlə">✓ Təsdiqlə</button>
                                                </form>
                                            @endif
                                            @if($doc->status !== 'rejected')
                                                <form method="POST" action="{{ route('hr-documents.review', $doc) }}" style="margin:0;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="rejected">
                                                    <button type="submit" class="doc-mini-btn is-reject" title="Rədd et">✕ Rədd</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if($documents->hasPages())
                    <div style="padding:12px 16px;border-top:1px solid #f1f5f9;">
                        {{ $documents->links() }}
                    </div>
                @endif
            @else
                <div class="doc-empty">Bu kateqoriyada hələ əlavə edilmiş sənəd yoxdur.</div>
            @endif
        </div>
    </div>

    {{-- QR-dan Avtomatik Gələn Gecikmə İzahatları / Tez Çıxma Ərizələri --}}
    @if(in_array($activeType, ['explanation', 'application'], true))
        <div class="doc-card">
            <div class="doc-card-head">
                <h3 class="doc-card-title">
                    <i class="bi bi-qr-code-scan" style="color:#107c41;"></i>
                    {{ $activeType === 'explanation' ? 'QR-dan Avtomatik Gələn Gecikmə İzahatları' : 'QR-dan Avtomatik Gələn Tez Çıxma Ərizələri' }}
                    <span class="doc-pill doc-pill-info">{{ $qrLogs->count() }}</span>
                </h3>
            </div>
            <div class="doc-table-wrap">
                @if($qrLogs->isNotEmpty())
                    <table class="doc-table">
                        <thead>
                            <tr>
                                <th>Tarix / Saat</th>
                                <th>İşçi</th>
                                <th>Filial</th>
                                <th>{{ $activeType === 'explanation' ? 'Gecikmə' : 'Tez çıxma' }}</th>
                                <th>Yazılan İzahat / Səbəb</th>
                                <th>HR Rəyi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($qrLogs as $log)
                                <tr>
                                    <td style="white-space:nowrap;">
                                        <div style="font-weight:700;">{{ $log->date ? $log->date->format('d.m.Y') : '—' }}</div>
                                        <div style="font-size:11px;color:#64748b;font-family:ui-monospace,monospace;">
                                            {{ $log->scanned_at ? $log->scanned_at->format('H:i') : '—' }}
                                        </div>
                                    </td>
                                    <td style="font-weight:700;">{{ $log->worker_name ?: $log->worker?->name ?: '—' }}</td>
                                    <td>{{ $log->branch_name ?: $log->branch?->name ?: '—' }}</td>
                                    <td style="white-space:nowrap;">
                                        @if($activeType === 'explanation' && $log->late_minutes > 0)
                                            <span class="doc-pill doc-pill-pending">+{{ $log->late_minutes }} dəq</span>
                                        @elseif($activeType === 'application' && $log->early_leave_minutes > 0)
                                            <span class="doc-pill doc-pill-pending">-{{ $log->early_leave_minutes }} dəq</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td style="max-width:280px;font-size:12.5px;color:#475569;">
                                        {{ $log->reason ?: '—' }}
                                    </td>
                                    <td style="white-space:nowrap;">
                                        @if($canManage)
                                            <div style="display:inline-flex;gap:5px;align-items:center;" data-qr-review-box="{{ $log->id }}">
                                                <button type="button"
                                                        class="doc-mini-btn {{ $log->hr_review_status === 'excused' ? 'is-approve' : '' }}"
                                                        data-qr-review="{{ $log->id }}" data-status="excused">
                                                    Üzrlü
                                                </button>
                                                <button type="button"
                                                        class="doc-mini-btn {{ $log->hr_review_status === 'unexcused' ? 'is-reject' : '' }}"
                                                        data-qr-review="{{ $log->id }}" data-status="unexcused">
                                                    Üzrsüz
                                                </button>
                                            </div>
                                        @else
                                            @if($log->hr_review_status === 'excused')
                                                <span class="doc-pill doc-pill-approved">Üzrlü</span>
                                            @elseif($log->hr_review_status === 'unexcused')
                                                <span class="doc-pill doc-pill-rejected">Üzrsüz</span>
                                            @else
                                                <span class="doc-pill doc-pill-pending">Gözləmədə</span>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="doc-empty">QR sistemindən gələn qeyd tapılmadı.</div>
                @endif
            </div>
        </div>
    @endif
</div>

{{-- Yeni Sənəd Modalı --}}
@if($canManage)
<div class="doc-modal-bg" id="newDocModal">
    <div class="doc-modal" role="dialog" aria-modal="true">
        <div class="doc-modal-head">
            <h3 style="margin:0;font-size:16px;font-weight:800;color:#0f172a;">Yeni {{ $activeSingular }} Əlavə Et</h3>
            <button type="button" class="doc-mini-btn" id="closeNewDocBtn">&times;</button>
        </div>
        <form method="POST" action="{{ route('hr-documents.store') }}" enctype="multipart/form-data" class="doc-modal-body">
            @csrf
            <input type="hidden" name="type" value="{{ $activeType }}">

            <div class="doc-filter-group">
                <label class="doc-filter-label">İşçi *</label>
                <select name="employee_id" id="docEmployeeSelect" class="doc-input" required>
                    <option value="">— İşçi seçin —</option>
                    @foreach($employees as $emp)
                        @php $bal = $vacationBalances[$emp->id] ?? null; @endphp
                        <option value="{{ $emp->id }}">
                            {{ $emp->full_name }}
                            @if($activeType === 'vacation' && $bal)
                                ({{ $bal['remaining'] }}/{{ $bal['limit'] }} gün qalıb)
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="doc-form-grid">
                <div class="doc-filter-group">
                    <label class="doc-filter-label">Alt növ *</label>
                    <select name="sub_type" id="docSubTypeSelect" class="doc-input" required>
                        @foreach($subTypes[$activeType] ?? [] as $sKey => $sLabel)
                            <option value="{{ $sKey }}">{{ $sLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="doc-filter-group">
                    <label class="doc-filter-label">Status</label>
                    <select name="status" class="doc-input">
                        <option value="approved">Təsdiqləndi</option>
                        <option value="pending">Gözləmədə</option>
                        <option value="rejected">Rədd edildi</option>
                    </select>
                </div>
            </div>

            <div class="doc-form-grid">
                <div class="doc-filter-group">
                    <label class="doc-filter-label">Başlama tarixi *</label>
                    <input type="date" name="start_date" id="docStartDate" value="{{ now()->toDateString() }}" class="doc-input" required>
                </div>

                @if(in_array($activeType, ['vacation', 'leave'], true))
                    <div class="doc-filter-group" id="docEndDateWrap">
                        <label class="doc-filter-label">Bitmə tarixi</label>
                        <input type="date" name="end_date" id="docEndDate" value="{{ now()->toDateString() }}" class="doc-input">
                    </div>
                @else
                    <div class="doc-filter-group">
                        <label class="doc-filter-label">Başlıq (istəyə bağlı)</label>
                        <input type="text" name="title" class="doc-input" placeholder="Məs: Filial dəyişikliyi">
                    </div>
                @endif
            </div>

            @if($activeType === 'vacation')
                <div id="vacationBalanceHint" style="display:none;font-size:12px;font-weight:600;padding:8px 11px;border-radius:8px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;"></div>
            @endif

            @if($activeType === 'leave')
                <div class="doc-filter-group" id="docHoursWrap" style="display:none;">
                    <label class="doc-filter-label">Saat sayı (saatlıq icazə üçün)</label>
                    <input type="number" name="hours_count" step="0.5" min="0.5" max="24" class="doc-input" placeholder="Məs: 2">
                </div>
            @endif

            <div class="doc-filter-group">
                <label class="doc-filter-label">Səbəb / İzahat mətni</label>
                <textarea name="description" rows="3" class="doc-input" placeholder="Ətraflı qeyd yazın..."></textarea>
            </div>

            <div class="doc-filter-group">
                <label class="doc-filter-label">Əlavə Fayl / Şəkil (PDF, JPG, PNG — max 5MB)</label>
                <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="doc-input">
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
                <button type="button" class="doc-btn" id="cancelNewDocBtn">Ləğv et</button>
                <button type="submit" class="doc-btn doc-btn-primary" id="saveNewDocBtn">Yadda saxla</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('newDocModal');
    const openBtn = document.getElementById('openNewDocBtn');
    const closeBtn = document.getElementById('closeNewDocBtn');
    const cancelBtn = document.getElementById('cancelNewDocBtn');

    if (openBtn && modal) {
        openBtn.addEventListener('click', () => modal.classList.add('open'));
    }
    [closeBtn, cancelBtn].forEach(b => {
        if (b && modal) b.addEventListener('click', () => modal.classList.remove('open'));
    });
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.remove('open');
        });
    }

    // Saatlıq icazə seçildikdə saat inputunu göstər
    const subTypeSelect = document.getElementById('docSubTypeSelect');
    const hoursWrap = document.getElementById('docHoursWrap');
    if (subTypeSelect && hoursWrap) {
        const toggleHours = () => {
            hoursWrap.style.display = subTypeSelect.value === 'hourly_leave' ? 'flex' : 'none';
        };
        subTypeSelect.addEventListener('change', toggleHours);
        toggleHours();
    }

    // Məzuniyyət yaradarkən qalıq illik gün sayına görə bitmə tarixini avtomatik məhdudlaşdır
    const activeDocType = @json($activeType);
    const vacationBalances = @json($vacationBalances);
    const empSelect = document.getElementById('docEmployeeSelect');
    const startInput = document.getElementById('docStartDate');
    const endInput = document.getElementById('docEndDate');
    const vacHint = document.getElementById('vacationBalanceHint');
    const saveBtn = document.getElementById('saveNewDocBtn');

    function addDaysToIso(isoStr, daysToAdd) {
        const parts = isoStr.split('-').map(Number);
        const dt = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2] + daysToAdd));
        const y = dt.getUTCFullYear();
        const m = String(dt.getUTCMonth() + 1).padStart(2, '0');
        const d = String(dt.getUTCDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function diffDaysInclusive(startIso, endIso) {
        if (!startIso || !endIso) return 1;
        const s = startIso.split('-').map(Number);
        const e = endIso.split('-').map(Number);
        const ms = Date.UTC(e[0], e[1] - 1, e[2]) - Date.UTC(s[0], s[1] - 1, s[2]);
        return Math.max(1, Math.floor(ms / 86400000) + 1);
    }

    function formatAzDate(isoStr) {
        const p = isoStr.split('-');
        return `${p[2]}.${p[1]}.${p[0]}`;
    }

    function syncVacationDateLimits() {
        if (!startInput || !endInput) return;

        const startVal = startInput.value;
        if (startVal) {
            endInput.min = startVal;
            if (!endInput.value || endInput.value < startVal) {
                endInput.value = startVal;
            }
        }

        if (activeDocType !== 'vacation' || !subTypeSelect || !vacHint) return;

        const isPaidAnnual = subTypeSelect.value === 'annual_vacation';
        const empId = empSelect ? empSelect.value : '';
        const bal = empId ? vacationBalances[empId] : null;

        if (!isPaidAnnual || !bal) {
            endInput.removeAttribute('max');
            endInput.disabled = false;
            if (saveBtn) saveBtn.disabled = false;
            vacHint.style.display = 'none';
            return;
        }

        const remaining = Number(bal.remaining || 0);
        vacHint.style.display = 'block';

        if (remaining <= 0) {
            endInput.disabled = true;
            if (saveBtn) saveBtn.disabled = true;
            vacHint.style.background = '#fef2f2';
            vacHint.style.borderColor = '#fecaca';
            vacHint.style.color = '#b91c1c';
            vacHint.textContent = `Bu işçinin ${bal.year}-ci il üzrə ödənişli məzuniyyət balansı bitib (0 / ${bal.limit} gün qalıb).`;
            return;
        }

        endInput.disabled = false;
        if (saveBtn) saveBtn.disabled = false;

        if (startVal) {
            const maxEnd = addDaysToIso(startVal, remaining - 1);
            endInput.max = maxEnd;
            if (endInput.value > maxEnd) {
                endInput.value = maxEnd;
            }
            const chosenDays = diffDaysInclusive(startVal, endInput.value);
            vacHint.style.background = '#f0fdf4';
            vacHint.style.borderColor = '#bbf7d0';
            vacHint.style.color = '#166534';
            vacHint.textContent = `Qalıq balans: ${remaining} / ${bal.limit} gün · Seçilən: ${chosenDays} gün (maksimum bitmə tarixi: ${formatAzDate(maxEnd)})`;
        }
    }

    if (startInput && endInput) {
        [empSelect, subTypeSelect, startInput, endInput].forEach(el => {
            if (el) el.addEventListener('change', syncVacationDateLimits);
        });
        syncVacationDateLimits();
    }

    // QR izahat / tez çıxma üçün 1 kliklə Üzrlü / Üzrsüz AJAX təsdiqi
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    document.querySelectorAll('[data-qr-review]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const logId = btn.dataset.qrReview;
            const status = btn.dataset.status;
            const box = document.querySelector(`[data-qr-review-box="${logId}"]`);
            try {
                const res = await fetch(`/hr/tabel/logs/${logId}/review`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ hr_review_status: status }),
                });
                if (res.ok && box) {
                    box.querySelectorAll('[data-qr-review]').forEach(b => {
                        b.classList.remove('is-approve', 'is-reject');
                    });
                    btn.classList.add(status === 'excused' ? 'is-approve' : 'is-reject');
                }
            } catch (e) {}
        });
    });
})();
</script>
@endpush
