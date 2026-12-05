@extends('layouts.erp')

@section('title', 'Şirkət Strukturu')
@section('page_title', 'STRUKTUR')
@section('breadcrumb')
    <span class="sep">/</span>
    <span>HR / İşçilər</span>
    <span class="sep">/</span>
    <span>Struktur</span>
@endsection

@section('content')
<style>
    .org-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .org-header-title {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.02em;
    }
    .org-header-sub {
        font-size: 12.5px;
        color: #64748b;
        margin-top: 2px;
    }
    .org-search-wrap {
        position: relative;
        min-width: 260px;
        max-width: 340px;
        flex: 1;
    }
    .org-search-wrap i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 14px;
    }
    .org-search-input {
        width: 100%;
        padding: 9px 12px 9px 36px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        font-size: 13px;
        color: #0f172a;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .org-search-input:focus {
        border-color: #107c41;
        box-shadow: 0 0 0 3px rgba(16, 124, 65, 0.1);
    }

    /* Scope Tabs */
    .org-tabs {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 6px;
        margin-bottom: 16px;
    }
    .org-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 13px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        transition: all 0.15s;
    }
    .org-tab:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .org-tab.active {
        background: #107c41;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(16, 124, 65, 0.22);
    }
    .org-tab .org-tab-count {
        font-size: 11px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #64748b;
    }
    .org-tab.active .org-tab-count {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }

    /* 4 Stat Cards */
    .org-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    @media (max-width: 960px) {
        .org-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .org-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .org-stat-card.clickable {
        cursor: pointer;
    }
    .org-stat-card.clickable:hover {
        border-color: #107c41;
        box-shadow: 0 4px 12px rgba(16, 124, 65, 0.08);
    }
    .org-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
    }
    .org-stat-value {
        font-size: 28px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
        margin: 6px 0 4px;
    }
    .org-stat-value.is-amber { color: #d97706; }
    .org-stat-value.is-green { color: #107c41; }
    .org-stat-caption {
        font-size: 11.5px;
        color: #94a3b8;
    }

    /* Diagram Canvas */
    .org-canvas {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 32px 24px 36px;
        overflow-x: auto;
        background-image: radial-gradient(#e2e8f0 0.8px, transparent 0.8px);
        background-size: 20px 20px;
        margin-bottom: 22px;
    }
    .org-tree {
        display: flex;
        flex-direction: column;
        align-items: center;
        min-width: fit-content;
        margin: 0 auto;
    }
    .org-root-pill {
        background: linear-gradient(135deg, #107c41 0%, #159750 100%);
        color: #ffffff;
        font-size: 16px;
        font-weight: 800;
        padding: 12px 30px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(16, 124, 65, 0.22);
        letter-spacing: -0.01em;
    }
    .org-vline {
        width: 2px;
        height: 26px;
        background: #cbd5e1;
    }
    .org-vline-sm {
        width: 2px;
        height: 18px;
        background: #cbd5e1;
    }

    /* Dashed Management Group */
    .org-group-box {
        position: relative;
        border: 1.5px dashed #cbd5e1;
        border-radius: 14px;
        background: rgba(248, 250, 252, 0.85);
        padding: 20px 18px 16px;
        max-width: 100%;
    }
    .org-group-label {
        position: absolute;
        top: -10px;
        left: 50%;
        transform: translateX(-50%);
        background: #ffffff;
        padding: 1px 12px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #64748b;
        white-space: nowrap;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
    }
    .org-group-row {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 12px;
    }

    /* Horizontal Connector Row for Departments / Teams */
    .org-children-row {
        display: flex;
        align-items: flex-start;
        justify-content: center;
        gap: 14px;
        flex-wrap: wrap;
        position: relative;
        padding-top: 20px;
        max-width: 100%;
    }
    .org-children-row::before {
        content: '';
        position: absolute;
        top: 0;
        left: 48px;
        right: 48px;
        height: 2px;
        background: #cbd5e1;
    }
    .org-children-row.single-child::before {
        display: none;
    }
    .org-child-wrap {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .org-child-wrap::before {
        content: '';
        position: absolute;
        top: -20px;
        left: 50%;
        width: 2px;
        height: 20px;
        background: #cbd5e1;
    }

    /* Role Node Card */
    .org-node {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 11px;
        padding: 12px 15px;
        min-width: 195px;
        max-width: 255px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        transition: all 0.15s;
    }
    .org-node:hover {
        border-color: #107c41;
        box-shadow: 0 6px 16px rgba(16, 124, 65, 0.09);
    }
    .org-node.is-highlight {
        border: 1.5px solid #107c41;
        background: #f0fdf4;
    }
    .org-node.is-vacant {
        border: 1.5px dashed #f59e0b;
        background: #fffbeb;
    }
    .org-node.search-match {
        border-color: #107c41;
        box-shadow: 0 0 0 3px rgba(16, 124, 65, 0.22);
    }
    .org-node.search-dim {
        opacity: 0.28;
    }
    .org-node-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 8px;
    }
    .org-node-title {
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        line-height: 1.3;
    }
    .org-node.is-highlight .org-node-title {
        color: #107c41;
    }
    .org-node-badge {
        font-size: 10.5px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
        flex-shrink: 0;
    }
    .org-vacant-text {
        font-size: 13px;
        font-style: italic;
        font-weight: 600;
        color: #d97706;
    }

    /* Employee Item inside Node */
    .org-emp-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .org-emp-item {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding: 5px 7px;
        margin: 0 -7px;
        border-radius: 7px;
        cursor: pointer;
        transition: background 0.12s;
    }
    .org-emp-item:hover {
        background: #f1f5f9;
    }
    .org-emp-item.emp-match {
        background: #dcfce7;
    }
    .org-emp-name-row {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .org-emp-name {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.25;
    }
    .org-emp-sub {
        font-size: 11px;
        color: #64748b;
    }
    .org-pill {
        display: inline-block;
        font-size: 10px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 999px;
        line-height: 1.4;
    }
    .org-pill-intern {
        background: #fef3c7;
        color: #b45309;
    }
    .org-pill-multi {
        background: #e0f2fe;
        color: #0369a1;
    }
    .org-pill-game {
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
    }
    .org-games-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: 2px;
    }

    /* Bottom Branches Grid (FİLİALLAR) */
    .org-section-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #64748b;
        margin: 6px 0 12px;
    }
    .org-section-badge {
        background: #e2e8f0;
        color: #334155;
        font-size: 11px;
        padding: 1px 8px;
        border-radius: 999px;
    }
    .org-branches-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }
    @media (max-width: 1024px) {
        .org-branches-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .org-branches-grid { grid-template-columns: 1fr; }
    }
    .org-branch-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .org-branch-card:hover {
        border-color: #107c41;
        box-shadow: 0 6px 16px rgba(16, 124, 65, 0.08);
    }
    .org-branch-card.search-dim {
        opacity: 0.3;
    }
    .org-branch-name {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
    }
    .org-branch-meta {
        display: grid;
        grid-template-columns: 100px 1fr;
        row-gap: 6px;
        column-gap: 8px;
        font-size: 12.5px;
    }
    .org-branch-meta-k {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #94a3b8;
        padding-top: 1px;
    }
    .org-branch-meta-v {
        color: #1e293b;
        font-weight: 600;
    }
    .org-branch-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 2px;
        font-size: 12.5px;
        font-weight: 700;
        color: #107c41;
        text-decoration: none;
    }
    .org-branch-link:hover {
        text-decoration: underline;
    }

    /* Modal */
    .org-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        z-index: 1050;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .org-modal-backdrop.open {
        display: flex;
    }
    .org-modal {
        background: #ffffff;
        border-radius: 14px;
        width: 100%;
        max-width: 480px;
        max-height: 85vh;
        overflow-y: auto;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.22);
        border: 1px solid #e2e8f0;
    }
    .org-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
    }
    .org-modal-title {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }
    .org-modal-close {
        background: #f1f5f9;
        border: none;
        width: 30px;
        height: 30px;
        border-radius: 8px;
        cursor: pointer;
        color: #475569;
        font-size: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .org-modal-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .org-modal-body {
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .org-modal-section-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #94a3b8;
        margin-bottom: 6px;
    }
    .org-modal-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .org-tag {
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #1e293b;
    }
    .org-tag.is-primary {
        background: #dcfce7;
        color: #166534;
    }
    .org-multi-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        cursor: pointer;
        transition: border-color 0.12s, background 0.12s;
    }
    .org-multi-row:hover {
        border-color: #107c41;
        background: #f8fafc;
    }
