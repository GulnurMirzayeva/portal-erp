@php
    $st = $structureData['staffing'];
    $sum = $structureData['summary'];
@endphp

<style>
    .st-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
    .st-head h3 { font-size: 17px; font-weight: 800; color: #0f172a; margin: 0 0 2px 0; }
    .st-head p { font-size: 12.5px; color: #64748b; margin: 0; }

    .st-layout { display: grid; grid-template-columns: minmax(0, 1fr) 290px; gap: 20px; align-items: start; }
    @media (max-width: 1020px) { .st-layout { grid-template-columns: 1fr; } }

    .st-canvas {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 26px 22px;
        background-image: radial-gradient(#e2e8f0 0.85px, transparent 0.85px);
        background-size: 20px 20px;
    }

    .st-tree-top { display: flex; flex-direction: column; align-items: center; margin-bottom: 22px; }
    .st-node {
        min-width: 240px; padding: 12px 20px; border-radius: 14px; text-align: center;
        background: #ffffff; border: 1.5px solid #e2e8f0;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.04);
    }
    .st-node-admin {
        background: #ecfdf5; border-color: #107c41;
        box-shadow: 0 4px 12px rgba(16, 124, 65, 0.12);
    }
    .st-node-role { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; }
    .st-node-admin .st-node-role { color: #047857; }
    .st-node-name { font-size: 14.5px; font-weight: 800; color: #0f172a; margin-top: 3px; }
    .st-node-time { font-size: 11.5px; color: #107c41; font-weight: 600; margin-top: 2px; }
    .st-connector { width: 2px; height: 22px; background: #cbd5e1; }

    .st-shifts-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    @media (max-width: 720px) { .st-shifts-grid { grid-template-columns: 1fr; } }

    .st-shift-box {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;
        overflow: hidden; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .st-shift-head {
        background: #f8fafc; border-bottom: 1px solid #e2e8f0;
        padding: 11px 16px; text-align: center; font-size: 13.5px; font-weight: 800; color: #0f172a;
    }
    .st-shift-body { padding: 14px; }
    .st-group-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 8px; }
    .st-slots { display: flex; flex-direction: column; gap: 8px; margin-bottom: 14px; }
    .st-slots:last-child { margin-bottom: 0; }

    .st-slot-empty {
        border: 1.5px dashed #cbd5e1; border-radius: 11px; padding: 11px 14px;
        background: #f8fafc; text-align: center; font-size: 12.5px; color: #64748b;
    }
    .st-slot-filled {
        border: 1px solid #e2e8f0; border-radius: 11px; padding: 10px 12px;
        background: #ffffff; display: flex; align-items: center; justify-content: space-between; gap: 10px;
    }
    .st-slot-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .st-avatar {
        width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
        background: #107c41; color: #ffffff; font-weight: 800; font-size: 13px;
        display: flex; align-items: center; justify-content: center; overflow: hidden;
    }
    .st-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .st-emp-name { font-size: 13px; font-weight: 700; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .st-emp-time { font-size: 11.5px; color: #64748b; margin-top: 1px; }
    .st-late { color: #dc2626; font-weight: 700; margin-left: 5px; }

    .st-pill { padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; white-space: nowrap; }
    .st-pill-on { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .st-pill-left { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
    .st-pill-vac { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
    .st-pill-abs { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }

    /* Bottom Summary (3 cards) */
    .st-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-top: 16px; }
    .st-sum-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; text-align: center; }
    .st-sum-label { font-size: 11.5px; font-weight: 600; color: #64748b; }
    .st-sum-val { font-size: 24px; font-weight: 800; color: #0f172a; margin-top: 3px; }
    .st-sum-val.green { color: #107c41; }
    .st-sum-val.blue { color: #0284c7; }

    /* Side Panel */
    .st-side-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; margin-bottom: 14px; }
    .st-side-head { background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 10px 14px; font-size: 12.5px; font-weight: 800; color: #0f172a; }
    .st-side-body { padding: 10px; display: flex; flex-direction: column; gap: 8px; }
    .st-side-item { border: 1px solid #e2e8f0; border-radius: 10px; padding: 9px 11px; font-size: 12px; }
    .st-side-empty { padding: 14px; text-align: center; color: #94a3b8; font-size: 12px; }
</style>

<div class="st-head">
    <div>
        <h3>{{ __('erp.branch_tabs.structure') }}</h3>
        <p>
            @if(($st['linked_games_count'] ?? 0) > 0)
                {{ $st['active_games_count'] }} fiziki otaq ({{ $st['total_games_count'] }} oyun)
            @else
                {{ $st['active_games_count'] }} işləyən oyun
            @endif
            · Hər növbədə <strong>{{ $st['actors_per_shift'] }} aktyor</strong>
            @if($st['extra_actors_per_shift'] > 0)
                ({{ $st['base_actors_per_shift'] }} + {{ $st['extra_actors_per_shift'] }} əlavə)
            @endif
            və <strong>{{ $st['receptionists_per_shift'] }} resepşn</strong>
        </p>
    </div>

    <form method="GET" action="{{ route('branches.show', $branch) }}" style="display: flex; align-items: center; gap: 8px;">
        <input type="hidden" name="tab" value="structure">
        <input type="date" name="date" value="{{ $selectedDate }}" class="bp-input" style="width: 165px; height: 38px;" onchange="this.form.submit()">
    </form>
</div>

<div class="st-layout">
    <div>
        <div class="st-canvas">
            <div class="st-tree-top">
                <div class="st-node">
                    <div class="st-node-role">Kurator</div>
                    <div class="st-node-name">{{ $structureData['curator']['name'] ?? 'Təyin edilməyib' }}</div>
                    @if(!empty($structureData['curator']['check_in_time']))
                        <div class="st-node-time">{{ $structureData['curator']['check_in_time'] }}</div>
                    @endif
                </div>

                <div class="st-connector"></div>

                <div class="st-node st-node-admin">
                    <div class="st-node-role">Filial admini (ştat işçilərindən biri)</div>
                    <div class="st-node-name">{{ $structureData['branch_admin']['name'] ?? 'Təyin edilməyib' }}</div>
                    @if(!empty($structureData['branch_admin']['check_in_time']))
                        <div class="st-node-time">
                            {{ $structureData['branch_admin']['check_in_time'] }}–{{ $structureData['branch_admin']['check_out_time'] ?? '...' }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="st-shifts-grid">
                @foreach($structureData['shifts'] as $shift)
                    <div class="st-shift-box">
                        <div class="st-shift-head">{{ $shift['label'] }}</div>
                        <div class="st-shift-body">
                            <div class="st-group-title">Aktyorlar ({{ count($shift['actors']) }})</div>
                            <div class="st-slots">
                                @forelse($shift['actors'] as $slot)
                                    @include('branches.partials.structure_slot_card', ['slot' => $slot])
                                @empty
                                    <div class="st-slot-empty">Ştat yeri yoxdur</div>
                                @endforelse
                            </div>

                            <div class="st-group-title">Resepşn ({{ count($shift['receptionists']) }})</div>
                            <div class="st-slots">
                                @forelse($shift['receptionists'] as $slot)
                                    @include('branches.partials.structure_slot_card', ['slot' => $slot])
                                @empty
                                    <div class="st-slot-empty">Ştat yeri yoxdur</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="st-summary">
            <div class="st-sum-card">
                <div class="st-sum-label">Nəzərdə tutulub</div>
                <div class="st-sum-val">{{ $sum['planned'] }}</div>
            </div>
            <div class="st-sum-card">
                <div class="st-sum-label">Təyin edilib</div>
                <div class="st-sum-val blue">{{ $sum['assigned'] }}</div>
            </div>
            <div class="st-sum-card">
                <div class="st-sum-label">Gəlib</div>
                <div class="st-sum-val green">{{ $sum['arrived'] }}</div>
            </div>
        </div>
    </div>

    <div>
        <div class="st-side-card">
            <div class="st-side-head">Növbəsiz əməkdaşlar ({{ $structureData['non_shift_staff']->count() }})</div>
            <div class="st-side-body">
                @forelse($structureData['non_shift_staff'] as $p)
                    <div class="st-side-item">
                        <div style="font-weight: 700; color: #0f172a;">{{ $p['name'] }}</div>
                        <div style="color: #64748b; font-size: 11.5px;">{{ $p['role_name'] }}</div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 6px;">
                            <span style="color: #475569;">{{ $p['check_in_time'] ?? '—' }}{{ $p['check_out_time'] ? '–' . $p['check_out_time'] : '' }}</span>
                            <span class="st-pill st-pill-left">{{ $p['status_label'] }}</span>
                        </div>
                    </div>
                @empty
                    <div class="st-side-empty">Yoxdur</div>
                @endforelse
            </div>
        </div>

        <div class="st-side-card">
            <div class="st-side-head">Stajçılar — ştatdan kənar ({{ $structureData['interns']->count() }})</div>
            <div class="st-side-body">
                @forelse($structureData['interns'] as $p)
                    <div class="st-side-item">
                        <div style="font-weight: 700; color: #0f172a;">{{ $p['name'] }}</div>
                        <div style="color: #64748b; font-size: 11.5px;">{{ $p['role_name'] }}</div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 6px;">
                            <span style="color: #475569;">{{ $p['check_in_time'] ?? '—' }}{{ $p['check_out_time'] ? '–' . $p['check_out_time'] : '' }}</span>
                            <span class="st-pill st-pill-vac">{{ $p['status_label'] }}</span>
                        </div>
                    </div>
                @empty
                    <div class="st-side-empty">Stajçı yoxdur</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
