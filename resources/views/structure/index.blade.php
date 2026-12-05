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
        padding: 32px 24px 38px;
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
        padding: 12px 32px;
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
        height: 22px;
        background: #cbd5e1;
    }
    .org-branch-stack {
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    /* Pixel-perfect Tree Horizontal Connectors (never wraps mid-bar) */
    .org-children-row {
        display: flex;
        flex-wrap: nowrap;
        align-items: flex-start;
        justify-content: center;
    }
    .org-child-wrap {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 22px 10px 0;
    }
    .org-child-wrap::before,
    .org-child-wrap::after {
        content: '';
        position: absolute;
        top: 0;
        height: 2px;
        width: 50%;
        background: #cbd5e1;
    }
    .org-child-wrap::before { left: 0; }
    .org-child-wrap::after { left: 50%; }
    .org-child-wrap:first-child::before { display: none; }
    .org-child-wrap:last-child::after { display: none; }
    .org-child-stem {
        width: 2px;
        height: 22px;
        background: #cbd5e1;
        margin-top: -22px;
    }

    /* Role Node Card (1 nəfər = 1 kart) */
    .org-group-box {
        position: relative;
        border: 1.5px dashed #cbd5e1;
        border-radius: 13px;
        background: rgba(248, 250, 252, 0.85);
        padding: 18px 14px 14px;
    }
    .org-group-box.is-vertical {
        padding: 18px 12px 12px;
    }
    .org-group-label {
        position: absolute;
        top: -10px;
        left: 50%;
        transform: translateX(-50%);
        background: #ffffff;
        padding: 1px 11px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: #64748b;
        white-space: nowrap;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
    }
    .org-group-cards {
        display: flex;
        flex-wrap: nowrap;
        justify-content: center;
        align-items: stretch;
        gap: 12px;
    }
    .org-group-cards.is-vertical {
        flex-direction: column;
        gap: 9px;
    }
    .org-node {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 11px;
        padding: 12px 16px;
        min-width: 185px;
        max-width: 245px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        transition: all 0.15s;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .org-person-card {
        cursor: pointer;
    }
    .org-node:hover {
        border-color: #107c41;
        box-shadow: 0 6px 16px rgba(16, 124, 65, 0.09);
        transform: translateY(-1px);
    }
    .org-node.is-highlight {
        border: 1.5px solid #107c41;
        background: #f0fdf4;
    }
    .org-node.search-match {
        border-color: #107c41;
        box-shadow: 0 0 0 3px rgba(16, 124, 65, 0.22);
    }
    .org-node.search-dim {
        opacity: 0.24;
    }
    .org-node-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 2px;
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
    .org-node.is-highlight .org-node-badge {
        background: #dcfce7;
        color: #166534;
    }

    /* Employee Item inside Node */
    .org-emp-list {
        display: flex;
        flex-direction: column;
        gap: 5px;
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
    .org-empty-note {
        font-size: 13px;
        color: #64748b;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 14px 22px;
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
        grid-template-columns: 105px 1fr;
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
        <div class="org-header-sub">Aktiv filiallar və aktiv işçilər üzərindən canlı iyerarxiya sxemi</div>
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
        <div class="org-stat-label">{{ $stats['second_label'] }}</div>
        <div class="org-stat-value">{{ $stats['second_value'] }}</div>
        <div class="org-stat-caption">{{ $stats['second_caption'] }}</div>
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
        {{-- FİLİAL SXEMİ (Kurator -> Administrator -> Digər aktiv vəzifələr) --}}
        @php
            $hasAnyBranchNode = !empty($branchChart['curators'])
                || !empty($branchChart['admins'])
                || !empty($branchChart['teams'])
                || $branchChart['unassigned']->isNotEmpty();
        @endphp
        <div class="org-tree">
            <div class="org-root-pill">{{ $activeBranch->name }}</div>

            @if(!$hasAnyBranchNode)
                <div class="org-vline"></div>
                <div class="org-empty-note">Bu filialda hələ aktiv işçi yoxdur.</div>
            @endif

            {{-- 1. Kurator --}}
            @if(!empty($branchChart['curators']))
                <div class="org-vline"></div>
                @if(count($branchChart['curators']) === 1)
                    @include('structure._role_node', ['node' => $branchChart['curators'][0], 'highlight' => true, 'showBranchCount' => true])
                @else
                    <div class="org-children-row">
                        @foreach($branchChart['curators'] as $node)
                            <div class="org-child-wrap">
                                <div class="org-child-stem"></div>
                                @include('structure._role_node', ['node' => $node, 'highlight' => true, 'showBranchCount' => true])
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif

            {{-- 2. Administrator --}}
            @if(!empty($branchChart['admins']))
                <div class="org-vline"></div>
                @if(count($branchChart['admins']) === 1)
                    @include('structure._role_node', ['node' => $branchChart['admins'][0], 'highlight' => true])
                @else
                    <div class="org-children-row">
                        @foreach($branchChart['admins'] as $node)
                            <div class="org-child-wrap">
                                <div class="org-child-stem"></div>
                                @include('structure._role_node', ['node' => $node, 'highlight' => true])
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif

            {{-- 3. Digər aktiv filial vəzifələri --}}
            @if(!empty($branchChart['teams']) || $branchChart['unassigned']->isNotEmpty())
                <div class="org-vline"></div>
                <div class="org-children-row">
                    @foreach($branchChart['teams'] as $node)
                        <div class="org-child-wrap">
                            <div class="org-child-stem"></div>
                            @include('structure._role_node', ['node' => $node, 'highlight' => false, 'layout' => 'vertical'])
                        </div>
                    @endforeach

                    @if($branchChart['unassigned']->isNotEmpty())
                        <div class="org-child-wrap">
                            <div class="org-child-stem"></div>
                            <div class="org-group-box is-vertical">
                                <div class="org-group-label">Vəzifəsi təyin edilməmiş · {{ $branchChart['unassigned']->count() }}</div>
                                <div class="org-group-cards is-vertical">
                                    @foreach($branchChart['unassigned'] as $emp)
                                        <div class="org-node org-person-card"
                                             data-org-node
                                             data-emp-id="{{ $emp->id }}"
                                             data-emp-name="{{ mb_strtolower($emp->full_name) }}"
                                             data-search="vəzifəsiz {{ mb_strtolower($emp->full_name) }}">
                                            <div class="org-node-head"><span class="org-node-title">Vəzifəsiz</span></div>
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
        {{-- BAŞ OFİS / BÜTÜN QRUP SXEMİ (Direktorlar -> Direktor Müavini -> Digər vəzifələr & köməkçiləri) --}}
        @php
            $hasAnyOfficeNode = !empty($officeChart['directors'])
                || !empty($officeChart['deputy_directors'])
                || !empty($officeChart['departments'])
                || $officeChart['unassigned']->isNotEmpty();
        @endphp
        <div class="org-tree">
            <div class="org-root-pill">Portal Games</div>

            @if(!$hasAnyOfficeNode)
                <div class="org-vline"></div>
                <div class="org-empty-note">Baş ofisdə hələ aktiv işçi yoxdur.</div>
            @endif

            {{-- 1. Direktorlar --}}
            @if(!empty($officeChart['directors']))
                <div class="org-vline"></div>
                @if(count($officeChart['directors']) === 1)
                    @include('structure._role_node', ['node' => $officeChart['directors'][0], 'highlight' => true])
                @else
                    <div class="org-children-row">
                        @foreach($officeChart['directors'] as $node)
                            <div class="org-child-wrap">
                                <div class="org-child-stem"></div>
                                @include('structure._role_node', ['node' => $node, 'highlight' => true])
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif

            {{-- 2. Direktor Müavini --}}
            @if(!empty($officeChart['deputy_directors']))
                <div class="org-vline"></div>
                @if(count($officeChart['deputy_directors']) === 1)
                    @include('structure._role_node', ['node' => $officeChart['deputy_directors'][0], 'highlight' => true])
                @else
                    <div class="org-children-row">
                        @foreach($officeChart['deputy_directors'] as $node)
                            <div class="org-child-wrap">
                                <div class="org-child-stem"></div>
                                @include('structure._role_node', ['node' => $node, 'highlight' => true])
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif

            {{-- 3. Digər aktiv ofis vəzifələri (köməkçilər tabe olduqları rəhbərin altında) --}}
            @if(!empty($officeChart['departments']) || $officeChart['unassigned']->isNotEmpty())
                <div class="org-vline"></div>
                <div class="org-children-row">
                    @foreach($officeChart['departments'] as $node)
                        <div class="org-child-wrap">
                            <div class="org-child-stem"></div>
                            @include('structure._role_node', ['node' => $node, 'highlight' => false])
                        </div>
                    @endforeach

                    @if($officeChart['unassigned']->isNotEmpty())
                        <div class="org-child-wrap">
                            <div class="org-child-stem"></div>
                            <div class="org-group-box is-vertical">
                                <div class="org-group-label">Vəzifəsi təyin edilməmiş · {{ $officeChart['unassigned']->count() }}</div>
                                <div class="org-group-cards is-vertical">
                                    @foreach($officeChart['unassigned'] as $emp)
                                        <div class="org-node org-person-card"
                                             data-org-node
                                             data-emp-id="{{ $emp->id }}"
                                             data-emp-name="{{ mb_strtolower($emp->full_name) }}"
                                             data-search="vəzifəsiz {{ mb_strtolower($emp->full_name) }}">
                                            <div class="org-node-head"><span class="org-node-title">Vəzifəsiz</span></div>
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
@if(!$activeBranch && $branchSummaries->isNotEmpty())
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
                    @if($summary['curators']->isNotEmpty())
                        <div class="org-branch-meta-k">Kurator</div>
                        <div class="org-branch-meta-v">{{ $curatorNames }}</div>
                    @endif

                    @if($summary['admins']->isNotEmpty())
                        <div class="org-branch-meta-k">Administrator</div>
                        <div class="org-branch-meta-v">{{ $adminNames }}</div>
                    @endif

                    <div class="org-branch-meta-k">Aktiv nəfər</div>
                    <div class="org-branch-meta-v">
                        {{ $summary['count'] }}
                        @if($summary['intern_count'] > 0)
                            <span class="org-pill org-pill-intern" style="margin-left:4px;">{{ $summary['intern_count'] }} stajor</span>
                        @endif
                    </div>

                    <div class="org-branch-meta-k">Vəzifə sayı</div>
                    <div class="org-branch-meta-v">{{ $summary['role_count'] }}</div>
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