</style>

<div class="org-header">
    <div>
        <h2 class="org-header-title">Struktur</h2>
        <div class="org-header-sub">Aktiv filiallar, vəzifələr və aktiv işçilər əsasında canlı struktur sxemi</div>
    </div>
    <div class="org-search-wrap">
        <i class="bi bi-search"></i>
        <input type="text" id="orgSearchInput" class="org-search-input" placeholder="İşçi, vəzifə və ya filial axtar...">
    </div>
</div>

{{-- Scope Tabs --}}
<div class="org-tabs">
    <a href="{{ route('structure.index', ['scope' => 'office']) }}"
       class="org-tab {{ $scope === 'office' ? 'active' : '' }}">
        <span>Portal Games (Ofis)</span>
        <span class="org-tab-count">{{ $officeCount }}</span>
    </a>

    @foreach($branchSummaries as $summary)
        <a href="{{ route('structure.index', ['scope' => $summary['branch']->id]) }}"
           class="org-tab {{ $activeBranch && $activeBranch->id === $summary['branch']->id ? 'active' : '' }}">
            <span>{{ $summary['branch']->name }}</span>
            <span class="org-tab-count">{{ $summary['count'] }}</span>
        </a>
    @endforeach

    <a href="{{ route('structure.index', ['scope' => 'all']) }}"
       class="org-tab {{ $scope === 'all' ? 'active' : '' }}">
        <span>Bütün qrup</span>
        <span class="org-tab-count">{{ $totalActiveCount }}</span>
    </a>
