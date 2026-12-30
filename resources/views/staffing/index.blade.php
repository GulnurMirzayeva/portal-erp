@extends('layouts.erp')

@section('title', 'Ştat cədvəli — Portal ERP')
@section('page-title', 'ŞTAT CƏDVƏLİ')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ERP</a></li>
    <li class="breadcrumb-item"><a href="{{ route('branches.index') }}">Filiallar</a></li>
    <li class="breadcrumb-item active">Ştat cədvəli</li>
@endsection

@push('css')
<style>
    .sf-wrap { padding-bottom: 44px; width: 100%; }

    .sf-top-bar {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px;
        padding: 20px 24px; margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        display: flex; align-items: center; gap: 14px;
    }
    .sf-top-icon {
        width: 48px; height: 48px; border-radius: 14px;
        background: #ecfdf5; color: #059669; border: 1.5px solid #a7f3d0;
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .sf-top-title { font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 3px 0; }
    .sf-top-desc { font-size: 13px; color: #64748b; margin: 0; }

    .sf-alert-success {
        background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 14px;
        padding: 13px 18px; margin-bottom: 18px; color: #065f46; font-size: 13.5px; font-weight: 600;
    }
    .sf-alert-danger {
        background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 14px;
        padding: 13px 18px; margin-bottom: 18px; color: #991b1b; font-size: 13px;
    }

    .sf-grid { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); gap: 20px; align-items: start; margin-bottom: 20px; }
    @media (max-width: 980px) { .sf-grid { grid-template-columns: 1fr; } }

    .sf-card {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px;
        overflow: hidden; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    }
    .sf-card-head { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; background: #fafcfb; }
    .sf-card-head h4 { font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 2px 0; }
    .sf-card-head p { font-size: 12px; color: #64748b; margin: 0; }

    .sf-table-wrap { overflow-x: auto; }
    .sf-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .sf-table th {
        text-align: left; padding: 11px 16px; background: #f8fafc;
        border-bottom: 1px solid #e2e8f0; font-size: 11.5px; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;
    }
    .sf-table td { padding: 11px 16px; border-bottom: 1px solid #f1f5f9; color: #0f172a; }
    .sf-table tr:last-child td { border-bottom: none; }
    .sf-table tbody tr:hover { background: #f8fafc; }

    .sf-num-badge {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 28px; height: 26px; padding: 0 8px; border-radius: 8px;
        background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-weight: 800; font-size: 12.5px;
    }

    .sf-form-body { padding: 18px 20px; }
    .sf-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .sf-form-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-top: 12px; }
    .sf-label { display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 5px; }
    .sf-input {
        width: 100%; height: 40px; border: 1.5px solid #e2e8f0; border-radius: 10px;
        background: #f8fafc; font-size: 13px; color: #0f172a; padding: 0 12px; outline: none;
    }
    .sf-input:focus { border-color: #107c41; background: #ffffff; box-shadow: 0 0 0 3px rgba(16, 124, 65, 0.1); }
    .sf-btn-primary {
        display: inline-flex; align-items: center; justify-content: center;
        height: 40px; padding: 0 20px; border-radius: 11px; border: 1.5px solid #0d6334;
        background: #107c41; color: #ffffff; font-size: 13px; font-weight: 700; cursor: pointer;
        box-shadow: 0 4px 12px rgba(16, 124, 65, 0.2); transition: all 0.16s;
    }
    .sf-btn-primary:hover { background: #0b5e30; transform: translateY(-1px); }
    .sf-btn-edit {
        display: inline-flex; align-items: center; justify-content: center;
        height: 30px; padding: 0 11px; border-radius: 8px;
        border: 1px solid #cbd5e1; background: #ffffff; color: #334155;
        font-size: 12px; font-weight: 700; cursor: pointer; transition: all 0.15s;
    }
    .sf-btn-edit:hover { border-color: #107c41; color: #107c41; background: #ecfdf5; }
    .sf-btn-del {
        display: inline-flex; align-items: center; justify-content: center;
        height: 28px; padding: 0 10px; border-radius: 8px;
        border: 1px solid #fecaca; background: #fef2f2; color: #b91c1c;
        font-size: 11.5px; font-weight: 700; cursor: pointer; transition: all 0.15s;
    }
    .sf-btn-del:hover { background: #fee2e2; }
    .sf-highlight { box-shadow: 0 0 0 3px rgba(16, 124, 65, 0.25) !important; border-color: #107c41 !important; }
</style>
@endpush

@section('content')
<div class="sf-wrap">
    @if(session('success'))
        <div class="sf-alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="sf-alert-danger">
            @foreach($errors->all() as $error)
                <div>• {{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="sf-top-bar">
        <div class="sf-top-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                <line x1="3" y1="9" x2="21" y2="9"></line>
                <line x1="9" y1="21" x2="9" y2="9"></line>
            </svg>
        </div>
        <div>
            <h2 class="sf-top-title">Ştat Cədvəli</h2>
            <p class="sf-top-desc">Növbədəki aktyorlar = cədvəldəki say + işləyən oyunların əlavə aktyorlarının (+N) cəmi. Admin işçilərin sırasındandır.</p>
        </div>
    </div>

    <div class="sf-grid">
        <div class="sf-card">
            <div class="sf-card-head">
                <h4>Cari qüvvədə olan cədvəl (1 növbə üçün)</h4>
                <p>İstənilən sətri «Redaktə et» düyməsi ilə yeni tarixdən qüvvəyə minəcək şəkildə dəyişə bilərsiniz</p>
            </div>
            <div class="sf-table-wrap">
                <table class="sf-table">
                    <thead>
                        <tr>
                            <th>Filialda oyun</th>
                            <th>Aktyor</th>
                            <th>Resepşn</th>
                            <th>Admin</th>
                            <th>Gün ərzində cəmi</th>
                            <th>Qüvvədədir</th>
                            @can('staffing.manage')
                                <th style="text-align: right;">Əməliyyat</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($currentTable as $row)
                            <tr>
                                <td><span class="sf-num-badge">{{ $row['games_count'] }}</span></td>
                                <td style="font-weight: 700;">{{ $row['base_actors'] }}</td>
                                <td style="font-weight: 700;">{{ $row['receptionists_per_shift'] }}</td>
                                <td>{{ $row['admins_per_branch'] }}</td>
                                <td style="font-weight: 800; color: #107c41;">{{ $row['daily_total'] }}</td>
                                <td style="color: #64748b; font-size: 12px;">{{ $row['effective_from'] ?: 'Standart' }}</td>
                                @can('staffing.manage')
                                    <td style="text-align: right;">
                                        <button
                                            type="button"
                                            class="sf-btn-edit"
                                            onclick="fillStaffingForm({{ $row['games_count'] }}, {{ $row['base_actors'] }}, {{ $row['receptionists_per_shift'] }}, {{ $row['admins_per_branch'] }})"
                                        >
                                            Redaktə et
                                        </button>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @can('staffing.manage')
        <div class="sf-card" id="staffingFormCard">
            <div class="sf-card-head">
                <h4 id="staffingFormTitle">Yeni qayda / versiya əlavə et</h4>
                <p>Dəyişiklik seçilən tarixdən qüvvəyə minir, keçmiş günləri dəyişmir</p>
            </div>
            <div class="sf-form-body">
                <form method="POST" action="{{ route('staffing.store') }}">
                    @csrf
                    <div class="sf-form-grid">
                        <div>
                            <label class="sf-label">Filialda oyun sayı</label>
                            <input type="number" min="1" max="50" id="sf_games_count" name="games_count" value="{{ old('games_count', 9) }}" class="sf-input" required>
                        </div>
                        <div>
                            <label class="sf-label">Qüvvəyə minmə tarixi</label>
                            <input type="date" id="sf_effective_from" name="effective_from" value="{{ old('effective_from', now()->toDateString()) }}" class="sf-input" required>
                        </div>
                    </div>

                    <div class="sf-form-grid-3">
                        <div>
                            <label class="sf-label">Aktyor (1 növbə)</label>
                            <input type="number" min="0" max="50" id="sf_actors" name="actors_per_shift" value="{{ old('actors_per_shift', 5) }}" class="sf-input" required>
                        </div>
                        <div>
                            <label class="sf-label">Resepşn (1 növbə)</label>
                            <input type="number" min="0" max="20" id="sf_receptionists" name="receptionists_per_shift" value="{{ old('receptionists_per_shift', 2) }}" class="sf-input" required>
                        </div>
                        <div>
                            <label class="sf-label">Admin</label>
                            <input type="number" min="1" max="5" id="sf_admins" name="admins_per_branch" value="{{ old('admins_per_branch', 1) }}" class="sf-input">
                        </div>
                    </div>

                    <div style="margin-top: 12px;">
                        <label class="sf-label">Qeyd (səbəb)</label>
                        <input type="text" id="sf_note" name="note" value="{{ old('note') }}" class="sf-input" placeholder="Məs: 9 oyunlu yeni filial üçün">
                    </div>

                    <div style="margin-top: 16px;">
                        <button type="submit" class="sf-btn-primary">Yadda saxla</button>
                    </div>
                </form>
            </div>
        </div>
        @endcan
    </div>

    @if($history->isNotEmpty())
        <div class="sf-card">
            <div class="sf-card-head">
                <h4>Versiya tarixçəsi</h4>
                <p>Bütün tarixi dəyişikliklər saxlanır</p>
            </div>
            <div class="sf-table-wrap">
                <table class="sf-table">
                    <thead>
                        <tr>
                            <th>Qüvvəyə minmə</th>
                            <th>Oyun</th>
                            <th>Aktyor</th>
                            <th>Resepşn</th>
                            <th>Kim əlavə edib</th>
                            <th>Qeyd</th>
                            @can('staffing.manage')
                                <th style="text-align: right;">Sil</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($history as $h)
                            <tr>
                                <td style="font-weight: 600;">{{ $h->effective_from?->format('d.m.Y') }}</td>
                                <td><span class="sf-num-badge">{{ $h->games_count }}</span></td>
                                <td style="font-weight: 700;">{{ $h->actors_per_shift }}</td>
                                <td style="font-weight: 700;">{{ $h->receptionists_per_shift }}</td>
                                <td>{{ $h->createdBy?->name ?: 'Sistem' }}</td>
                                <td style="color: #64748b;">{{ $h->note ?: '—' }}</td>
                                @can('staffing.manage')
                                    <td style="text-align: right;">
                                        <form method="POST" action="{{ route('staffing.destroy', $h) }}" onsubmit="return confirm('Bu versiyanı silmək istədiyinizə əminsiniz?');" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="sf-btn-del">Sil</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
    function fillStaffingForm(gamesCount, actors, receptionists, admins) {
        document.getElementById('sf_games_count').value = gamesCount;
        document.getElementById('sf_actors').value = actors;
        document.getElementById('sf_receptionists').value = receptionists;
        document.getElementById('sf_admins').value = admins;
        document.getElementById('staffingFormTitle').textContent = gamesCount + ' oyun üçün yeni versiya (redaktə)';

        const card = document.getElementById('staffingFormCard');
        card.classList.add('sf-highlight');
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        document.getElementById('sf_actors').focus();
        setTimeout(() => card.classList.remove('sf-highlight'), 1400);
    }
</script>
@endpush
@endsection
