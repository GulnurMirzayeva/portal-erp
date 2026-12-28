@extends('layouts.erp')

@section('title', 'Filiallar')
@section('page-title', 'Filiallar')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('branches.index') }}">Filiallar</a></li>
@endsection

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            {{ session('success') }}
        </div>
    @endif

    {{-- Filtr və Axtarış paneli (TT §2.1) --}}
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <form method="GET" action="{{ route('branches.index') }}" class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        class="form-control"
                        style="max-width: 280px;"
                        placeholder="Filial adı və ya ünvan üzrə axtar..."
                    >

                    <select name="brand" class="form-select" style="max-width: 200px;" onchange="this.form.submit()">
                        <option value="all" {{ $brand === 'all' ? 'selected' : '' }}>Bütün brendlər</option>
                        <option value="portal_games" {{ $brand === 'portal_games' ? 'selected' : '' }}>{{ __('erp.brands.portal_games') }}</option>
                        <option value="portal_kids" {{ $brand === 'portal_kids' ? 'selected' : '' }}>{{ __('erp.brands.portal_kids') }}</option>
                    </select>

                    <button type="submit" class="btn btn-primary">Axtar</button>

                    @if($search !== '' || $brand !== 'all')
                        <a href="{{ route('branches.index') }}" class="btn btn-outline-secondary">Təmizlə</a>
                    @endif
                </form>

                @if($canManageBranches)
                    <form method="POST" action="{{ route('branches.sync') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary">
                            portal.land-dən sinxronlaşdır
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Filial Kartları Grid --}}
    @if($cards->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                Göstəriləcək filial tapılmadı.
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach($cards as $card)
                @php
                    $b = $card['branch'];
                    $indicatorClass = match ($card['indicator']) {
                        'green' => 'bg-success',
                        'yellow' => 'bg-warning text-dark',
                        default => 'bg-danger',
                    };
                    $brandBadgeClass = $b->brand === 'portal_kids' ? 'bg-info text-dark' : 'bg-dark';
                @endphp
                <div class="col-12 col-md-6 col-xl-4">
                    <a href="{{ route('branches.show', $b) }}" class="text-decoration-none text-reset d-block h-100">
                        <div class="card h-100 border-0 shadow-sm overflow-hidden">
                            <div class="position-relative" style="height: 165px; background: #1e293b;">
                                @if($b->cover_image_url)
                                    <img src="{{ $b->cover_image_url }}" alt="{{ $b->name }}" class="w-100 h-100" style="object-fit: cover;">
                                @else
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center text-white-50 fw-semibold">
                                        {{ $b->name }}
                                    </div>
                                @endif

                                <span class="badge {{ $brandBadgeClass }} position-absolute top-0 start-0 m-2 px-2 py-1">
                                    {{ $b->brand_label }}
                                </span>

                                <span class="badge {{ $indicatorClass }} position-absolute top-0 end-0 m-2 px-2 py-1">
                                    {{ $card['checked_in_count'] }}/{{ $card['required_count'] }} · {{ $card['indicator_label'] }}
                                </span>
                            </div>

                            <div class="card-body d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                                    <h5 class="card-title mb-0 fw-semibold">{{ $b->name }}</h5>
                                    <span class="badge bg-light text-dark border">{{ $card['games_count'] }} oyun</span>
                                </div>

                                <p class="text-muted small mb-2">
                                    {{ $b->address ?: 'Ünvan qeyd edilməyib' }}
                                </p>

                                <div class="mt-auto pt-2 border-top d-flex justify-content-between small text-muted">
                                    <span>Kurator: {{ $b->curator?->full_name ?: '—' }}</span>
                                    <span>Admin: {{ $b->branchAdmin?->full_name ?: '—' }}</span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif
@endsection
