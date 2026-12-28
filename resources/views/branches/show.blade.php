@extends('layouts.erp')

@section('title', $branch->name)
@section('page-title', $branch->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('branches.index') }}">Filiallar</a></li>
    <li class="breadcrumb-item active">{{ $branch->name }}</li>
@endsection

@section('content')
    @if(session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Yuxarı blok: Filialın Ümumi Məlumatı / Pasportu (TT §2.2) --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-lg-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <h4 class="mb-0 fw-bold">{{ $branch->name }}</h4>
                        <span class="badge {{ $branch->brand === 'portal_kids' ? 'bg-info text-dark' : 'bg-dark' }}">
                            {{ $branch->brand_label }}
                        </span>
                        <span class="badge {{ $branch->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                            {{ ucfirst($branch->status ?? 'active') }}
                        </span>
                    </div>

                    <div class="row g-2 small text-muted">
                        <div class="col-md-6">
                            <strong>Ünvan:</strong> {{ $branch->address ?: '—' }}
                            @if($branch->map_url)
                                · <a href="{{ $branch->map_url }}" target="_blank" rel="noopener">Xəritə</a>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <strong>Telefon:</strong> {{ $branch->phone ?: '—' }}
                        </div>
                        <div class="col-md-6">
                            <strong>İş saatları:</strong>
                            Həftəiçi {{ $branch->work_time_weekdays_start ?: '14:00' }}–{{ $branch->work_time_weekdays_end ?: '23:15' }} ·
                            İstirahət {{ $branch->work_time_weekend_start ?: '12:00' }}–{{ $branch->work_time_weekend_end ?: '23:15' }}
                            (Sərhəd: {{ $branch->shift_boundary_time ?: '17:00' }})
                        </div>
                        <div class="col-md-6">
                            <strong>Sahə / Açılış:</strong>
                            {{ $branch->area_sqm ? $branch->area_sqm . ' m²' : '—' }} ·
                            {{ $branch->opened_at ? $branch->opened_at->format('d.m.Y') : '—' }}
                        </div>
                        <div class="col-md-4"><strong>Kurator:</strong> {{ $branch->curator?->full_name ?: '—' }}</div>
                        <div class="col-md-4"><strong>Admin:</strong> {{ $branch->branchAdmin?->full_name ?: '—' }}</div>
                        <div class="col-md-4"><strong>HR:</strong> {{ $branch->hrUser?->name ?: '—' }}</div>
                    </div>
                </div>

                <div class="col-12 col-lg-4 d-flex flex-wrap justify-content-lg-end gap-2">
                    @if($branch->qr_token)
                        <a href="{{ route('attendance.qr.print', $branch->qr_token) }}" target="_blank" class="btn btn-outline-dark btn-sm">
                            Filialın QR kodu
                        </a>
                    @endif

                    @if($canManagePassport)
                        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('passportEditBox').classList.toggle('d-none')">
                            Pasportu redaktə et
                        </button>
                    @endif
                </div>
            </div>

            @if($canManagePassport)
                <div id="passportEditBox" class="d-none mt-4 pt-3 border-top">
                    <form method="POST" action="{{ route('branches.passport.update', $branch) }}" class="row g-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tab" value="{{ $activeTab }}">

                        <div class="col-md-3">
                            <label class="form-label small">Brend</label>
                            <select name="brand" class="form-select form-select-sm">
                                <option value="portal_games" {{ $branch->brand === 'portal_games' ? 'selected' : '' }}>Portal Games</option>
                                <option value="portal_kids" {{ $branch->brand === 'portal_kids' ? 'selected' : '' }}>Portal Kids</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="active" {{ $branch->status === 'active' ? 'selected' : '' }}>Aktiv</option>
                                <option value="repair" {{ $branch->status === 'repair' ? 'selected' : '' }}>Təmirdədir</option>
                                <option value="closed" {{ $branch->status === 'closed' ? 'selected' : '' }}>Bağlıdır</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Sahə (m²)</label>
                            <input type="number" step="0.01" name="area_sqm" value="{{ $branch->area_sqm }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Açılış tarixi</label>
                            <input type="date" name="opened_at" value="{{ $branch->opened_at?->format('Y-m-d') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Növbə sərhədi</label>
                            <input type="time" name="shift_boundary_time" value="{{ $branch->shift_boundary_time ?: '17:00' }}" class="form-control form-control-sm" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small">Ünvan</label>
                            <input type="text" name="address" value="{{ $branch->address }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Telefon</label>
                            <input type="text" name="phone" value="{{ $branch->phone }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Xəritə linki</label>
                            <input type="text" name="map_url" value="{{ $branch->map_url }}" class="form-control form-control-sm">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small">Kurator</label>
                            <select name="curator_employee_id" class="form-select form-select-sm">
                                <option value="">— Seçilməyib —</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" {{ (int)$branch->curator_employee_id === (int)$emp->id ? 'selected' : '' }}>{{ $emp->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Filial admini</label>
                            <select name="admin_employee_id" class="form-select form-select-sm">
                                <option value="">— Seçilməyib —</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" {{ (int)$branch->admin_employee_id === (int)$emp->id ? 'selected' : '' }}>{{ $emp->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">HR</label>
                            <select name="hr_user_id" class="form-select form-select-sm">
                                <option value="">— Seçilməyib —</option>
                                @foreach($hrUsers as $hr)
                                    <option value="{{ $hr->id }}" {{ (int)$branch->hr_user_id === (int)$hr->id ? 'selected' : '' }}>{{ $hr->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-success btn-sm">Yadda saxla</button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    {{-- Rola görə 6 Tab (TT §2.2) --}}
    <ul class="nav nav-tabs mb-3" role="tablist">
        @foreach($visibleTabs as $tabKey => $tabLabel)
            <li class="nav-item" role="presentation">
                <a
                    href="{{ route('branches.show', ['branch' => $branch->id, 'tab' => $tabKey]) }}"
                    class="nav-link {{ $activeTab === $tabKey ? 'active fw-semibold' : '' }}"
                >
                    {{ $tabLabel }}
                </a>
            </li>
        @endforeach
    </ul>

    {{-- Aktiv Tab Məzmunu (Addım 1.6, 1.8, Mərhələ 2–4-də doldurulacaq) --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @if($activeTab === 'games')
                <h5 class="mb-2">{{ __('erp.branch_tabs.games') }}</h5>
                <p class="text-muted mb-0">Bu bölmə Addım 1.6-da `portal.land` oyun kataloqu, `+N` əlavə aktyorlar və nasazlıq/təmir jurnalı ilə doldurulacaq.</p>
            @elseif($activeTab === 'structure')
                <h5 class="mb-2">{{ __('erp.branch_tabs.structure') }}</h5>
                <p class="text-muted mb-0">Bu bölmə Addım 1.8-də oyun sayına görə avtomatik qurulan canlı 1-ci və 2-ci növbə sxemi ilə doldurulacaq.</p>
            @elseif($activeTab === 'schedule')
                <h5 class="mb-2">{{ __('erp.branch_tabs.schedule') }}</h5>
                <p class="text-muted mb-0">Bu bölmə Mərhələ 2 (Addım 2.2) həftəlik/aylıq qrafik modulu ilə doldurulacaq.</p>
            @elseif($activeTab === 'tabel')
                <h5 class="mb-2">{{ __('erp.branch_tabs.tabel') }}</h5>
                <p class="text-muted mb-0">
                    Mövcud tabelə keçid: <a href="{{ route('tabel.index', ['branch_id' => $branch->id]) }}">Tabeli aç</a>
                </p>
            @elseif($activeTab === 'payroll')
                <h5 class="mb-2">{{ __('erp.branch_tabs.payroll') }}</h5>
                <p class="text-muted mb-0">Bu bölmə Mərhələ 3-də əməkhaqqı (1–31) və bonus (15–14) hesablamaları ilə doldurulacaq.</p>
            @elseif($activeTab === 'requests')
                <h5 class="mb-2">{{ __('erp.branch_tabs.requests') }}</h5>
                <p class="text-muted mb-0">
                    Mövcud HR sənədlərinə keçid: <a href="{{ route('hr-documents.index') }}">Ərizələr və İzahatlar</a>
                </p>
            @endif
        </div>
    </div>
@endsection