</div>

{{-- 4 Summary Stat Cards --}}
<div class="org-stats">
    <div class="org-stat-card">
        <div class="org-stat-label">Nəfər</div>
        <div class="org-stat-value is-green">{{ $stats['people'] }}</div>
        <div class="org-stat-caption">{{ $stats['people_caption'] }}</div>
    </div>
    <div class="org-stat-card">
        <div class="org-stat-label">Vakant</div>
        <div class="org-stat-value {{ $stats['vacant'] > 0 ? 'is-amber' : '' }}">{{ $stats['vacant'] }}</div>
        <div class="org-stat-caption">boş vəzifə</div>
    </div>
    <div class="org-stat-card">
        <div class="org-stat-label">Stajor</div>
        <div class="org-stat-value">{{ $stats['interns'] }}</div>
        <div class="org-stat-caption">təcrübəçi əməkdaş</div>
    </div>
    <div class="org-stat-card {{ $stats['multi_role'] > 0 ? 'clickable' : '' }}"
         @if($stats['multi_role'] > 0) id="openMultiRoleBtn" @endif>
        <div class="org-stat-label">Bir neçə vəzifədə</div>
        <div class="org-stat-value">{{ $stats['multi_role'] }}</div>
        <div class="org-stat-caption">adına basın — vəzifələri görünür</div>
    </div>
</div>

