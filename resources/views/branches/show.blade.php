@extends('layouts.erp')

@section('title', $branch->name . ' — Portal ERP')
@section('page-title', strtoupper($branch->name))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ERP</a></li>
    <li class="breadcrumb-item"><a href="{{ route('branches.index') }}">Filiallar</a></li>
    <li class="breadcrumb-item active">{{ $branch->name }}</li>
@endsection

@push('css')
<style>
    .bp-wrap { padding-bottom: 44px; width: 100%; }

    .bp-alert-success {
        background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 14px;
        padding: 13px 18px; margin-bottom: 18px; color: #065f46; font-size: 13.5px; font-weight: 600;
    }
    .bp-alert-danger {
        background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 14px;
        padding: 13px 18px; margin-bottom: 18px; color: #991b1b; font-size: 13px;
    }

    /* Passport Card */
    .bp-passport {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px;
        padding: 22px 24px; margin-bottom: 18px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    }
    .bp-passport-top {
        display: flex; align-items: flex-start; justify-content: space-between;
        gap: 20px; flex-wrap: wrap;
    }
    .bp-passport-main { display: flex; gap: 18px; align-items: flex-start; flex: 1; min-width: 280px; }
    .bp-thumb {
        width: 84px; height: 84px; border-radius: 16px; overflow: hidden; flex-shrink: 0;
        background: linear-gradient(135deg, #143826, #1e4d35);
        display: flex; align-items: center; justify-content: center; color: #ffffff; font-weight: 800; font-size: 24px;
        border: 1px solid #e2e8f0;
    }
    .bp-thumb img { width: 100%; height: 100%; object-fit: cover; }

    .bp-title-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; }
    .bp-title { font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; }
    .bp-pill { padding: 3px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; }
    .bp-pill-dark { background: #0f172a; color: #ffffff; }
    .bp-pill-kids { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
    .bp-pill-green { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .bp-pill-gray { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

    .bp-meta-grid {
        display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px 20px;
        font-size: 12.5px; color: #64748b;
    }
    @media (max-width: 900px) { .bp-meta-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) { .bp-meta-grid { grid-template-columns: 1fr; } }
    .bp-meta-item strong { color: #0f172a; font-weight: 600; }
    .bp-meta-item a { color: #107c41; font-weight: 600; text-decoration: none; }
    .bp-meta-item a:hover { text-decoration: underline; }

    .bp-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .bp-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        font-size: 13px; font-weight: 700; height: 38px; padding: 0 15px;
        border-radius: 10px; cursor: pointer; border: 1.5px solid transparent;
        transition: all 0.16s ease; text-decoration: none !important; white-space: nowrap;
    }
    .bp-btn-sm { height: 34px; padding: 0 12px; font-size: 12px; border-radius: 9px; }
    .bp-btn-primary { background: #107c41; color: #ffffff !important; border-color: #0d6334; box-shadow: 0 3px 10px rgba(16, 124, 65, 0.2); }
    .bp-btn-primary:hover { background: #0b5e30; transform: translateY(-1px); }
    .bp-btn-outline { background: #ffffff; border-color: #cbd5e1; color: #334155 !important; }
    .bp-btn-outline:hover { background: #f8fafc; border-color: #94a3b8; color: #0f172a !important; }
    .bp-btn-warn { background: #fffbeb; border-color: #fcd34d; color: #b45309 !important; }
    .bp-btn-warn:hover { background: #fef3c7; }

    /* Form Controls */
    .bp-edit-box { margin-top: 18px; padding-top: 18px; border-top: 1px solid #e2e8f0; }
    .bp-hidden { display: none !important; }
    .bp-form-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    @media (max-width: 960px) { .bp-form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) { .bp-form-grid { grid-template-columns: 1fr; } }
    .bp-col-2 { grid-column: span 2; }
    .bp-col-full { grid-column: 1 / -1; }
    @media (max-width: 560px) { .bp-col-2 { grid-column: span 1; } }

    .bp-label { display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 5px; }
    .bp-input, .bp-select, .bp-textarea {
        width: 100%; border: 1.5px solid #e2e8f0; border-radius: 10px;
        background: #f8fafc; font-size: 13px; color: #0f172a; padding: 8px 11px; outline: none;
        transition: border-color 0.15s, background 0.15s;
    }
    .bp-input:focus, .bp-select:focus, .bp-textarea:focus {
        border-color: #107c41; background: #ffffff; box-shadow: 0 0 0 3px rgba(16, 124, 65, 0.1);
    }

    /* Tabs (matches org-tabs) */
    .bp-tabs {
        display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;
        padding: 6px; margin-bottom: 18px;
    }
    .bp-tab {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 9px 16px; border-radius: 10px; font-size: 13px; font-weight: 700;
        color: #475569; text-decoration: none !important; transition: all 0.15s;
    }
    .bp-tab:hover { background: #f1f5f9; color: #0f172a; }
    .bp-tab.active { background: #107c41; color: #ffffff !important; box-shadow: 0 3px 8px rgba(16, 124, 65, 0.24); }

    /* Tab Content Card */
    .bp-panel {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px;
        padding: 22px 24px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    }
    .bp-placeholder {
        padding: 36px 20px; text-align: center; color: #64748b;
        background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 14px; font-size: 13.5px;
    }
    .bp-placeholder a { color: #107c41; font-weight: 700; text-decoration: none; }
</style>
@endpush

@section('content')
<div class="bp-wrap">
    @if(session('success'))
        <div class="bp-alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="bp-alert-danger">
            @foreach($errors->all() as $error)
                <div>• {{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- Yuxarı blok: Filial Pasportu (TT §2.2) --}}
    <div class="bp-passport">
        <div class="bp-passport-top">
            <div class="bp-passport-main">
                <div class="bp-thumb">
                    @if($branch->cover_image_url)
                        <img src="{{ $branch->cover_image_url }}" alt="{{ $branch->name }}">
                    @else
                        {{ mb_strtoupper(mb_substr($branch->name, 0, 1)) }}
                    @endif
                </div>

                <div style="flex: 1;">
                    <div class="bp-title-row">
                        <h2 class="bp-title">{{ $branch->name }}</h2>
                        <span class="bp-pill {{ $branch->brand === 'portal_kids' ? 'bp-pill-kids' : 'bp-pill-dark' }}">
                            {{ $branch->brand_label }}
                        </span>
                        <span class="bp-pill {{ $branch->status === 'active' ? 'bp-pill-green' : 'bp-pill-gray' }}">
                            {{ ucfirst($branch->status ?? 'active') }}
                        </span>
                    </div>

                    <div class="bp-meta-grid">
                        <div class="bp-meta-item">
                            Ünvan: <strong>{{ $branch->address ?: '—' }}</strong>
                            @if($branch->map_url)
                                · <a href="{{ $branch->map_url }}" target="_blank" rel="noopener">Xəritə</a>
                            @endif
                        </div>
                        <div class="bp-meta-item">Telefon: <strong>{{ $branch->phone ?: '—' }}</strong></div>
                        <div class="bp-meta-item">
                            Sahə / Açılış: <strong>{{ $branch->area_sqm ? $branch->area_sqm . ' m²' : '—' }}</strong> ·
                            <strong>{{ $branch->opened_at ? $branch->opened_at->format('d.m.Y') : '—' }}</strong>
                        </div>
                        <div class="bp-meta-item">
                            İş saatı: <strong>{{ $branch->work_time_weekdays_start ?: '14:00' }}–{{ $branch->work_time_weekdays_end ?: '23:15' }}</strong>
                            (Sərhəd: <strong>{{ $branch->shift_boundary_time ?: '17:00' }}</strong>)
                        </div>
                        <div class="bp-meta-item">Kurator: <strong>{{ $branch->curator?->full_name ?: '—' }}</strong></div>
                        <div class="bp-meta-item">Admin / HR: <strong>{{ $branch->branchAdmin?->full_name ?: '—' }}</strong> / <strong>{{ $branch->hrUser?->name ?: '—' }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="bp-actions">
                @if($branch->qr_token)
                    <a href="{{ route('attendance.qr.print', $branch->qr_token) }}" target="_blank" class="bp-btn bp-btn-outline">
                        Filialın QR kodu
                    </a>
                @endif

                @if($canManagePassport)
                    <button type="button" class="bp-btn bp-btn-primary" onclick="document.getElementById('passportEditBox').classList.toggle('bp-hidden')">
                        Pasportu redaktə et
                    </button>
                @endif
            </div>
        </div>

        @if($canManagePassport)
            <div id="passportEditBox" class="bp-edit-box bp-hidden">
                <form method="POST" action="{{ route('branches.passport.update', $branch) }}" class="bp-form-grid">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tab" value="{{ $activeTab }}">

                    <div>
                        <label class="bp-label">Brend</label>
                        <select name="brand" class="bp-select">
                            <option value="portal_games" {{ $branch->brand === 'portal_games' ? 'selected' : '' }}>Portal Games</option>
                            <option value="portal_kids" {{ $branch->brand === 'portal_kids' ? 'selected' : '' }}>Portal Kids</option>
                        </select>
                    </div>
                    <div>
                        <label class="bp-label">Status</label>
                        <select name="status" class="bp-select">
                            <option value="active" {{ $branch->status === 'active' ? 'selected' : '' }}>Aktiv</option>
                            <option value="repair" {{ $branch->status === 'repair' ? 'selected' : '' }}>Təmirdədir</option>
                            <option value="closed" {{ $branch->status === 'closed' ? 'selected' : '' }}>Bağlıdır</option>
                        </select>
                    </div>
                    <div>
                        <label class="bp-label">Sahə (m²)</label>
                        <input type="number" step="0.01" name="area_sqm" value="{{ $branch->area_sqm }}" class="bp-input">
                    </div>
                    <div>
                        <label class="bp-label">Açılış tarixi</label>
                        <input type="date" name="opened_at" value="{{ $branch->opened_at?->format('Y-m-d') }}" class="bp-input">
                    </div>

                    <div>
                        <label class="bp-label">Növbə sərhədi (1→2)</label>
                        <input type="time" name="shift_boundary_time" value="{{ $branch->shift_boundary_time ?: '17:00' }}" class="bp-input" required>
                    </div>
                    <div>
                        <label class="bp-label">Telefon</label>
                        <input type="text" name="phone" value="{{ $branch->phone }}" class="bp-input">
                    </div>
                    <div class="bp-col-2">
                        <label class="bp-label">Ünvan</label>
                        <input type="text" name="address" value="{{ $branch->address }}" class="bp-input">
                    </div>

                    <div class="bp-col-2">
                        <label class="bp-label">Xəritə linki</label>
                        <input type="text" name="map_url" value="{{ $branch->map_url }}" class="bp-input">
                    </div>
                    <div>
                        <label class="bp-label">Kurator</label>
                        <select name="curator_employee_id" class="bp-select">
                            <option value="">— Seçilməyib —</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" {{ (int)$branch->curator_employee_id === (int)$emp->id ? 'selected' : '' }}>{{ $emp->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="bp-label">Filial admini</label>
                        <select name="admin_employee_id" class="bp-select">
                            <option value="">— Seçilməyib —</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" {{ (int)$branch->admin_employee_id === (int)$emp->id ? 'selected' : '' }}>{{ $emp->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="bp-label">HR</label>
                        <select name="hr_user_id" class="bp-select">
                            <option value="">— Seçilməyib —</option>
                            @foreach($hrUsers as $hr)
                                <option value="{{ $hr->id }}" {{ (int)$branch->hr_user_id === (int)$hr->id ? 'selected' : '' }}>{{ $hr->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="bp-col-full" style="padding-top: 4px;">
                        <button type="submit" class="bp-btn bp-btn-primary">Yadda saxla</button>
                    </div>
                </form>
            </div>
        @endif
    </div>

    {{-- Rola görə 6 Tab (TT §2.2) --}}
    <div class="bp-tabs" role="tablist">
        @foreach($visibleTabs as $tabKey => $tabLabel)
            <a href="{{ route('branches.show', ['branch' => $branch->id, 'tab' => $tabKey]) }}"
               class="bp-tab {{ $activeTab === $tabKey ? 'active' : '' }}">
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    {{-- Aktiv Tab Məzmunu --}}
    <div class="bp-panel">
        @if($activeTab === 'games')
            @include('branches.partials.tab_games')
        @elseif($activeTab === 'structure')
            @include('branches.partials.tab_structure')
        @elseif($activeTab === 'schedule')
            <div class="bp-placeholder">
                <strong>{{ __('erp.branch_tabs.schedule') }}</strong> — Mərhələ 2 (Addım 2.2) həftəlik/aylıq qrafik modulu burada açılacaq.
            </div>
        @elseif($activeTab === 'tabel')
            <div class="bp-placeholder">
                <strong>{{ __('erp.branch_tabs.tabel') }}</strong> —
                <a href="{{ route('tabel.index', ['branch_id' => $branch->id]) }}">Bu filialın tabelini aç →</a>
            </div>
        @elseif($activeTab === 'payroll')
            <div class="bp-placeholder">
                <strong>{{ __('erp.branch_tabs.payroll') }}</strong> — Mərhələ 3-də əməkhaqqı (1–31) və bonus (15–14) hesablamaları burada açılacaq.
            </div>
        @elseif($activeTab === 'requests')
            <div class="bp-placeholder">
                <strong>{{ __('erp.branch_tabs.requests') }}</strong> —
                <a href="{{ route('hr-documents.index') }}">Ərizələr və İzahatlar bölməsini aç →</a>
            </div>
        @endif
    </div>
</div>
@endsection
