@extends('layouts.erp')

@section('title', 'Rəqib Analizi — Portal ERP')
@section('page-title', 'RƏQİB ANALİZİ')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ERP</a></li>
    <li class="breadcrumb-item"><a href="{{ route('crm.index') }}">CRM</a></li>
    <li class="breadcrumb-item active">Rəqib Analizi</li>
@endsection

@push('css')
<style>
    .comp-wrapper {
        padding-bottom: 40px;
    }

    .comp-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px 18px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .comp-tabs {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
        gap: 4px;
    }

    .comp-tab-link {
        padding: 7px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        color: #475569;
        text-decoration: none;
        transition: all 0.15s;
    }

    .comp-tab-link.active {
        background: #107c41;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(16, 124, 65, 0.25);
    }

    .comp-tab-link:not(.active):hover {
        color: #0f172a;
        background: #e2e8f0;
    }

    /* Full Excel-style sheet container */
    .excel-sheet-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }

    .excel-sheet-scroll {
        overflow: auto;
        max-height: 76vh;
        position: relative;
    }

    .excel-sheet-table {
        border-collapse: separate;
        border-spacing: 0;
        width: max-content;
        min-width: 100%;
        font-size: 12.5px;
        color: #0f172a;
    }

    .excel-sheet-table th,
    .excel-sheet-table td {
        border-right: 1px solid #cbd5e1;
        border-bottom: 1px solid #cbd5e1;
        padding: 5px 8px;
        text-align: center;
        white-space: nowrap;
        background: #ffffff;
    }

    /* Sticky Header Rows */
    .excel-sheet-table thead tr:first-child th {
        position: sticky;
        top: 0;
        z-index: 20;
        background: #f8fafc;
        font-weight: 800;
        color: #0f172a;
        border-bottom: 1px solid #94a3b8;
        height: 32px;
    }

    .excel-sheet-table thead tr:nth-child(2) th {
        position: sticky;
        top: 32px;
        z-index: 20;
        background: #f1f5f9;
        font-weight: 700;
        font-size: 11.5px;
        color: #475569;
        border-bottom: 2px solid #94a3b8;
        height: 28px;
    }

    /* Sticky Left Columns */
    .sticky-col-1 {
        position: sticky;
        left: 0;
        z-index: 15;
        min-width: 155px;
        max-width: 170px;
        font-weight: 700;
        background: #ffffff !important;
        border-right: 1.5px solid #94a3b8 !important;
        white-space: normal !important;
    }

    .sticky-col-2 {
        position: sticky;
        left: 155px;
        z-index: 15;
        min-width: 145px;
        max-width: 165px;
        background: #ffffff !important;
        border-right: 1.5px solid #94a3b8 !important;
        text-align: left !important;
    }

    .sticky-col-3 {
        position: sticky;
        left: 300px;
        z-index: 15;
        min-width: 68px;
        background: #ffffff !important;
        border-right: 2px solid #94a3b8 !important;
    }

    .excel-sheet-table thead th.sticky-col-1,
    .excel-sheet-table thead th.sticky-col-2,
    .excel-sheet-table thead th.sticky-col-3 {
        z-index: 30 !important;
        background: #f1f5f9 !important;
    }

    /* Category Divider Row */
    .excel-cat-row td {
        background: #e2e8f0 !important;
        font-weight: 800;
        font-size: 13px;
        color: #0f172a;
        text-align: left !important;
        padding: 7px 14px !important;
        border-top: 2px solid #94a3b8;
        border-bottom: 1.5px solid #94a3b8;
    }

    /* Company group divider */
    .company-group-end td {
        border-bottom: 2px solid #64748b !important;
    }

    /* Month divider */
    .month-sep-right {
        border-right: 2px solid #94a3b8 !important;
    }

    /* Own brand row (Portal Games) */
    .own-company-row td {
        background: #ecfdf5 !important;
    }
    .own-company-row td.sticky-col-1,
    .own-company-row td.sticky-col-2,
    .own-company-row td.sticky-col-3 {
        background: #dcfce7 !important;
        color: #065f46;
    }

    /* Editable Cells */
    .comp-cell {
        min-width: 58px;
        cursor: text;
        transition: background-color 0.12s;
    }
    .comp-cell-promo {
        min-width: 72px;
        font-size: 11.5px;
        color: #475569;
    }
    .comp-cell-social {
        min-width: 74px;
    }
    .comp-cell:focus {
        outline: 2px solid #107c41;
        outline-offset: -2px;
        background: #f0fdf4 !important;
    }
    .comp-cell.saved-flash {
        background-color: #bbf7d0 !important;
    }

    /* Exact Excel highlight colors */
    .cell-color-red {
        background-color: #ef4444 !important;
        color: #ffffff !important;
        font-weight: 700;
    }
    .cell-color-yellow {
        background-color: #fde047 !important;
        color: #0f172a !important;
        font-weight: 700;
    }

    /* Context Menu for cell color */
    #cellColorMenu {
        position: fixed;
        display: none;
        z-index: 9999;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
        padding: 6px;
        min-width: 170px;
    }
    #cellColorMenu button {
        width: 100%;
        border: none;
        background: transparent;
        text-align: left;
        padding: 7px 10px;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: 600;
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
    }

    .row-del-btn {
        opacity: 0;
        border: none;
        background: transparent;
        color: #ef4444;
        padding: 0 3px;
        cursor: pointer;
        font-size: 12px;
        transition: opacity 0.15s;
    }
    tr:hover .row-del-btn {
        opacity: 1;
    }
