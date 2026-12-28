@extends('layouts.erp')

@section('title', 'Ştat cədvəli')
@section('page-title', 'Ştat cədvəli (TT §3.1)')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('branches.index') }}">Filiallar</a></li>
    <li class="breadcrumb-item active">Ştat cədvəli</li>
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

    <div class="row g-4">
        {{-- Sol: Cari qüvvədə olan cədvəl --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom">
                    <h5 class="mb-0">Cari ştat cədvəli (1 növbə üçün)</h5>
                    <small class="text-muted">Növbədəki aktyorlar = cədvəldəki say + işləyən oyunların əlavə aktyorlarının (+N) cəmi. Admin işçilərin sırasındandır.</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Filialda oyun</th>
                                    <th>Aktyor</th>
                                    <th>Resepşn</th>
                                    <th>Admin</th>
                                    <th>Gün ərzində cəmi</th>
                                    <th>Qüvvədədir</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($currentTable as $row)
                                    <tr>
                                        <td class="fw-bold">{{ $row['games_count'] }}</td>
                                        <td>{{ $row['base_actors'] }}</td>
                                        <td>{{ $row['receptionists_per_shift'] }}</td>
                                        <td>{{ $row['admins_per_branch'] }}</td>
                                        <td class="fw-semibold">{{ $row['daily_total'] }}</td>
                                        <td class="small text-muted">{{ $row['effective_from'] ?: 'Standart' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sağ: Yeni versiya / 9+ oyun sətri əlavə et --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom">
                    <h5 class="mb-0">Yeni qayda / versiya əlavə et</h5>
                    <small class="text-muted">Dəyişiklik seçilən tarixdən qüvvəyə minir və keçmiş günləri dəyişmir.</small>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('staffing.store') }}" class="row g-3">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label small">Filialda oyun sayı</label>
                            <input type="number" min="1" max="50" name="games_count" value="{{ old('games_count', 9) }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Qüvvəyə minmə tarixi</label>
                            <input type="date" name="effective_from" value="{{ old('effective_from', now()->toDateString()) }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Aktyor (1 növbə)</label>
                            <input type="number" min="0" max="50" name="actors_per_shift" value="{{ old('actors_per_shift', 5) }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Resepşn (1 növbə)</label>
                            <input type="number" min="0" max="20" name="receptionists_per_shift" value="{{ old('receptionists_per_shift', 2) }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Admin</label>
                            <input type="number" min="1" max="5" name="admins_per_branch" value="{{ old('admins_per_branch', 1) }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Qeyd (səbəb)</label>
                            <input type="text" name="note" value="{{ old('note') }}" class="form-control form-control-sm" placeholder="Məs: 9 oyunlu yeni filial üçün">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-sm">Yadda saxla</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Tarixçə --}}
        @if($history->isNotEmpty())
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom">
                        <h6 class="mb-0">Versiya tarixçəsi</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Qüvvəyə minmə</th>
                                        <th>Oyun</th>
                                        <th>Aktyor</th>
                                        <th>Resepşn</th>
                                        <th>Kim əlavə edib</th>
                                        <th>Qeyd</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($history as $h)
                                        <tr>
                                            <td>{{ $h->effective_from?->format('d.m.Y') }}</td>
                                            <td class="fw-semibold">{{ $h->games_count }}</td>
                                            <td>{{ $h->actors_per_shift }}</td>
                                            <td>{{ $h->receptionists_per_shift }}</td>
                                            <td>{{ $h->createdBy?->name ?: 'Sistem' }}</td>
                                            <td class="text-muted small">{{ $h->note ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
