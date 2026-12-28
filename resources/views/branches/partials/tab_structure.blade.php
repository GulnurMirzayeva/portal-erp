@php
    $st = $structureData['staffing'];
    $sum = $structureData['summary'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h5 class="mb-0">{{ __('erp.branch_tabs.structure') }}</h5>
        <small class="text-muted">
            {{ $st['active_games_count'] }} işləyən oyun · Hər növbədə {{ $st['actors_per_shift'] }} aktyor
            @if($st['extra_actors_per_shift'] > 0)
                ({{ $st['base_actors_per_shift'] }} + {{ $st['extra_actors_per_shift'] }} əlavə)
            @endif
            və {{ $st['receptionists_per_shift'] }} resepşn
        </small>
    </div>

    <form method="GET" action="{{ route('branches.show', $branch) }}" class="d-flex align-items-center gap-2">
        <input type="hidden" name="tab" value="structure">
        <input type="date" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm" onchange="this.form.submit()">
    </form>
</div>

<div class="row g-4">
    {{-- Sol / Əsas Sxem: Kurator -> Admin -> 1-ci və 2-ci Növbə --}}
    <div class="col-lg-9">
        {{-- Yuxarı iyerarxiya: Kurator -> Admin --}}
        <div class="d-flex flex-column align-items-center mb-4">
            <div class="card border shadow-none text-center px-4 py-2 mb-2" style="min-width: 220px;">
                <div class="small text-muted">Kurator</div>
                <div class="fw-semibold">{{ $structureData['curator']['name'] ?? 'Təyin edilməyib' }}</div>
                @if(!empty($structureData['curator']['check_in_time']))
                    <div class="small text-success">{{ $structureData['curator']['check_in_time'] }}</div>
                @endif
            </div>

            <div style="width: 2px; height: 18px; background: #cbd5e1;"></div>

            <div class="card border-primary shadow-none text-center px-4 py-2" style="min-width: 240px; background: #eff6ff;">
                <div class="small text-primary fw-semibold">Filial admini (ştat işçilərindən biri)</div>
                <div class="fw-bold">{{ $structureData['branch_admin']['name'] ?? 'Təyin edilməyib' }}</div>
                @if(!empty($structureData['branch_admin']['check_in_time']))
                    <div class="small text-muted">
                        {{ $structureData['branch_admin']['check_in_time'] }}–{{ $structureData['branch_admin']['check_out_time'] ?? '...' }}
                    </div>
                @endif
            </div>
        </div>

        {{-- İki sütun: 1-ci Növbə və 2-ci Növbə --}}
        <div class="row g-3">
            @foreach($structureData['shifts'] as $shift)
                <div class="col-md-6">
                    <div class="card border shadow-none h-100">
                        <div class="card-header bg-light fw-semibold text-center">
                            {{ $shift['label'] }}
                        </div>
                        <div class="card-body">
                            {{-- Aktyor xanaları --}}
                            <div class="small text-muted fw-semibold mb-2">Aktyorlar ({{ count($shift['actors']) }})</div>
                            <div class="d-flex flex-column gap-2 mb-3">
                                @forelse($shift['actors'] as $slot)
                                    @include('branches.partials.structure_slot_card', ['slot' => $slot])
                                @empty
                                    <div class="text-muted small">Ştat yeri yoxdur</div>
                                @endforelse
                            </div>

                            {{-- Resepşn xanaları --}}
                            <div class="small text-muted fw-semibold mb-2">Resepşn ({{ count($shift['receptionists']) }})</div>
                            <div class="d-flex flex-column gap-2">
                                @forelse($shift['receptionists'] as $slot)
                                    @include('branches.partials.structure_slot_card', ['slot' => $slot])
                                @empty
                                    <div class="text-muted small">Ştat yeri yoxdur</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Sxemin altında yekun (TT §2.4) --}}
        <div class="alert alert-light border mt-3 mb-0 d-flex flex-wrap justify-content-around text-center">
            <div>
                <div class="small text-muted">Nəzərdə tutulub</div>
                <div class="fs-5 fw-bold">{{ $sum['planned'] }}</div>
            </div>
            <div>
                <div class="small text-muted">Təyin edilib</div>
                <div class="fs-5 fw-bold text-primary">{{ $sum['assigned'] }}</div>
            </div>
            <div>
                <div class="small text-muted">Gəlib</div>
                <div class="fs-5 fw-bold text-success">{{ $sum['arrived'] }}</div>
            </div>
        </div>
    </div>

    {{-- Sağ panel: Növbəsiz əməkdaşlar və Stajçılar (ştatda yer tutmur) --}}
    <div class="col-lg-3">
        <div class="card border shadow-none mb-3">
            <div class="card-header bg-light small fw-semibold">
                Növbəsiz əməkdaşlar ({{ $structureData['non_shift_staff']->count() }})
            </div>
            <div class="card-body p-2">
                @forelse($structureData['non_shift_staff'] as $p)
                    <div class="border rounded p-2 mb-2 small">
                        <div class="fw-semibold">{{ $p['name'] }}</div>
                        <div class="text-muted">{{ $p['role_name'] }}</div>
                        <div class="d-flex justify-content-between mt-1">
                            <span>{{ $p['check_in_time'] ?? '—' }}{{ $p['check_out_time'] ? '–' . $p['check_out_time'] : '' }}</span>
                            <span class="badge bg-light text-dark border">{{ $p['status_label'] }}</span>
                        </div>
                    </div>
                @empty
                    <div class="text-muted small p-2">Yoxdur</div>
                @endforelse
            </div>
        </div>

        <div class="card border shadow-none">
            <div class="card-header bg-light small fw-semibold">
                Stajçılar — ştatdan kənar ({{ $structureData['interns']->count() }})
            </div>
            <div class="card-body p-2">
                @forelse($structureData['interns'] as $p)
                    <div class="border rounded p-2 mb-2 small">
                        <div class="fw-semibold">{{ $p['name'] }}</div>
                        <div class="text-muted">{{ $p['role_name'] }}</div>
                        <div class="d-flex justify-content-between mt-1">
                            <span>{{ $p['check_in_time'] ?? '—' }}{{ $p['check_out_time'] ? '–' . $p['check_out_time'] : '' }}</span>
                            <span class="badge bg-info text-dark">{{ $p['status_label'] }}</span>
                        </div>
                    </div>
                @empty
                    <div class="text-muted small p-2">Stajçı yoxdur</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
