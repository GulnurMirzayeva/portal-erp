@extends('layouts.erp')

@section('title', 'HR Aylıq Ştat Cədvəli — Portal ERP')
@section('page-title', 'HR AYLIQ ŞTAT CƏDVƏLİ')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ERP</a></li>
    <li class="breadcrumb-item"><a href="javascript:void(0);">HR / İşçilər</a></li>
    <li class="breadcrumb-item active">Aylıq Ştat Cədvəli</li>
@endsection

@push('css')
<style>
    .hs-wrap { padding-bottom: 44px; width: 100%; }

    .hs-top-bar {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px;
        padding: 20px 24px; margin-bottom: 18px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
    }
    .hs-top-left { display: flex; align-items: center; gap: 14px; }
    .hs-top-icon {
        width: 48px; height: 48px; border-radius: 14px;
        background: #ecfdf5; color: #059669; border: 1.5px solid #a7f3d0;
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .hs-top-title { font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 3px 0; }
    .hs-top-desc { font-size: 13px; color: #64748b; margin: 0; }

    .hs-controls { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .hs-select {
        height: 40px; padding: 0 12px; border: 1.5px solid #e2e8f0; border-radius: 10px;
        background: #f8fafc; font-size: 13px; font-weight: 600; color: #0f172a; outline: none;
    }
    .hs-select:focus { border-color: #107c41; background: #ffffff; }

    .hs-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        height: 40px; padding: 0 16px; border-radius: 11px; font-size: 13px; font-weight: 700;
        cursor: pointer; border: 1.5px solid transparent; text-decoration: none !important; white-space: nowrap;
        transition: all 0.16s ease;
    }
    .hs-btn-primary { background: #107c41; color: #ffffff !important; border-color: #0d6334; box-shadow: 0 4px 12px rgba(16, 124, 65, 0.2); }
    .hs-btn-primary:hover { background: #0b5e30; transform: translateY(-1px); }
    .hs-btn-outline { background: #ffffff; border-color: #cbd5e1; color: #334155 !important; }
    .hs-btn-outline:hover { background: #f8fafc; border-color: #94a3b8; }
    .hs-btn-sm { height: 30px; padding: 0 10px; font-size: 12px; border-radius: 8px; }

    .hs-alert-success {
        background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 14px;
        padding: 13px 18px; margin-bottom: 18px; color: #065f46; font-size: 13.5px; font-weight: 600;
    }

    /* 4 KPI Cards */
    .hs-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
    @media (max-width: 960px) { .hs-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .hs-kpi {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 18px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02);
    }
    .hs-kpi-label { font-size: 12px; font-weight: 600; color: #64748b; }
    .hs-kpi-val { font-size: 28px; font-weight: 800; color: #0f172a; line-height: 1.15; margin: 6px 0 3px; }
    .hs-kpi-val.green { color: #107c41; }
    .hs-kpi-val.red { color: #dc2626; }
    .hs-kpi-val.blue { color: #0284c7; }
    .hs-kpi-sub { font-size: 11.5px; color: #94a3b8; }

    /* Cards & Tables */
    .hs-card {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px;
        overflow: hidden; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    }
    .hs-card-head {
        padding: 16px 20px; border-bottom: 1px solid #e2e8f0; background: #fafcfb;
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .hs-card-head h4 { font-size: 15.5px; font-weight: 800; color: #0f172a; margin: 0 0 2px 0; }
    .hs-card-head p { font-size: 12px; color: #64748b; margin: 0; }

    .hs-table-wrap { overflow-x: auto; }
    .hs-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .hs-table th {
        text-align: left; padding: 11px 14px; background: #f8fafc;
        border-bottom: 1px solid #e2e8f0; font-size: 11.5px; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; white-space: nowrap;
    }
    .hs-table td { padding: 11px 14px; border-bottom: 1px solid #f1f5f9; color: #0f172a; vertical-align: middle; }
    .hs-table tbody tr:hover { background: #f8fafc; }
    .hs-table tfoot td { background: #f8fafc; font-weight: 800; border-top: 2px solid #e2e8f0; }

    .hs-pill { padding: 3px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
    .hs-pill-red { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .hs-pill-green { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .hs-pill-blue { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .hs-pill-gray { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

    .hs-progress { width: 90px; height: 7px; border-radius: 999px; background: #e2e8f0; overflow: hidden; display: inline-block; vertical-align: middle; margin-right: 6px; }
    .hs-progress-bar { height: 100%; border-radius: 999px; }

    .hs-inline-form { display: inline-flex; align-items: center; gap: 6px; }
    .hs-inline-input {
        width: 68px; height: 30px; padding: 0 8px; border: 1.5px solid #cbd5e1; border-radius: 8px;
        font-size: 13px; font-weight: 700; text-align: center; color: #0f172a; background: #ffffff;
    }
    .hs-inline-input:focus { border-color: #107c41; outline: none; }

    /* Annual Matrix Cells */
    .hs-mcell {
        display: block; padding: 6px 8px; border-radius: 9px; text-align: center;
        text-decoration: none !important; transition: all 0.15s; border: 1px solid transparent;
    }
    .hs-mcell:hover { border-color: #107c41; background: #f0fdf4; }
    .hs-mcell.is-selected { border-color: #107c41; background: #ecfdf5; box-shadow: 0 0 0 2px rgba(16, 124, 65, 0.15); }
    .hs-mcell-main { font-size: 12.5px; font-weight: 800; color: #0f172a; white-space: nowrap; }
    .hs-mcell-diff { font-size: 11px; font-weight: 700; margin-top: 2px; }
    .hs-mcell-diff.neg { color: #dc2626; }
    .hs-mcell-diff.ok { color: #059669; }
    .hs-mcell-diff.pos { color: #0284c7; }

    /* Modal */
    .hs-modal-backdrop {
        position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 2000;
        display: none; align-items: center; justify-content: center; padding: 16px;
    }
    .hs-modal-backdrop.open { display: flex; }
    .hs-modal {
        background: #ffffff; border-radius: 16px; width: 100%; max-width: 560px;
        max-height: 82vh; overflow: hidden; display: flex; flex-direction: column;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
    }
    .hs-modal-head { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
    .hs-modal-body { padding: 16px 20px; overflow-y: auto; }
    .hs-emp-row { display: flex; justify-content: space-between; align-items: center; padding: 9px 12px; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 8px; font-size: 13px; }
</style>
@endpush

@section('content')
<div class="hs-wrap">
    @if(session('success'))
        <div class="hs-alert-success">{{ session('success') }}</div>
    @endif

    {{-- Top Bar --}}
    <div class="hs-top-bar">
        <div class="hs-top-left">
            <div class="hs-top-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
            <div>
                <h2 class="hs-top-title">HR Aylıq Ştat və Vakansiya Cədvəli</h2>
                <p class="hs-top-desc">{{ $report['selected_month_name'] }} {{ $report['year'] }} — filiallar üzrə faktiki işçi, ümumi ştat və çatışmayan yerlər</p>
            </div>
        </div>

        <div class="hs-controls">
            <form method="GET" action="{{ route('hr-staffing.index') }}" class="hs-controls">
                <select name="year" class="hs-select" onchange="this.form.submit()">
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ $report['year'] === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>

                <select name="month" class="hs-select" onchange="this.form.submit()">
                    @foreach($report['month_names'] as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ $report['selected_month'] === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
            </form>

            <a href="{{ route('hr-staffing.export', ['year' => $report['year'], 'month' => $report['selected_month']]) }}" class="hs-btn hs-btn-primary">
                Excel ixrac
            </a>
        </div>
    </div>

    {{-- 4 KPI Kartı --}}
    <div class="hs-kpis">
        <div class="hs-kpi">
            <div class="hs-kpi-label">Ümumi ştat (Plan)</div>
            <div class="hs-kpi-val">{{ $report['kpi']['planned'] }}</div>
            <div class="hs-kpi-sub">{{ $report['selected_month_name'] }} {{ $report['year'] }} üzrə</div>
        </div>
        <div class="hs-kpi">
            <div class="hs-kpi-label">Faktiki ştat işçisi</div>
            <div class="hs-kpi-val green">{{ $report['kpi']['actual'] }}</div>
            <div class="hs-kpi-sub">+ {{ $report['kpi']['interns'] }} stajçı (ştatdan kənar)</div>
        </div>
        <div class="hs-kpi">
            <div class="hs-kpi-label">Çatışmayan (Vakansiya)</div>
            <div class="hs-kpi-val {{ $report['kpi']['missing'] > 0 ? 'red' : 'green' }}">
                {{ $report['kpi']['missing'] > 0 ? '-' . $report['kpi']['missing'] : '0' }}
            </div>
            <div class="hs-kpi-sub">Filiallar üzrə cəmi açıq yer</div>
        </div>
        <div class="hs-kpi">
            <div class="hs-kpi-label">Komplektləşmə %</div>
            <div class="hs-kpi-val blue">{{ $report['kpi']['fill_rate'] }}%</div>
            <div class="hs-kpi-sub">Faktiki / Ümumi ştat nisbəti</div>
        </div>
    </div>

    {{-- 1. Seçilmiş Ay üzrə Detallı Cədvəl --}}
    <div class="hs-card">
        <div class="hs-card-head">
            <div>
                <h4>{{ $report['selected_month_name'] }} {{ $report['year'] }} — Filiallar üzrə detal</h4>
                <p>Ümumi ştat default olaraq ştat cədvəlindən hesablanır; HR/Admin istənilən filial üçün əl ilə düzəliş edə bilər</p>
            </div>
        </div>
        <div class="hs-table-wrap">
            <table class="hs-table">
                <thead>
                    <tr>
                        <th>Filial</th>
                        <th>Ümumi ştat (Plan)</th>
                        <th>Faktiki işçi</th>
                        <th>Çatışmayan / Artıq</th>
                        <th>Stajçı</th>
                        <th>Doluluq</th>
                        <th style="text-align: right;">İşçilər</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['month_details'] as $idx => $item)
                        @php
                            $barColor = $item['fill_rate'] >= 100 ? '#107c41' : ($item['fill_rate'] >= 70 ? '#f59e0b' : '#ef4444');
                            $barWidth = min(100, $item['fill_rate']);
                        @endphp
                        <tr>
                            <td style="font-weight: 700;">
                                {{ $item['branch']->name }}
                                @if($item['is_custom'])
                                    <span class="hs-pill hs-pill-gray" style="margin-left: 6px; font-size: 10px;">Əl ilə</span>
                                @endif
                            </td>
                            <td>
                                @if($canEditPlan)
                                    <form method="POST" action="{{ route('hr-staffing.save-plan') }}" class="hs-inline-form">
                                        @csrf
                                        <input type="hidden" name="attendance_branch_id" value="{{ $item['branch']->id }}">
                                        <input type="hidden" name="year" value="{{ $report['year'] }}">
                                        <input type="hidden" name="month" value="{{ $report['selected_month'] }}">
                                        <input type="number" min="0" max="500" name="planned_headcount" value="{{ $item['planned'] }}" class="hs-inline-input">
                                        <button type="submit" class="hs-btn hs-btn-outline hs-btn-sm">Saxla</button>
                                    </form>
                                @else
                                    <strong>{{ $item['planned'] }}</strong>
                                @endif
                            </td>
                            <td style="font-weight: 800; font-size: 14px;">{{ $item['actual'] }}</td>
                            <td>
                                @if($item['diff'] < 0)
                                    <span class="hs-pill hs-pill-red">{{ $item['diff'] }} nəfər çatışmır</span>
                                @elseif($item['diff'] > 0)
                                    <span class="hs-pill hs-pill-blue">+{{ $item['diff'] }} nəfər artıq</span>
                                @else
                                    <span class="hs-pill hs-pill-green">Ştat tamdır</span>
                                @endif
                            </td>
                            <td>
                                <span class="hs-pill hs-pill-gray">{{ $item['interns'] }}</span>
                            </td>
                            <td>
                                <span class="hs-progress">
                                    <span class="hs-progress-bar" style="width: {{ $barWidth }}%; background: {{ $barColor }};"></span>
                                </span>
                                <strong>{{ $item['fill_rate'] }}%</strong>
                            </td>
                            <td style="text-align: right;">
                                <button type="button" class="hs-btn hs-btn-outline hs-btn-sm" onclick="openStaffModal({{ $idx }})">
                                    Siyahı ({{ $item['actual'] + $item['interns'] }})
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 28px; color: #94a3b8;">Aktiv filial tapılmadı.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(!empty($report['month_details']))
                    <tfoot>
                        <tr>
                            <td>CƏMİ</td>
                            <td>{{ $report['kpi']['planned'] }}</td>
                            <td>{{ $report['kpi']['actual'] }}</td>
                            <td>
                                @php $netDiff = $report['kpi']['actual'] - $report['kpi']['planned']; @endphp
                                @if($netDiff < 0)
                                    <span class="hs-pill hs-pill-red">{{ $netDiff }}</span>
                                @elseif($netDiff > 0)
                                    <span class="hs-pill hs-pill-blue">+{{ $netDiff }}</span>
                                @else
                                    <span class="hs-pill hs-pill-green">0</span>
                                @endif
                            </td>
                            <td>{{ $report['kpi']['interns'] }}</td>
                            <td>{{ $report['kpi']['fill_rate'] }}%</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- 2. İllik Aylar üzrə Matris (Yanvar – Dekabr) --}}
    <div class="hs-card">
        <div class="hs-card-head">
            <div>
                <h4>{{ $report['year'] }} — İllik Aylar üzrə Matris (Faktiki / Ümumi ştat)</h4>
                <p>İstənilən ayın xanasına klikləyərək yuxarıda həmin ayın detallı siyahısını aça bilərsiniz</p>
            </div>
        </div>
        <div class="hs-table-wrap">
            <table class="hs-table">
                <thead>
                    <tr>
                        <th>Filial</th>
                        @foreach($report['month_short_names'] as $mNum => $mShort)
                            <th style="text-align: center; {{ $report['selected_month'] === $mNum ? 'color: #107c41;' : '' }}">
                                {{ $mShort }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($report['matrix_rows'] as $row)
                        <tr>
                            <td style="font-weight: 700; white-space: nowrap;">{{ $row['branch']->name }}</td>
                            @for($m = 1; $m <= 12; $m++)
                                @php $c = $row['months'][$m]; @endphp
                                <td style="padding: 6px;">
                                    <a href="{{ route('hr-staffing.index', ['year' => $report['year'], 'month' => $m]) }}"
                                       class="hs-mcell {{ $report['selected_month'] === $m ? 'is-selected' : '' }}">
                                        <div class="hs-mcell-main">{{ $c['actual'] }} / {{ $c['planned'] }}</div>
                                        @if($c['diff'] < 0)
                                            <div class="hs-mcell-diff neg">{{ $c['diff'] }}</div>
                                        @elseif($c['diff'] > 0)
                                            <div class="hs-mcell-diff pos">+{{ $c['diff'] }}</div>
                                        @else
                                            <div class="hs-mcell-diff ok">Tam</div>
                                        @endif
                                    </a>
                                </td>
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
                @if(!empty($report['matrix_rows']))
                    <tfoot>
                        <tr>
                            <td>CƏMİ</td>
                            @for($m = 1; $m <= 12; $m++)
                                @php $t = $report['monthly_totals'][$m]; @endphp
                                <td style="text-align: center; font-size: 12px;">
                                    <div>{{ $t['actual'] }}/{{ $t['planned'] }}</div>
                                    <div style="font-size: 11px; color: {{ $t['diff'] < 0 ? '#dc2626' : '#059669' }};">
                                        {{ $t['diff'] > 0 ? '+' . $t['diff'] : $t['diff'] }}
                                    </div>
                                </td>
                            @endfor
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

{{-- İşçi Siyahısı Modalı --}}
<div class="hs-modal-backdrop" id="staffModal" onclick="if(event.target === this) closeStaffModal()">
    <div class="hs-modal">
        <div class="hs-modal-head">
            <h4 id="staffModalTitle" style="margin: 0; font-size: 16px; font-weight: 800; color: #0f172a;"></h4>
            <button type="button" class="hs-btn hs-btn-outline hs-btn-sm" onclick="closeStaffModal()">Bağla</button>
        </div>
        <div class="hs-modal-body" id="staffModalBody"></div>
    </div>
</div>

@push('scripts')
<script>
    const hrMonthDetails = @json($report['month_details']);

    function openStaffModal(index) {
        const item = hrMonthDetails[index];
        if (!item) return;

        document.getElementById('staffModalTitle').textContent =
            item.branch.name + ' — {{ $report['selected_month_name'] }} {{ $report['year'] }} (' + item.actual + '/' + item.planned + ')';

        let html = '<div style="font-size:12px;font-weight:700;color:#64748b;margin-bottom:8px;">ŞTAT İŞÇİLƏRİ (' + item.staff_list.length + ')</div>';
        if (item.staff_list.length === 0) {
            html += '<div style="color:#94a3b8;font-size:13px;margin-bottom:14px;">Bu ayda ştat işçisi qeydə alınmayıb.</div>';
        } else {
            item.staff_list.forEach(e => {
                html += `<div class="hs-emp-row">
                    <div><strong>${e.name}</strong><div style="font-size:11.5px;color:#64748b;">${e.role}${e.hire_date ? ' · Qəbul: ' + e.hire_date : ''}</div></div>
                    <span class="hs-pill hs-pill-green">${e.status_label}</span>
                </div>`;
            });
        }

        if (item.intern_list.length > 0) {
            html += '<div style="font-size:12px;font-weight:700;color:#64748b;margin:14px 0 8px;">STAJÇILAR — ŞTATDAN KƏNAR (' + item.intern_list.length + ')</div>';
            item.intern_list.forEach(e => {
                html += `<div class="hs-emp-row">
                    <div><strong>${e.name}</strong><div style="font-size:11.5px;color:#64748b;">${e.role}${e.hire_date ? ' · Qəbul: ' + e.hire_date : ''}</div></div>
                    <span class="hs-pill hs-pill-blue">Stajçı</span>
                </div>`;
            });
        }

        document.getElementById('staffModalBody').innerHTML = html;
        document.getElementById('staffModal').classList.add('open');
    }

    function closeStaffModal() {
        document.getElementById('staffModal').classList.remove('open');
    }
</script>
@endpush
@endsection