{{-- Interactive Org Chart Canvas --}}
<div class="org-canvas">
    @if($activeBranch && $branchChart)
        {{-- FİLİAL SXEMİ --}}
        <div class="org-tree">
            <div class="org-root-pill">{{ $activeBranch->name }}</div>
            <div class="org-vline"></div>

            {{-- Level 1: Kurator --}}
            @php $curator = $branchChart['curator_node']; @endphp
            <div class="org-node {{ $curator['is_vacant'] ? 'is-vacant' : 'is-highlight' }}"
                 data-org-node
                 data-search="{{ mb_strtolower($curator['title'] . ' ' . $curator['employees']->pluck('full_name')->implode(' ')) }}">
                <div class="org-node-head">
                    <span class="org-node-title">{{ $curator['title'] }}</span>
                    @if(!$curator['is_vacant'])
                        <span class="org-node-badge">{{ $curator['employees']->count() }}</span>
                    @endif
                </div>
                @if($curator['is_vacant'])
                    <div class="org-vacant-text">vakant</div>
                @else
                    <div class="org-emp-list">
                        @foreach($curator['employees'] as $emp)
                            <div class="org-emp-item" data-emp-id="{{ $emp->id }}" data-emp-name="{{ mb_strtolower($emp->full_name) }}">
                                <div class="org-emp-name-row">
                                    <span class="org-emp-name">{{ $emp->full_name }}</span>
                                    @if($emp->branches->count() > 1)
                                        <span class="org-pill org-pill-multi">{{ $emp->branches->count() }} filial</span>
                                    @endif
                                </div>
                                <span class="org-emp-sub">filial rəhbərliyi</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Level 2: Filial İdarəetməsi (Administrator, Supervayzer, Koordinator) --}}
            @if($branchChart['management_nodes']->isNotEmpty())
                <div class="org-vline"></div>
                <div class="org-group-box">
                    <div class="org-group-label">Filial İdarəetməsi</div>
                    <div class="org-group-row">
                        @foreach($branchChart['management_nodes'] as $node)
                            <div class="org-node {{ $node['is_vacant'] ? 'is-vacant' : '' }}"
                                 data-org-node
                                 data-search="{{ mb_strtolower($node['title'] . ' ' . $node['employees']->pluck('full_name')->implode(' ')) }}">
                                <div class="org-node-head">
                                    <span class="org-node-title">{{ $node['title'] }}</span>
                                    @if(!$node['is_vacant'])
                                        <span class="org-node-badge">{{ $node['employees']->count() }}</span>
                                    @endif
                                </div>
                                @if($node['is_vacant'])
                                    <div class="org-vacant-text">vakant</div>
                                @else
                                    <div class="org-emp-list">
                                        @foreach($node['employees'] as $emp)
                                            @php $primaryRole = $emp->resolvedPrimaryRole(); @endphp
                                            <div class="org-emp-item" data-emp-id="{{ $emp->id }}" data-emp-name="{{ mb_strtolower($emp->full_name) }}">
                                                <div class="org-emp-name-row">
                                                    <span class="org-emp-name">{{ $emp->full_name }}</span>
                                                    @if($emp->is_intern)
                                                        <span class="org-pill org-pill-intern">stajor</span>
                                                    @endif
                                                </div>
                                                @if($emp->workerTypes->count() > 1)
                                                    <span class="org-emp-sub">{{ $primaryRole && $primaryRole->id === $node['id'] ? 'əsas vəzifə' : 'əlavə vəzifə' }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Level 3: Əməliyyat və Dəstək Komandaları --}}
            @if($branchChart['team_nodes']->isNotEmpty() || $branchChart['unassigned']->isNotEmpty())
                <div class="org-vline"></div>
                @php
                    $totalTeamCols = $branchChart['team_nodes']->count() + ($branchChart['unassigned']->isNotEmpty() ? 1 : 0);
                @endphp
                <div class="org-children-row {{ $totalTeamCols <= 1 ? 'single-child' : '' }}">
                    @foreach($branchChart['team_nodes'] as $node)
                        <div class="org-child-wrap">
                            <div class="org-node"
                                 data-org-node
                                 data-search="{{ mb_strtolower($node['title'] . ' ' . $node['employees']->pluck('full_name')->implode(' ') . ' ' . $node['employees']->flatMap->games->pluck('game_name')->implode(' ')) }}">
                                <div class="org-node-head">
                                    <span class="org-node-title">{{ $node['title'] }}</span>
                                    <span class="org-node-badge">{{ $node['employees']->count() }}</span>
                                </div>
                                <div class="org-emp-list">
                                    @foreach($node['employees'] as $emp)
                                        @php $primaryRole = $emp->resolvedPrimaryRole(); @endphp
                                        <div class="org-emp-item" data-emp-id="{{ $emp->id }}" data-emp-name="{{ mb_strtolower($emp->full_name) }}">
                                            <div class="org-emp-name-row">
                                                <span class="org-emp-name">{{ $emp->full_name }}</span>
                                                @if($emp->is_intern)
                                                    <span class="org-pill org-pill-intern">stajor</span>
                                                @endif
                                            </div>
                                            @if($emp->workerTypes->count() > 1)
                                                <span class="org-emp-sub">{{ $primaryRole && $primaryRole->id === $node['id'] ? 'əsas vəzifə' : 'əlavə vəzifə' }}</span>
                                            @endif
                                            @if($node['requires_game'] && $emp->games->isNotEmpty())
                                                <div class="org-games-wrap">
                                                    @foreach($emp->games as $g)
                                                        <span class="org-pill org-pill-game">{{ $g->game_name }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    @if($branchChart['unassigned']->isNotEmpty())
                        <div class="org-child-wrap">
                            <div class="org-node"
                                 data-org-node
                                 data-search="vəzifəsiz {{ mb_strtolower($branchChart['unassigned']->pluck('full_name')->implode(' ')) }}">
                                <div class="org-node-head">
                                    <span class="org-node-title">Vəzifəsi təyin edilməmiş</span>
                                    <span class="org-node-badge">{{ $branchChart['unassigned']->count() }}</span>
                                </div>
                                <div class="org-emp-list">
                                    @foreach($branchChart['unassigned'] as $emp)
                                        <div class="org-emp-item" data-emp-id="{{ $emp->id }}" data-emp-name="{{ mb_strtolower($emp->full_name) }}">
                                            <div class="org-emp-name-row">
                                                <span class="org-emp-name">{{ $emp->full_name }}</span>
                                                @if($emp->is_intern)
                                                    <span class="org-pill org-pill-intern">stajor</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @else
        {{-- BAŞ OFİS / BÜTÜN QRUP SXEMİ --}}
        <div class="org-tree">
            <div class="org-root-pill">Portal Games</div>

            @if($officeChart['management_nodes']->isNotEmpty())
                <div class="org-vline"></div>
                <div class="org-group-box">
                    <div class="org-group-label">Rəhbərlik və İdarəetmə</div>
                    <div class="org-group-row">
                        @foreach($officeChart['management_nodes'] as $node)
                            <div class="org-node {{ $node['is_vacant'] ? 'is-vacant' : 'is-highlight' }}"
                                 data-org-node
                                 data-search="{{ mb_strtolower($node['title'] . ' ' . $node['employees']->pluck('full_name')->implode(' ')) }}">
                                <div class="org-node-head">
                                    <span class="org-node-title">{{ $node['title'] }}</span>
                                    @if(!$node['is_vacant'])
                                        <span class="org-node-badge">{{ $node['employees']->count() }}</span>
                                    @endif
                                </div>
                                @if($node['is_vacant'])
                                    <div class="org-vacant-text">vakant</div>
                                @else
                                    <div class="org-emp-list">
                                        @foreach($node['employees'] as $emp)
                                            <div class="org-emp-item" data-emp-id="{{ $emp->id }}" data-emp-name="{{ mb_strtolower($emp->full_name) }}">
                                                <div class="org-emp-name-row">
                                                    <span class="org-emp-name">{{ $emp->full_name }}</span>
                                                    @if($emp->is_intern)
                                                        <span class="org-pill org-pill-intern">stajor</span>
                                                    @endif
                                                </div>
                                                <span class="org-emp-sub">baş ofis</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($officeChart['department_nodes']->isNotEmpty() || $officeChart['unassigned']->isNotEmpty())
                <div class="org-vline"></div>
                @php
                    $totalDeptCols = $officeChart['department_nodes']->count() + ($officeChart['unassigned']->isNotEmpty() ? 1 : 0);
                @endphp
                <div class="org-children-row {{ $totalDeptCols <= 1 ? 'single-child' : '' }}">
                    @foreach($officeChart['department_nodes'] as $node)
                        <div class="org-child-wrap">
                            <div class="org-node {{ $node['is_vacant'] ? 'is-vacant' : '' }}"
                                 data-org-node
                                 data-search="{{ mb_strtolower($node['title'] . ' ' . $node['employees']->pluck('full_name')->implode(' ')) }}">
                                <div class="org-node-head">
                                    <span class="org-node-title">{{ $node['title'] }}</span>
                                    @if(!$node['is_vacant'])
                                        <span class="org-node-badge">{{ $node['employees']->count() }}</span>
                                    @endif
                                </div>
                                @if($node['is_vacant'])
                                    <div class="org-vacant-text">vakant</div>
                                @else
                                    <div class="org-emp-list">
                                        @foreach($node['employees'] as $emp)
                                            <div class="org-emp-item" data-emp-id="{{ $emp->id }}" data-emp-name="{{ mb_strtolower($emp->full_name) }}">
                                                <div class="org-emp-name-row">
                                                    <span class="org-emp-name">{{ $emp->full_name }}</span>
                                                    @if($emp->is_intern)
                                                        <span class="org-pill org-pill-intern">stajor</span>
                                                    @endif
                                                </div>
                                                @if($emp->workerTypes->count() > 1)
                                                    <span class="org-emp-sub">{{ $emp->workerTypes->count() }} vəzifə</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @if($officeChart['unassigned']->isNotEmpty())
                        <div class="org-child-wrap">
                            <div class="org-node"
                                 data-org-node
                                 data-search="ofis əməkdaşları {{ mb_strtolower($officeChart['unassigned']->pluck('full_name')->implode(' ')) }}">
                                <div class="org-node-head">
                                    <span class="org-node-title">Digər Ofis Əməkdaşları</span>
                                    <span class="org-node-badge">{{ $officeChart['unassigned']->count() }}</span>
                                </div>
                                <div class="org-emp-list">
                                    @foreach($officeChart['unassigned'] as $emp)
                                        <div class="org-emp-item" data-emp-id="{{ $emp->id }}" data-emp-name="{{ mb_strtolower($emp->full_name) }}">
                                            <div class="org-emp-name-row">
                                                <span class="org-emp-name">{{ $emp->full_name }}</span>
                                                @if($emp->is_intern)
                                                    <span class="org-pill org-pill-intern">stajor</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>

{{-- FİLİALLAR kartları (Bütün qrup və Ofis baxışında aşağıda görünür) --}}
@if(!$activeBranch)
    <div class="org-section-title">
        <span>Filiallar</span>
        <span class="org-section-badge">{{ $branchSummaries->count() }}</span>
    </div>

    <div class="org-branches-grid">
        @foreach($branchSummaries as $summary)
            @php
                $curatorNames = $summary['curators']->pluck('full_name')->implode(', ');
                $adminNames = $summary['admins']->pluck('full_name')->implode(', ');
                $branchSearch = mb_strtolower($summary['branch']->name . ' ' . $curatorNames . ' ' . $adminNames);
            @endphp
            <div class="org-branch-card" data-branch-card data-search="{{ $branchSearch }}">
                <div class="org-branch-name">{{ $summary['branch']->name }}</div>
                <div class="org-branch-meta">
                    <div class="org-branch-meta-k">Kurator</div>
                    <div class="org-branch-meta-v">
                        @if($summary['curators']->isEmpty())
                            <span class="org-vacant-text" style="font-size:12.5px;">vakant</span>
                        @else
                            {{ $curatorNames }}
                        @endif
                    </div>

                    <div class="org-branch-meta-k">Administrator</div>
                    <div class="org-branch-meta-v">
                        @if($summary['admins']->isEmpty())
                            <span class="org-vacant-text" style="font-size:12.5px;">vakant</span>
                        @else
                            {{ $adminNames }}
                        @endif
                    </div>

                    <div class="org-branch-meta-k">Nəfər</div>
                    <div class="org-branch-meta-v">
                        {{ $summary['count'] }}
                        @if($summary['intern_count'] > 0)
                            <span class="org-pill org-pill-intern" style="margin-left:4px;">{{ $summary['intern_count'] }} stajor</span>
                        @endif
                    </div>

                    <div class="org-branch-meta-k">Vakant</div>
                    <div class="org-branch-meta-v">
                        <span class="{{ $summary['vacant_count'] > 0 ? 'org-vacant-text' : '' }}" style="font-size:12.5px;">
                            {{ $summary['vacant_count'] }}
                        </span>
                    </div>
                </div>

                <a href="{{ route('structure.index', ['scope' => $summary['branch']->id]) }}" class="org-branch-link">
                    Sxemə bax <i class="bi bi-chevron-right"></i>
                </a>
            </div>
        @endforeach
    </div>
@endif

{{-- İşçi Detal Modalı --}}
<div class="org-modal-backdrop" id="empDetailModal">
    <div class="org-modal" role="dialog" aria-modal="true">
        <div class="org-modal-head">
            <h3 class="org-modal-title" id="empModalName">—</h3>
            <button type="button" class="org-modal-close" data-close-modal="empDetailModal">&times;</button>
        </div>
        <div class="org-modal-body" id="empModalBody"></div>
    </div>
</div>

{{-- Bir neçə vəzifədə olanlar Modalı --}}
<div class="org-modal-backdrop" id="multiRoleModal">
    <div class="org-modal" role="dialog" aria-modal="true">
        <div class="org-modal-head">
            <h3 class="org-modal-title">Bir neçə vəzifədə / filialda olan əməkdaşlar</h3>
            <button type="button" class="org-modal-close" data-close-modal="multiRoleModal">&times;</button>
        </div>
        <div class="org-modal-body" id="multiRoleBody"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const employeeDetails = @json($employeeDetailsMap);
    const multiRoleIds = @json($multiRoleIds);

    function esc(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('open');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('open');
    }

    document.querySelectorAll('[data-close-modal]').forEach(btn => {
        btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
    });

    document.querySelectorAll('.org-modal-backdrop').forEach(backdrop => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) backdrop.classList.remove('open');
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.org-modal-backdrop.open').forEach(m => m.classList.remove('open'));
        }
    });

    function showEmployeeDetail(empId) {
        const emp = employeeDetails[empId];
        if (!emp) return;

        document.getElementById('empModalName').textContent = emp.full_name;

        const badges = [];
        badges.push('<span class="org-tag is-primary">Aktiv</span>');
        if (emp.is_intern) badges.push('<span class="org-pill org-pill-intern" style="padding:4px 10px;font-size:12px;">Stajor</span>');
        if (emp.phone) badges.push(`<span class="org-tag"><i class="bi bi-telephone"></i> ${esc(emp.phone)}</span>`);
        if (emp.work_hours) badges.push(`<span class="org-tag"><i class="bi bi-clock"></i> ${esc(emp.work_hours)}</span>`);

        const rolesHtml = emp.roles.length
            ? emp.roles.map(r => `<span class="org-tag ${r.is_primary ? 'is-primary' : ''}">${esc(r.name)}${r.is_primary ? ' (əsas)' : ''}</span>`).join('')
            : '<span class="org-emp-sub">Təyin edilməyib</span>';

        const branchesHtml = emp.branches.length
            ? emp.branches.map(b => `<span class="org-tag ${b.is_primary ? 'is-primary' : ''}">${esc(b.name)}${b.is_primary && emp.branches.length > 1 ? ' (əsas)' : ''}</span>`).join('')
            : '<span class="org-tag">Baş Ofis (Portal Games)</span>';

        const gamesHtml = emp.games.length
            ? `<div><div class="org-modal-section-label">Oyunlar</div><div class="org-modal-tags">${emp.games.map(g => `<span class="org-tag">${esc(g)}</span>`).join('')}</div></div>`
            : '';

        const editHtml = emp.edit_url
            ? `<div style="padding-top:6px;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;">
                   <a href="${esc(emp.edit_url)}" class="btn btn-sm" style="background:#107c41;color:#fff;border-radius:8px;padding:7px 14px;font-weight:600;text-decoration:none;">
                       İşçi kartına keç <i class="bi bi-arrow-right"></i>
                   </a>
               </div>`
            : '';

        document.getElementById('empModalBody').innerHTML = `
            <div class="org-modal-tags">${badges.join('')}</div>
            <div>
                <div class="org-modal-section-label">Vəzifələr</div>
                <div class="org-modal-tags">${rolesHtml}</div>
            </div>
            <div>
                <div class="org-modal-section-label">Filiallar</div>
                <div class="org-modal-tags">${branchesHtml}</div>
            </div>
            ${gamesHtml}
            ${editHtml}
        `;

        openModal('empDetailModal');
    }

    document.querySelectorAll('[data-emp-id]').forEach(el => {
        el.addEventListener('click', () => showEmployeeDetail(el.dataset.empId));
    });

    const multiBtn = document.getElementById('openMultiRoleBtn');
    if (multiBtn) {
        multiBtn.addEventListener('click', () => {
            const body = document.getElementById('multiRoleBody');
            body.innerHTML = multiRoleIds.map(id => {
                const emp = employeeDetails[id];
                if (!emp) return '';
                const roles = emp.roles.map(r => r.name).join(' + ');
                const branches = emp.branches.length ? emp.branches.map(b => b.name).join(', ') : 'Baş Ofis';
                return `
                    <div class="org-multi-row" data-jump-emp="${emp.id}">
                        <div>
                            <div class="org-emp-name">${esc(emp.full_name)}</div>
                            <div class="org-emp-sub">${esc(roles || '—')} · ${esc(branches)}</div>
                        </div>
                        <i class="bi bi-chevron-right" style="color:#94a3b8;"></i>
                    </div>
                `;
            }).join('');

            body.querySelectorAll('[data-jump-emp]').forEach(row => {
                row.addEventListener('click', () => {
                    closeModal('multiRoleModal');
                    showEmployeeDetail(row.dataset.jumpEmp);
                });
            });

            openModal('multiRoleModal');
        });
    }

    // Canlı axtarış
    const searchInput = document.getElementById('orgSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();

            document.querySelectorAll('[data-org-node]').forEach(node => {
                node.classList.remove('search-match', 'search-dim');
                node.querySelectorAll('[data-emp-name]').forEach(item => item.classList.remove('emp-match'));

                if (!q) return;

                const hay = (node.dataset.search || '').toLowerCase();
                if (hay.includes(q)) {
                    node.classList.add('search-match');
                    node.querySelectorAll('[data-emp-name]').forEach(item => {
                        if ((item.dataset.empName || '').includes(q)) {
                            item.classList.add('emp-match');
                        }
                    });
                } else {
                    node.classList.add('search-dim');
                }
            });

            document.querySelectorAll('[data-branch-card]').forEach(card => {
                card.classList.remove('search-dim');
                if (!q) return;
                const hay = (card.dataset.search || '').toLowerCase();
                if (!hay.includes(q)) {
                    card.classList.add('search-dim');
                }
            });
        });
    }
})();
</script>
@endpush
