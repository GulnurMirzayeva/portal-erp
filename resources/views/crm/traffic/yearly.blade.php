@extends('layouts.erp')

@section('title', 'İllik Trafik Müqayisəsi — Portal ERP')
@section('page-title', 'İLLİK TRAFİK MÜQAYİSƏSİ')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ERP</a></li>
    <li class="breadcrumb-item"><a href="{{ route('crm.index') }}">CRM</a></li>
    <li class="breadcrumb-item"><a href="{{ route('crm.traffic.index') }}">Trafik və Sosial Media</a></li>
    <li class="breadcrumb-item active">İllik Müqayisə</li>
@endsection

@push('css')
<style>
    :root {
        --yearly-radius: 14px;
        --yearly-border: #e2e8f0;
        --yearly-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
        --yearly-hover-shadow: 0 8px 24px rgba(15, 23, 42, 0.09);
    }

    .yearly-wrapper {
        padding-bottom: 50px;
    }

    .yearly-toolbar {
        background: #ffffff;
        border: 1px solid var(--yearly-border);
        border-radius: var(--yearly-radius);
        padding: 14px 22px;
        box-shadow: var(--yearly-shadow);
        margin-bottom: 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }

    .yearly-pills {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .year-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        cursor: pointer;
        transition: all 0.18s ease;
        user-select: none;
    }

    .year-pill-btn .year-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
    }

    .year-pill-btn.active {
        background: #f8fafc;
        border-color: currentColor;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }

    .year-pill-btn:not(.active) {
        opacity: 0.45;
        filter: grayscale(70%);
    }

    .btn-back-daily {
        background: #f8fafc;
        color: #1e293b;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 8px 14px;
        font-weight: 600;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none;
        transition: all 0.18s;
    }

    .btn-back-daily:hover {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }

    .yearly-charts-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 28px;
    }

    @media (max-width: 1199.98px) {
        .yearly-charts-grid {
            grid-template-columns: 1fr;
        }
    }

    .yearly-chart-card {
        background: #ffffff;
        border: 1px solid var(--yearly-border);
        border-radius: var(--yearly-radius);
        padding: 18px 20px 14px;
        box-shadow: var(--yearly-shadow);
        transition: box-shadow 0.2s ease, transform 0.2s ease;
    }

    .yearly-chart-card:hover {
        box-shadow: var(--yearly-hover-shadow);
        transform: translateY(-2px);
    }

    .yearly-card-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 10px;
        padding-bottom: 10px;
        border-bottom: 1px dashed #e2e8f0;
        flex-wrap: wrap;
    }

    .yearly-card-title {
        font-size: 15.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }

    .yearly-totals-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 6px;
    }

    .yearly-total-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11.5px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 6px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #334155;
    }

    .yearly-total-chip .chip-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
    }

    .yearly-chart-box {
        min-height: 310px;
        width: 100%;
    }

    .ig-mode-switch {
        display: inline-flex;
        background: #f1f5f9;
        border-radius: 8px;
        padding: 3px;
        gap: 2px;
    }

    .ig-mode-btn {
        border: none;
        background: transparent;
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        padding: 4px 10px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.15s;
    }

    .ig-mode-btn.active {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.1);
    }

    /* Summary Table */
    .yearly-table-card {
        background: #ffffff;
        border: 1px solid var(--yearly-border);
        border-radius: var(--yearly-radius);
        box-shadow: var(--yearly-shadow);
        overflow: hidden;
    }

    .yearly-table-header {
        background: #f8fafc;
        border-bottom: 1px solid var(--yearly-border);
        padding: 14px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .metric-tab-group {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .metric-tab-btn {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        font-size: 12.5px;
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.15s;
    }

    .metric-tab-btn.active {
        background: #107c41;
        border-color: #107c41;
        color: #ffffff;
    }

    .yearly-summary-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .yearly-summary-table th {
        background: #f1f5f9;
        color: #334155;
        font-weight: 700;
        padding: 10px 14px;
        border-bottom: 2px solid #cbd5e1;
        border-right: 1px solid #e2e8f0;
        text-align: center;
    }

    .yearly-summary-table th:first-child {
        text-align: left;
    }

    .yearly-summary-table td {
        padding: 9px 14px;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #f1f5f9;
        text-align: center;
        font-variant-numeric: tabular-nums;
    }

    .yearly-summary-table td:first-child {
        text-align: left;
        font-weight: 600;
        color: #1e293b;
        background: #f8fafc;
    }

    .yearly-summary-table tbody tr:hover td {
        background-color: #f8fafc;
    }

    .yearly-summary-table tfoot td {
        background: #ecfdf5 !important;
        font-weight: 800;
        color: #065f46;
        border-top: 2px solid #107c41;
        padding: 11px 14px;
    }

    .val-pos { color: #059669; font-weight: 700; }
    .val-neg { color: #dc2626; font-weight: 700; }
    .val-empty { color: #cbd5e1; }
</style>
@endpush

@php
    $yearColorMap = [
        2022 => '#64748b',
        2023 => '#2563eb',
        2024 => '#f59e0b',
        2025 => '#ef4444',
        2026 => '#10b981',
        2027 => '#8b5cf6',
        2028 => '#ec4899',
        2029 => '#06b6d4',
    ];
    $fallbackPalette = ['#64748b', '#2563eb', '#f59e0b', '#ef4444', '#10b981', '#8b5cf6', '#ec4899', '#06b6d4'];
    $resolvedColors = [];
    foreach ($years as $idx => $y) {
        $resolvedColors[$y] = $yearColorMap[$y] ?? $fallbackPalette[$idx % count($fallbackPalette)];
    }

    $cards = [
        ['key' => 'calls', 'id' => 'chartYearlyCalls', 'title' => 'Zənglər (Calls)', 'signed' => false],
        ['key' => 'instagram_messages', 'id' => 'chartYearlyIgMsg', 'title' => 'İnstaqram Mesajları (Inst SMS)', 'signed' => false],
        ['key' => 'instagram_followers_net', 'id' => 'chartYearlyIgSubs', 'title' => 'İnstaqram İzləyiciləri (Подписки)', 'signed' => true, 'hasIgToggle' => true],
        ['key' => 'tiktok_followers_net', 'id' => 'chartYearlyTiktok', 'title' => 'TikTok İzləyiciləri (TikTok)', 'signed' => true],
        ['key' => 'website_users', 'id' => 'chartYearlyWebUsers', 'title' => 'Saytda Qeydiyyat (Site Users)', 'signed' => false],
        ['key' => 'website_visits', 'id' => 'chartYearlyWebVisits', 'title' => 'Sayta Daxilolmalar (Site Заходы)', 'signed' => false],
    ];
@endphp

@section('content')
<div class="yearly-wrapper">

    {{-- TOP CONTROL TOOLBAR --}}
    <div class="yearly-toolbar">
        <div>
            <div class="d-flex align-items-center gap-2 mb-2">
                <span style="width:10px;height:10px;border-radius:50%;background:#107c41;display:inline-block;"></span>
                <span class="fw-bold text-dark" style="font-size: 14px;">İllər üzrə müqayisə (filtr):</span>
            </div>
            <div class="yearly-pills" id="yearFilterPills">
                @foreach($years as $y)
                    <button type="button"
                            class="year-pill-btn active"
                            data-year="{{ $y }}"
                            style="color: {{ $resolvedColors[$y] }};"
                            onclick="toggleYear({{ $y }}, this)">
                        <span class="year-dot" style="background: {{ $resolvedColors[$y] }};"></span>
                        <span>{{ $y }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <a href="{{ route('crm.traffic.index') }}" class="btn-back-daily">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
            Gündəlik Cədvələ Keç
        </a>
    </div>

    {{-- 6 MULTI-YEAR COMPARISON CHARTS --}}
    <div class="yearly-charts-grid">
        @foreach($cards as $card)
            <div class="yearly-chart-card">
                <div class="yearly-card-header">
                    <div>
                        <h6 class="yearly-card-title">{{ $card['title'] }}</h6>
                        <div class="yearly-totals-strip" id="totals_{{ $card['key'] }}">
                            @foreach($years as $y)
                                @php $tot = $yearlyTotals[$card['key']][$y] ?? null; @endphp
                                @if($tot !== null)
                                    <span class="yearly-total-chip" data-year="{{ $y }}">
                                        <span class="chip-dot" style="background: {{ $resolvedColors[$y] }};"></span>
                                        <span>{{ $y }}:</span>
                                        <strong>{{ ($card['signed'] && $tot > 0 ? '+' : '') . number_format($tot) }}</strong>
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    @if(!empty($card['hasIgToggle']))
                        <div class="ig-mode-switch" title="Xalis artım (Приб.) və ya Yeni abunəçilər (Подп.)">
                            <button type="button" class="ig-mode-btn active" data-ig-mode="net" onclick="switchIgChartMode('net', this)">Xalis (Приб.)</button>
                            <button type="button" class="ig-mode-btn" data-ig-mode="new" onclick="switchIgChartMode('new', this)">Yeni (Подп.)</button>
                        </div>
                    @endif
                </div>
                <div id="{{ $card['id'] }}" class="yearly-chart-box"></div>
            </div>
        @endforeach
    </div>

    {{-- YEARLY SUMMARY TABLE (12 MONTHS x YEARS) --}}
    <div class="yearly-table-card">
        <div class="yearly-table-header">
            <div>
                <h6 class="mb-0 fw-bold text-dark">İllər üzrə Aylıq və Yekun Cəm Cədvəli</h6>
                <small class="text-muted">Seçilmiş göstərici üzrə bütün illərin aylıq cəmləri</small>
            </div>
            <div class="metric-tab-group" id="metricTabGroup">
                <button type="button" class="metric-tab-btn active" onclick="renderSummaryTable('calls', this)">Zənglər</button>
                <button type="button" class="metric-tab-btn" onclick="renderSummaryTable('instagram_messages', this)">IG Mesaj</button>
                <button type="button" class="metric-tab-btn" onclick="renderSummaryTable('instagram_followers_net', this)">IG Xalis</button>
                <button type="button" class="metric-tab-btn" onclick="renderSummaryTable('instagram_followers_new', this)">IG Yeni</button>
                <button type="button" class="metric-tab-btn" onclick="renderSummaryTable('tiktok_followers_net', this)">TikTok</button>
                <button type="button" class="metric-tab-btn" onclick="renderSummaryTable('website_users', this)">Sayt Qeydiyyat</button>
                <button type="button" class="metric-tab-btn" onclick="renderSummaryTable('website_visits', this)">Sayt Ziyarət</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="yearly-summary-table" id="yearlySummaryTable">
                <thead>
                    <tr>
                        <th style="min-width: 140px;">Ay</th>
                        @foreach($years as $y)
                            <th style="min-width: 110px;">
                                <span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:{{ $resolvedColors[$y] }};margin-right:5px;"></span>
                                {{ $y }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody id="yearlySummaryTbody"></tbody>
                <tfoot id="yearlySummaryTfoot"></tfoot>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<script>
const allYears = @json($years);
const monthsAz = @json($monthsAz);
const seriesByMetric = @json($seriesByMetric);
const yearlyTotals = @json($yearlyTotals);
const yearColors = @json($resolvedColors);

const activeYears = new Set(allYears);
let currentIgMode = 'net';
let currentTableMetric = 'calls';

const chartMeta = [
    { key: 'calls', elId: 'chartYearlyCalls', prefix: 'Zənglər' },
    { key: 'instagram_messages', elId: 'chartYearlyIgMsg', prefix: 'IG Mesaj' },
    { key: 'instagram_followers_net', elId: 'chartYearlyIgSubs', prefix: 'IG İzləyici', isIgSubs: true },
    { key: 'tiktok_followers_net', elId: 'chartYearlyTiktok', prefix: 'TikTok' },
    { key: 'website_users', elId: 'chartYearlyWebUsers', prefix: 'Qeydiyyat' },
    { key: 'website_visits', elId: 'chartYearlyWebVisits', prefix: 'Ziyarət' },
];

const chartInstances = {};

function buildSeriesForMetric(metricKey, prefix) {
    const selectedYears = allYears.filter(y => activeYears.has(y));
    return {
        series: selectedYears.map(y => ({
            name: `${prefix} ${y}`,
            data: seriesByMetric[metricKey][y] || Array(12).fill(null)
        })),
        colors: selectedYears.map(y => yearColors[y] || '#2563eb')
    };
}

function createYearlyChartOptions(metricKey, prefix) {
    const built = buildSeriesForMetric(metricKey, prefix);
    return {
        series: built.series,
        chart: {
            type: 'line',
            height: 310,
            toolbar: {
                show: true,
                tools: {
                    download: true,
                    selection: false,
                    zoom: false,
                    zoomin: false,
                    zoomout: false,
                    pan: false,
                    reset: false
                }
            },
            zoom: { enabled: false },
            fontFamily: 'Inter, sans-serif'
        },
        colors: built.colors,
        stroke: {
            curve: 'straight',
            width: 2.3
        },
        markers: {
            size: 3.5,
            strokeWidth: 1.5,
            strokeColors: '#ffffff',
            hover: { size: 6 }
        },
        dataLabels: {
            enabled: true,
            offsetY: -6,
            style: {
                fontSize: '10px',
                fontWeight: 700
            },
            background: {
                enabled: false
            },
            formatter: function (val) {
                if (val === null || val === undefined) return '';
                return Number(val).toLocaleString();
            }
        },
        xaxis: {
            categories: monthsAz,
            labels: {
                rotate: -30,
                style: {
                    fontSize: '11px',
                    colors: '#475569',
                    fontWeight: 500
                }
            },
            axisBorder: { color: '#cbd5e1' },
            axisTicks: { color: '#cbd5e1' }
        },
        yaxis: {
            labels: {
                style: {
                    fontSize: '11px',
                    colors: '#64748b'
                },
                formatter: function (val) {
                    if (val === null || val === undefined || isNaN(val)) return '';
                    return Math.round(val).toLocaleString();
                }
            }
        },
        grid: {
            borderColor: '#e2e8f0',
            strokeDashArray: 3
        },
        legend: {
            position: 'top',
            horizontalAlign: 'center',
            fontSize: '12px',
            fontWeight: 600,
            markers: { width: 10, height: 10, radius: 10 }
        },
        tooltip: {
            shared: true,
            intersect: false,
            y: {
                formatter: function (val) {
                    if (val === null || val === undefined) return '—';
                    return Number(val).toLocaleString();
                }
            }
        }
    };
}

// Render all 6 charts
chartMeta.forEach(meta => {
    const el = document.getElementById(meta.elId);
    if (!el) return;
    const chart = new ApexCharts(el, createYearlyChartOptions(meta.key, meta.prefix));
    chart.render();
    chartInstances[meta.elId] = chart;
});

function refreshAllCharts() {
    chartMeta.forEach(meta => {
        const effectiveKey = meta.isIgSubs
            ? (currentIgMode === 'new' ? 'instagram_followers_new' : 'instagram_followers_net')
            : meta.key;
        const effectivePrefix = meta.isIgSubs
            ? (currentIgMode === 'new' ? 'IG Yeni' : 'IG Xalis')
            : meta.prefix;

        const built = buildSeriesForMetric(effectiveKey, effectivePrefix);
        chartInstances[meta.elId].updateOptions({
            colors: built.colors
        }, false, false);
        chartInstances[meta.elId].updateSeries(built.series, true);
    });

    // Update visibility of year chips
    document.querySelectorAll('.yearly-total-chip').forEach(chip => {
        const y = parseInt(chip.getAttribute('data-year'), 10);
        chip.style.opacity = activeYears.has(y) ? '1' : '0.35';
    });
}

function toggleYear(year, btn) {
    if (activeYears.has(year)) {
        if (activeYears.size === 1) return; // keep at least 1 year visible
        activeYears.delete(year);
        btn.classList.remove('active');
    } else {
        activeYears.add(year);
        btn.classList.add('active');
    }
    refreshAllCharts();
}

function switchIgChartMode(mode, btn) {
    currentIgMode = mode;
    document.querySelectorAll('.ig-mode-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    // Update totals strip in IG Subscribers card
    const strip = document.getElementById('totals_instagram_followers_net');
    const metricKey = mode === 'new' ? 'instagram_followers_new' : 'instagram_followers_net';
    const isSigned = mode === 'net';
    if (strip) {
        strip.innerHTML = allYears.map(y => {
            const tot = yearlyTotals[metricKey][y];
            if (tot === null || tot === undefined) return '';
            const formatted = (isSigned && tot > 0 ? '+' : '') + Number(tot).toLocaleString();
            const op = activeYears.has(y) ? '1' : '0.35';
            return `<span class="yearly-total-chip" data-year="${y}" style="opacity:${op}">
                <span class="chip-dot" style="background:${yearColors[y]};"></span>
                <span>${y}:</span>
                <strong>${formatted}</strong>
            </span>`;
        }).join('');
    }

    refreshAllCharts();
}

function renderSummaryTable(metricKey, btn) {
    currentTableMetric = metricKey;
    if (btn) {
        document.querySelectorAll('#metricTabGroup .metric-tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
    }

    const isSigned = metricKey === 'instagram_followers_net' || metricKey === 'tiktok_followers_net';
    const tbody = document.getElementById('yearlySummaryTbody');
    const tfoot = document.getElementById('yearlySummaryTfoot');

    let bodyHtml = '';
    for (let m = 0; m < 12; m++) {
        bodyHtml += `<tr><td>${monthsAz[m]}</td>`;
        allYears.forEach(y => {
            const val = seriesByMetric[metricKey][y]?.[m];
            if (val === null || val === undefined) {
                bodyHtml += `<td class="val-empty">—</td>`;
            } else {
                const cls = isSigned ? (val > 0 ? 'val-pos' : (val < 0 ? 'val-neg' : '')) : '';
                const text = (isSigned && val > 0 ? '+' : '') + Number(val).toLocaleString();
                bodyHtml += `<td class="${cls}">${text}</td>`;
            }
        });
        bodyHtml += `</tr>`;
    }
    tbody.innerHTML = bodyHtml;

    let footHtml = `<tr><td>İLLİK CƏMİ</td>`;
    allYears.forEach(y => {
        const tot = yearlyTotals[metricKey][y];
        if (tot === null || tot === undefined) {
            footHtml += `<td>—</td>`;
        } else {
            const text = (isSigned && tot > 0 ? '+' : '') + Number(tot).toLocaleString();
            footHtml += `<td>${text}</td>`;
        }
    });
    footHtml += `</tr>`;
    tfoot.innerHTML = footHtml;
}

// Initial render of summary table
renderSummaryTable('calls', null);
</script>
@endpush
