@extends('layouts.erp')

@section('title', 'Filiallar — Portal ERP')
@section('page-title', 'FİLİALLAR')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ERP</a></li>
    <li class="breadcrumb-item active">Filiallar</li>
@endsection

@push('css')
<style>
    .br-wrap { padding-bottom: 40px; width: 100%; }

    .br-top-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 20px 24px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .br-top-left { display: flex; align-items: center; gap: 14px; }
    .br-top-icon {
        width: 48px; height: 48px; border-radius: 14px;
        background: #ecfdf5; color: #059669; border: 1.5px solid #a7f3d0;
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .br-top-title { font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 4px 0; display: flex; align-items: center; gap: 8px; }
    .br-top-desc { font-size: 13px; color: #64748b; margin: 0; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .br-pill-count { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 700; }

    .br-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 7px;
        font-size: 13px; font-weight: 700; height: 40px; padding: 0 16px;
        border-radius: 11px; cursor: pointer; border: 1.5px solid transparent;
        transition: all 0.18s ease; text-decoration: none !important; white-space: nowrap;
    }
    .br-btn-primary { background: #107c41; color: #ffffff !important; border-color: #0d6334; box-shadow: 0 4px 12px rgba(16, 124, 65, 0.2); }
    .br-btn-primary:hover { background: #0b5e30; transform: translateY(-1px); }
    .br-btn-outline { background: #ffffff; border-color: #cbd5e1; color: #334155 !important; }
    .br-btn-outline:hover { background: #f8fafc; border-color: #94a3b8; color: #0f172a !important; }

    .br-alert-success {
        background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 14px;
        padding: 13px 18px; margin-bottom: 18px; color: #065f46; font-size: 13.5px; font-weight: 600;
    }

    .br-filter-bar {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;
        padding: 14px 18px; margin-bottom: 20px;
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .br-filter-form { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; flex: 1; }
    .br-input, .br-select {
        height: 40px; padding: 0 13px; border: 1.5px solid #e2e8f0; border-radius: 10px;
        background: #f8fafc; font-size: 13px; color: #0f172a; outline: none; transition: all 0.15s;
    }
    .br-input { min-width: 240px; flex: 1; max-width: 340px; }
    .br-input:focus, .br-select:focus { border-color: #107c41; background: #ffffff; box-shadow: 0 0 0 3px rgba(16, 124, 65, 0.1); }

    .br-brand-pills { display: inline-flex; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 10px; padding: 3px; gap: 3px; }
    .br-brand-pill {
        padding: 6px 13px; border-radius: 8px; font-size: 12.5px; font-weight: 600;
        color: #475569; text-decoration: none; transition: all 0.15s;
    }
    .br-brand-pill:hover { color: #0f172a; }
    .br-brand-pill.active { background: #107c41; color: #ffffff; box-shadow: 0 2px 6px rgba(16, 124, 65, 0.2); }

    /* Grid */
    .br-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
    @media (max-width: 1180px) { .br-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 680px) { .br-grid { grid-template-columns: 1fr; } }

    .br-card {
        display: flex; flex-direction: column; background: #ffffff;
        border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;
        text-decoration: none !important; color: inherit;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .br-card:hover { transform: translateY(-3px); border-color: #107c41; box-shadow: 0 12px 26px rgba(16, 124, 65, 0.1); }

    .br-card-cover { position: relative; height: 168px; background: linear-gradient(135deg, #143826, #1e4d35); overflow: hidden; }
    .br-card-cover img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.35s ease; }
    .br-card:hover .br-card-cover img { transform: scale(1.04); }
    .br-card-cover-empty { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,0.65); font-weight: 700; font-size: 16px; letter-spacing: 0.02em; }

    .br-badge-brand {
        position: absolute; top: 12px; left: 12px;
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        backdrop-filter: blur(8px);
    }
    .br-badge-games { background: rgba(15, 23, 42, 0.82); color: #ffffff; }
    .br-badge-kids { background: rgba(2, 132, 199, 0.9); color: #ffffff; }

    .br-badge-ind {
        position: absolute; top: 12px; right: 12px;
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        display: inline-flex; align-items: center; gap: 5px;
    }
    .br-ind-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    .br-ind-green { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .br-ind-yellow { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .br-ind-red { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }

    .br-card-body { padding: 16px 18px; display: flex; flex-direction: column; flex: 1; }
    .br-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; margin-bottom: 6px; }
    .br-card-name { font-size: 16px; font-weight: 800; color: #0f172a; margin: 0; }
    .br-games-pill { background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; border-radius: 8px; padding: 3px 9px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
    .br-card-addr { font-size: 12.5px; color: #64748b; margin: 0 0 14px 0; line-height: 1.45; }

    .br-card-foot {
        margin-top: auto; padding-top: 12px; border-top: 1px solid #f1f5f9;
        display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 12px; color: #64748b;
    }
    .br-card-foot strong { display: block; color: #0f172a; font-weight: 600; font-size: 12.5px; margin-top: 2px; }

    .br-empty {
        background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px;
        padding: 48px 24px; text-align: center; color: #64748b; font-size: 14px;
    }
</style>
@endpush

@section('content')
<div class="br-wrap">
    @if(session('success'))
        <div class="br-alert-success">{{ session('success') }}</div>
    @endif

    <div class="br-top-bar">
        <div class="br-top-left">
            <div class="br-top-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 21h18"></path>
                    <path d="M5 21V7l8-4v18"></path>
                    <path d="M19 21V11l-6-4"></path>
                </svg>
            </div>
            <div>
                <h2 class="br-top-title">
                    Filiallar
                    <span class="br-pill-count">{{ $cards->count() }} filial</span>
                </h2>
                <p class="br-top-desc">Canlı növbə vəziyyəti, oyun sayı və ştat indikatorları</p>
            </div>
        </div>

        @if($canManageBranches)
            <form method="POST" action="{{ route('branches.sync') }}">
                @csrf
                <button type="submit" class="br-btn br-btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                    portal.land-dən sinxronlaşdır
                </button>
            </form>
        @endif
    </div>

    {{-- Axtarış və Brend filtri --}}
    <div class="br-filter-bar">
        <div class="br-brand-pills">
            <a href="{{ route('branches.index', array_filter(['search' => $search])) }}"
               class="br-brand-pill {{ $brand === 'all' ? 'active' : '' }}">Hamısı</a>
            <a href="{{ route('branches.index', array_filter(['brand' => 'portal_games', 'search' => $search])) }}"
               class="br-brand-pill {{ $brand === 'portal_games' ? 'active' : '' }}">{{ __('erp.brands.portal_games') }}</a>
            <a href="{{ route('branches.index', array_filter(['brand' => 'portal_kids', 'search' => $search])) }}"
               class="br-brand-pill {{ $brand === 'portal_kids' ? 'active' : '' }}">{{ __('erp.brands.portal_kids') }}</a>
        </div>

        <form method="GET" action="{{ route('branches.index') }}" class="br-filter-form" style="justify-content: flex-end;">
            @if($brand !== 'all')
                <input type="hidden" name="brand" value="{{ $brand }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" class="br-input" placeholder="Filial adı və ya ünvan üzrə axtar...">
            <button type="submit" class="br-btn br-btn-primary">Axtar</button>
            @if($search !== '' || $brand !== 'all')
                <a href="{{ route('branches.index') }}" class="br-btn br-btn-outline">Təmizlə</a>
            @endif
        </form>
    </div>

    {{-- Filial Kartları --}}
    @if($cards->isEmpty())
        <div class="br-empty">
            Göstəriləcək filial tapılmadı.
        </div>
    @else
        <div class="br-grid">
            @foreach($cards as $card)
                @php
                    $b = $card['branch'];
                    $indClass = match ($card['indicator']) {
                        'green' => 'br-ind-green',
                        'yellow' => 'br-ind-yellow',
                        default => 'br-ind-red',
                    };
                @endphp
                <a href="{{ route('branches.show', $b) }}" class="br-card">
                    <div class="br-card-cover">
                        @if($b->cover_image_url)
                            <img src="{{ $b->cover_image_url }}" alt="{{ $b->name }}">
                        @else
                            <div class="br-card-cover-empty">{{ $b->name }}</div>
                        @endif

                        <span class="br-badge-brand {{ $b->brand === 'portal_kids' ? 'br-badge-kids' : 'br-badge-games' }}">
                            {{ $b->brand_label }}
                        </span>

                        <span class="br-badge-ind {{ $indClass }}">
                            <span class="br-ind-dot"></span>
                            {{ $card['checked_in_count'] }}/{{ $card['required_count'] }} · {{ $card['indicator_label'] }}
                        </span>
                    </div>

                    <div class="br-card-body">
                        <div class="br-card-head">
                            <h3 class="br-card-name">{{ $b->name }}</h3>
                            <span class="br-games-pill" title="{{ ($card['linked_games_count'] ?? 0) > 0 ? 'Ştat fiziki otaq (əsas oyun) sayına görə hesablanır' : '' }}">
                                @if(($card['linked_games_count'] ?? 0) > 0)
                                    {{ $card['games_count'] }} otaq ({{ $card['total_games_count'] }} oyun)
                                @else
                                    {{ $card['games_count'] }} oyun
                                @endif
                            </span>
                        </div>
                        <p class="br-card-addr">{{ $b->address ?: 'Ünvan qeyd edilməyib' }}</p>

                        <div class="br-card-foot">
                            <div>
                                Kurator
                                <strong>{{ $b->curator?->full_name ?: '—' }}</strong>
                            </div>
                            <div>
                                Filial admini
                                <strong>{{ $b->branchAdmin?->full_name ?: '—' }}</strong>
                            </div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