</style>
@endpush

@section('content')
<div class="comp-wrapper">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- TOOLBAR --}}
    <div class="comp-toolbar">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            {{-- Sheet Tabs --}}
            <div class="comp-tabs">
                <a href="{{ route('crm.competitors.index', ['year' => $year, 'tab' => 'prices']) }}"
                   class="comp-tab-link {{ $tab === 'prices' ? 'active' : '' }}">
                    {{ $year }} Qiymətlər (Цены)
                </a>
                <a href="{{ route('crm.competitors.index', ['year' => $year, 'tab' => 'social']) }}"
                   class="comp-tab-link {{ $tab === 'social' ? 'active' : '' }}">
                    {{ $year }} Sosial Şəbəkələr (Соц. сети)
                </a>
            </div>

            {{-- Year Selector --}}
            <div class="d-flex align-items-center gap-2">
                <label class="mb-0 fw-semibold text-muted" style="font-size: 13px;">İl:</label>
                <select class="form-select form-select-sm fw-bold" style="width: 95px;"
                        onchange="location.href='{{ route('crm.competitors.index') }}?tab={{ $tab }}&year=' + this.value">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Quick Search --}}
            <input type="text" id="compSearchInput" class="form-control form-control-sm"
                   style="width: 210px;" placeholder="Şirkət və ya oyun axtar..."
                   oninput="filterCompetitorRows(this.value)">
        </div>

        <div class="d-flex align-items-center gap-2">
            @if($canEdit)
                <span class="text-muted d-none d-xl-inline" style="font-size: 11.5px;">
                    Sağ klik: xana rəngi (sarı/qırmızı)
                </span>
                @if($tab === 'prices')
                    <button type="button" class="btn btn-sm btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#addPriceItemModal">
                        + Yeni Şirkət / Oyun
                    </button>
                @else
                    <button type="button" class="btn btn-sm btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#addSocialCompanyModal">
                        + Yeni Şirkət (Sosial)
                    </button>
                @endif
            @endif
        </div>
    </div>

    {{-- TAB 1: PRICES (Цены) --}}
    @if($tab === 'prices')
        <div class="excel-sheet-card">
            <div class="excel-sheet-scroll">
                <table class="excel-sheet-table" id="competitorPricesTable">
                    <thead>
                        <tr>
                            <th rowspan="2" class="sticky-col-1">Şirkət adı</th>
                            <th rowspan="2" class="sticky-col-2">Oyunlar / Xidmət</th>
                            @foreach($monthsAz as $mNum => $mName)
                                <th colspan="3" class="month-sep-right">{{ $mName }}</th>
                            @endforeach
                        </tr>
                        <tr>
                            @foreach($monthsAz as $mNum => $mName)
                                <th>Həftəiçi</th>
                                <th>Həftəsonu</th>
                                <th class="month-sep-right">Aksiya</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($priceGroups as $category => $companies)
                            @if($category !== 'Kvestlər')
                                <tr class="excel-cat-row" data-cat-row="1">
                                    <td colspan="38">{{ $category }}</td>
                                </tr>
                            @endif

                            @foreach($companies as $comp)
                                @php $rowCount = count($comp['items']); @endphp
                                @foreach($comp['items'] as $idx => $entry)
                                    @php
                                        $item = $entry['model'];
                                        $isLast = ($idx === $rowCount - 1);
                                        $searchKey = mb_strtolower($comp['company_name'] . ' ' . ($item->item_name ?? '') . ' ' . $category);
                                    @endphp
                                    <tr data-search="{{ $searchKey }}"
                                        class="{{ $comp['is_own'] ? 'own-company-row' : '' }} {{ $isLast ? 'company-group-end' : '' }}">
                                        @if($idx === 0)
                                            <td rowspan="{{ $rowCount }}" class="sticky-col-1">
                                                {{ $comp['company_name'] }}
                                            </td>
                                        @endif
                                        <td class="sticky-col-2">
                                            <div class="d-flex align-items-center justify-content-between gap-1">
                                                <span>{{ $item->item_name ?? '—' }}</span>
                                                @if($canEdit)
                                                    <button type="button" class="row-del-btn" title="Sətri sil"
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
                                            @endphp
                                            <td class="comp-cell {{ $wdColor }}"
                                                contenteditable="{{ $canEdit ? 'true' : 'false' }}"
                                                data-type="price"
                                                data-item-id="{{ $item->id }}"
                                                data-month="{{ $mNum }}"
                                                data-field="weekday_price"
                                                data-color-field="weekday_color"
                                                onblur="savePriceCell(this)"
                                                oncontextmenu="openColorMenu(event, this)">{{ $p->weekday_price ?? '' }}</td>

                                            <td class="comp-cell {{ $weColor }}"
                                                contenteditable="{{ $canEdit ? 'true' : 'false' }}"
                                                data-type="price"
                                                data-item-id="{{ $item->id }}"
                                                data-month="{{ $mNum }}"
                                                data-field="weekend_price"
                                                data-color-field="weekend_color"
                                                onblur="savePriceCell(this)"
                                                oncontextmenu="openColorMenu(event, this)">{{ $p->weekend_price ?? '' }}</td>

                                            <td class="comp-cell comp-cell-promo month-sep-right {{ $prColor }}"
                                                contenteditable="{{ $canEdit ? 'true' : 'false' }}"
                                                data-type="price"
                                                data-item-id="{{ $item->id }}"
                                                data-month="{{ $mNum }}"
                                                data-field="promo_note"
                                                data-color-field="promo_color"
                                                onblur="savePriceCell(this)"
                                                oncontextmenu="openColorMenu(event, this)">{{ $p->promo_note ?? '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="38" class="text-center py-5 text-muted">
                                    Hələ rəqib qiymət datası əlavə edilməyib. Yuxarıdan <strong>+ Yeni Şirkət / Oyun</strong> düyməsi ilə əlavə edə və ya SQL yükləyə bilərsiniz.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
    {{-- TAB 2: SOCIAL MEDIA (Соц. сети) --}}
        <div class="excel-sheet-card">
            <div class="excel-sheet-scroll">
                <table class="excel-sheet-table" id="competitorSocialTable">
                    <thead>
                        <tr>
                            <th class="sticky-col-1">Şirkət</th>
                            <th class="sticky-col-2">Platforma</th>
                            <th class="sticky-col-3">Link</th>
                            @foreach($monthsAz as $mNum => $mName)
                                <th class="comp-cell-social">{{ $mName }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($socialGroups as $category => $companies)
                            <tr class="excel-cat-row" data-cat-row="1">
                                <td colspan="15">{{ $category }}</td>
                            </tr>

                            @foreach($companies as $comp)
                                @php $rowCount = count($comp['accounts']); @endphp
                                @foreach($comp['accounts'] as $idx => $entry)
                                    @php
                                        $acc = $entry['model'];
                                        $isLast = ($idx === $rowCount - 1);
                                        $searchKey = mb_strtolower($comp['company_name'] . ' ' . $acc->platform . ' ' . $category);
                                    @endphp
                                    <tr data-search="{{ $searchKey }}"
                                        class="{{ $comp['is_own'] ? 'own-company-row' : '' }} {{ $isLast ? 'company-group-end' : '' }}">
                                        @if($idx === 0)
                                            <td rowspan="{{ $rowCount }}" class="sticky-col-1">
                                                {{ $comp['company_name'] }}
                                            </td>
                                        @endif
                                        <td class="sticky-col-2">
                                            <div class="d-flex align-items-center justify-content-between gap-1">
                                                <span>{{ $acc->platform }}</span>
                                                @if($canEdit)
                                                    <button type="button" class="row-del-btn" title="Sətri sil"
                                                            onclick="deleteSocialAccount({{ $acc->id }})">&times;</button>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="sticky-col-3">
                                            @if($acc->profile_url)
                                                <a href="{{ $acc->profile_url }}" target="_blank" rel="noopener" class="text-primary fw-semibold text-decoration-underline">Link</a>
                                                @if($canEdit)
                                                    <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-muted" title="Linki dəyiş"
                                                            onclick="editSocialLink({{ $acc->id }}, @js($acc->profile_url))">&#9998;</button>
                                                @endif
                                            @else
                                                @if($canEdit)
                                                    <button type="button" class="btn btn-link btn-sm p-0 text-muted text-decoration-none"
                                                            onclick="editSocialLink({{ $acc->id }}, '')">-</button>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            @endif
                                        </td>

                                        @foreach($monthsAz as $mNum => $mName)
                                            @php
                                                $mRec = $entry['months'][$mNum] ?? null;
                                                $cClass = $mRec && $mRec->cell_color ? 'cell-color-' . $mRec->cell_color : '';
                                            @endphp
                                            <td class="comp-cell comp-cell-social {{ $cClass }}"
                                                contenteditable="{{ $canEdit ? 'true' : 'false' }}"
                                                data-type="social"
                                                data-account-id="{{ $acc->id }}"
                                                data-month="{{ $mNum }}"
                                                data-field="value"
                                                data-color-field="cell_color"
                                                onblur="saveSocialCell(this)"
                                                oncontextmenu="openColorMenu(event, this)">{{ $mRec->value ?? '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="15" class="text-center py-5 text-muted">
                                    Hələ sosial şəbəkə datası əlavə edilməyib. Yuxarıdan <strong>+ Yeni Şirkət (Sosial)</strong> düyməsi ilə əlavə edə və ya SQL yükləyə bilərsiniz.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

{{-- RIGHT-CLICK CELL COLOR MENU --}}
<div id="cellColorMenu">
    <button type="button" onclick="applyCellColor(null)"><span class="swatch" style="background:#ffffff;"></span> Normal (Ağ)</button>
    <button type="button" onclick="applyCellColor('yellow')"><span class="swatch" style="background:#fde047;"></span> Sarı (Dəyişiklik / Diqqət)</button>
    <button type="button" onclick="applyCellColor('red')"><span class="swatch" style="background:#ef4444;"></span> Qırmızı (Bağlı / İşləmir)</button>
</div>

{{-- MODAL: ADD PRICE ITEM --}}
@if($canEdit)
<div class="modal fade" id="addPriceItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('crm.competitors.storePriceItem') }}" class="modal-content">
            @csrf
            <input type="hidden" name="year" value="{{ $year }}">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Yeni Şirkət / Oyun əlavə et</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Kateqoriya</label>
                    <input type="text" name="category" class="form-control" list="priceCatList" value="Kvestlər" required>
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
                <div class="mb-3">
                    <label class="form-label fw-semibold">Şirkət adı</label>
                    <input type="text" name="company_name" class="form-control" placeholder="Məs: Phobia games" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Oyun / Xidmət adı</label>
                    <input type="text" name="item_name" class="form-control" placeholder="Məs: Cinema (boş qala bilər)">
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_own" value="1" id="priceIsOwn">
                    <label class="form-check-label" for="priceIsOwn">Öz brendimizdir (yaşıl vurğu)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Ləğv et</button>
                <button type="submit" class="btn btn-success fw-semibold">Əlavə et</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: ADD SOCIAL COMPANY --}}
<div class="modal fade" id="addSocialCompanyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('crm.competitors.storeSocialCompany') }}" class="modal-content">
            @csrf
            <input type="hidden" name="year" value="{{ $year }}">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Yeni Şirkət əlavə et (Sosial Şəbəkələr)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Kateqoriya</label>
                    <input type="text" name="category" class="form-control" list="socialCatList" value="Oyunlar" required>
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
                <div class="mb-3">
                    <label class="form-label fw-semibold">Şirkət adı</label>
                    <input type="text" name="company_name" class="form-control" placeholder="Məs: Phobia" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Platformalar</label>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach(['Instagram', 'Tik Tok', 'Facebook', 'Telegram', 'Sayt'] as $pl)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="platforms[]" value="{{ $pl }}"
                                       id="pl_{{ \Illuminate\Support\Str::slug($pl) }}"
                                       {{ in_array($pl, ['Instagram', 'Tik Tok', 'Facebook', 'Sayt']) ? 'checked' : '' }}>
                                <label class="form-check-label" for="pl_{{ \Illuminate\Support\Str::slug($pl) }}">{{ $pl }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_own" value="1" id="socialIsOwn">
                    <label class="form-check-label" for="socialIsOwn">Öz brendimizdir (yaşıl vurğu)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Ləğv et</button>
                <button type="submit" class="btn btn-success fw-semibold">Əlavə et</button>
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

function flashCell(el) {
    el.classList.add('saved-flash');
    setTimeout(() => el.classList.remove('saved-flash'), 450);
}

function savePriceCell(el) {
    if (!canEditCompetitors) return;
    const payload = {
        item_id: parseInt(el.dataset.itemId, 10),
        year: activeYear,
        month: parseInt(el.dataset.month, 10),
        field: el.dataset.field,
        value: el.innerText.trim()
    };

    fetch("{{ route('crm.competitors.savePriceCell') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    }).then(r => r.json()).then(d => { if (d.success) flashCell(el); });
}

function saveSocialCell(el) {
    if (!canEditCompetitors) return;
    const payload = {
        account_id: parseInt(el.dataset.accountId, 10),
        year: activeYear,
        month: parseInt(el.dataset.month, 10),
        field: 'value',
        value: el.innerText.trim()
    };

    fetch("{{ route('crm.competitors.saveSocialCell') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    }).then(r => r.json()).then(d => { if (d.success) flashCell(el); });
}

function editSocialLink(accountId, currentUrl) {
    const newUrl = prompt('Profil / Sayt linkini daxil edin (silmək üçün boş saxlayın):', currentUrl || '');
    if (newUrl === null) return;

    fetch("{{ route('crm.competitors.saveSocialCell') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ account_id: accountId, field: 'profile_url', value: newUrl.trim() })
    }).then(r => r.json()).then(d => { if (d.success) location.reload(); });
}

function openColorMenu(e, el) {
    if (!canEditCompetitors) return;
    e.preventDefault();
    contextTargetCell = el;
    const menu = document.getElementById('cellColorMenu');
    menu.style.display = 'block';
    menu.style.left = Math.min(e.clientX, window.innerWidth - 190) + 'px';
    menu.style.top = Math.min(e.clientY, window.innerHeight - 130) + 'px';
}

document.addEventListener('click', () => {
    const menu = document.getElementById('cellColorMenu');
    if (menu) menu.style.display = 'none';
});

function applyCellColor(color) {
    if (!contextTargetCell) return;
    const el = contextTargetCell;
    el.classList.remove('cell-color-red', 'cell-color-yellow');
    if (color === 'red') el.classList.add('cell-color-red');
    if (color === 'yellow') el.classList.add('cell-color-yellow');

    if (el.dataset.type === 'price') {
        fetch("{{ route('crm.competitors.savePriceCell') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({
                item_id: parseInt(el.dataset.itemId, 10),
                year: activeYear,
                month: parseInt(el.dataset.month, 10),
                field: el.dataset.colorField,
                value: color
            })
        });
    } else {
        fetch("{{ route('crm.competitors.saveSocialCell') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({
                account_id: parseInt(el.dataset.accountId, 10),
                year: activeYear,
                month: parseInt(el.dataset.month, 10),
                field: 'cell_color',
                value: color
            })
        });
    }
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
    document.querySelectorAll('.excel-sheet-table tbody tr[data-search]').forEach(tr => {
        tr.style.display = (!q || tr.dataset.search.includes(q)) ? '' : 'none';
    });
}
</script>
@endpush
