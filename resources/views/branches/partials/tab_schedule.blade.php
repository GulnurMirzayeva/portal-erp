@php
    $sd = $scheduleData;
    $days = $sd['days'];
    $rows = $sd['rows'];
    $mode = $sd['mode'];
    $canEdit = $canEditSchedule;
@endphp

<style>
    .sc-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
    .sc-head h3 { font-size: 17px; font-weight: 800; color: #0f172a; margin: 0 0 2px 0; }
    .sc-head p { font-size: 12.5px; color: #64748b; margin: 0; }

    .sc-toolbar {
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 10px 14px; margin-bottom: 16px;
    }
    .sc-mode-pills { display: inline-flex; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 3px; gap: 3px; }
    .sc-mode-pill {
        padding: 6px 14px; border-radius: 8px; font-size: 12.5px; font-weight: 700;
        color: #475569; text-decoration: none !important; transition: all 0.15s;
    }
    .sc-mode-pill.active { background: #107c41; color: #ffffff !important; box-shadow: 0 2px 6px rgba(16,124,65,0.2); }

    .sc-nav { display: inline-flex; align-items: center; gap: 6px; }
    .sc-nav-label { font-size: 13px; font-weight: 800; color: #0f172a; padding: 0 8px; }

    .sc-legend { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; font-size: 11.5px; color: #64748b; }
    .sc-chip { padding: 3px 9px; border-radius: 7px; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; }
    .sc-c1 { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .sc-c2 { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .sc-c3 { background: #f3e8ff; color: #7e22ce; border: 1px solid #d8b4fe; }
    .sc-coff { background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; }
    .sc-cadm { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
    .sc-csub { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }

    .sc-table-wrap { overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 14px; background: #ffffff; }
    .sc-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .sc-table th {
        padding: 10px 8px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #f1f5f9;
        text-align: center; font-weight: 700; color: #475569; min-width: 82px;
    }
    .sc-table th.is-emp-col { text-align: left; padding-left: 14px; min-width: 190px; position: sticky; left: 0; z-index: 2; background: #f8fafc; }
    .sc-table th.is-weekend { background: #fffbeb; color: #b45309; }
    .sc-table th.is-holiday { background: #fef2f2; color: #b91c1c; }
    .sc-table th.is-today { box-shadow: inset 0 -2.5px 0 #107c41; color: #107c41; }

    .sc-table td { padding: 6px; border-bottom: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; text-align: center; vertical-align: middle; }
    .sc-table td.is-emp-col { text-align: left; padding: 10px 14px; position: sticky; left: 0; z-index: 1; background: #ffffff; }
    .sc-table td.is-weekend { background: #fffdf5; }
    .sc-table td.is-holiday { background: #fff8f8; }
    .sc-table tbody tr:hover td { background: #f8fafc; }

    .sc-cell-btn {
        width: 100%; min-height: 44px; padding: 5px 6px; border-radius: 9px;
        border: 1px dashed #e2e8f0; background: transparent; cursor: pointer;
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px;
        transition: all 0.15s;
    }
    .sc-cell-btn:hover { border-color: #107c41; background: #f0fdf4; }
    .sc-cell-btn.has-val { border-style: solid; border-color: transparent; }
    .sc-cell-sub { font-size: 10px; font-weight: 700; display: flex; gap: 3px; flex-wrap: wrap; justify-content: center; }

    /* Modal */
    .sc-modal-backdrop {
        position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 2050;
        display: none; align-items: center; justify-content: center; padding: 16px;
    }
    .sc-modal-backdrop.open { display: flex; }
    .sc-modal {
        background: #ffffff; border-radius: 16px; width: 100%; max-width: 460px;
        overflow: hidden; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
    }
    .sc-modal-head { padding: 15px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
    .sc-modal-body { padding: 18px 20px; }
    .sc-check-row { display: flex; gap: 16px; flex-wrap: wrap; margin: 12px 0; }
    .sc-check-label { display: inline-flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 600; color: #0f172a; cursor: pointer; }
</style>

<div class="sc-head">
    <div>
        <h3>{{ __('erp.branch_tabs.schedule') }}</h3>
        <p>Həftəlik və aylıq növbə planı — admin, əvəzetmə və ikiqat növbə işarələri ilə (TT §3.3)</p>
    </div>

    @if($canEdit)
        <button type="button" class="bp-btn bp-btn-sm bp-btn-primary" onclick="document.getElementById('subModal').classList.add('open')">
            + Başqa filialdan əvəzedici
        </button>
    @endif
</div>

{{-- Toolbar: Həftəlik/Aylıq + Naviqasiya --}}
<div class="sc-toolbar">
    <div class="sc-mode-pills">
        <a href="{{ route('branches.show', ['branch' => $branch->id, 'tab' => 'schedule', 'mode' => 'week', 'start' => $sd['start_date']]) }}"
           class="sc-mode-pill {{ $mode === 'week' ? 'active' : '' }}">Həftəlik</a>
        <a href="{{ route('branches.show', ['branch' => $branch->id, 'tab' => 'schedule', 'mode' => 'month', 'start' => $sd['start_date']]) }}"
           class="sc-mode-pill {{ $mode === 'month' ? 'active' : '' }}">Aylıq</a>
    </div>

    <div class="sc-nav">
        <a href="{{ route('branches.show', ['branch' => $branch->id, 'tab' => 'schedule', 'mode' => $mode, 'start' => $sd['prev_start']]) }}"
           class="bp-btn bp-btn-sm bp-btn-outline">← Əvvəlki</a>
        <span class="sc-nav-label">{{ $sd['range_label'] }}</span>
        <a href="{{ route('branches.show', ['branch' => $branch->id, 'tab' => 'schedule', 'mode' => $mode, 'start' => $sd['next_start']]) }}"
           class="bp-btn bp-btn-sm bp-btn-outline">Növbəti →</a>
    </div>
</div>

{{-- Legend --}}
<div class="sc-legend">
    <span class="sc-chip sc-c1">1-ci növbə</span>
    <span class="sc-chip sc-c2">2-ci növbə</span>
    <span class="sc-chip sc-c3">1+2 İkiqat</span>
    <span class="sc-chip sc-cadm">★ Filial admini (+2 saat)</span>
    <span class="sc-chip sc-csub">⇄ Əvəzetmə</span>
    <span class="sc-chip sc-coff">Off (İstirahət)</span>
</div>

{{-- Qrafik Matrisi --}}
<div class="sc-table-wrap">
    <table class="sc-table">
        <thead>
            <tr>
                <th class="is-emp-col">Əməkdaş</th>
                @foreach($days as $d)
                    <th class="{{ $d['is_holiday'] ? 'is-holiday' : ($d['is_weekend'] ? 'is-weekend' : '') }} {{ $d['is_today'] ? 'is-today' : '' }}"
                        title="{{ $d['holiday_name'] ?? '' }}">
                        <div style="font-size: 10.5px; text-transform: uppercase;">{{ $d['dow'] }}</div>
                        <div style="font-size: 13px; font-weight: 800;">{{ $d['day_num'] }}</div>
                        @if($d['is_holiday'])
                            <div style="font-size: 9px;">Bayram</div>
                        @endif
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php $emp = $row['employee']; @endphp
                <tr>
                    <td class="is-emp-col">
                        <div style="font-weight: 700; color: #0f172a;">
                            {{ $emp->full_name }}
                            @if($row['is_external'])
                                <span class="sc-chip sc-csub" style="margin-left: 4px; font-size: 9.5px;">Əvəz</span>
                            @endif
                        </div>
                        <div style="font-size: 11px; color: #64748b;">{{ $emp->resolvedPrimaryRole()?->name ?? 'Əməkdaş' }}</div>
                    </td>

                    @foreach($days as $d)
                        @php
                            $cell = $row['cells'][$d['date']] ?? null;
                            $shiftNum = $cell?->shift_number;
                            $isOff = $cell && $shiftNum === null && mb_strtolower((string)$cell->status_code) === 'off';
                            $roleShort = $cell?->role_slot === 'reception' ? 'Res' : ($cell?->role_slot === 'actor' ? 'Akt' : '');
                            $chipClass = match ($shiftNum) {
                                1 => 'sc-c1',
                                2 => 'sc-c2',
                                3 => 'sc-c3',
                                default => 'sc-coff',
                            };
                        @endphp
                        <td class="{{ $d['is_holiday'] ? 'is-holiday' : ($d['is_weekend'] ? 'is-weekend' : '') }}">
                            @if($canEdit)
                                <button
                                    type="button"
                                    class="sc-cell-btn {{ $cell ? 'has-val' : '' }}"
                                    onclick="openScheduleCellModal({
                                        employeeId: {{ $emp->id }},
                                        employeeName: @js($emp->full_name),
                                        date: '{{ $d['date'] }}',
                                        dateLabel: '{{ $d['label'] }}',
                                        shiftNumber: '{{ $shiftNum ?? ($isOff ? 'off' : '1') }}',
                                        roleSlot: '{{ $cell?->role_slot ?? $row['default_role_slot'] }}',
                                        isBranchAdmin: {{ $cell?->is_branch_admin ? 'true' : 'false' }},
                                        isSubstitution: {{ $cell?->is_substitution ? 'true' : 'false' }},
                                        note: @js($cell?->note ?? '')
                                    })"
                                >
                            @else
                                <div class="sc-cell-btn {{ $cell ? 'has-val' : '' }}" style="cursor: default;">
                            @endif
                                    @if($shiftNum)
                                        <span class="sc-chip {{ $chipClass }}">
                                            {{ $cell->display_label }}{{ $roleShort ? ' · ' . $roleShort : '' }}
                                        </span>
                                        @if($cell->is_branch_admin || $cell->is_substitution)
                                            <div class="sc-cell-sub">
                                                @if($cell->is_branch_admin)
                                                    <span class="sc-chip sc-cadm" style="padding: 1px 5px; font-size: 9.5px;">★ Adm</span>
                                                @endif
                                                @if($cell->is_substitution)
                                                    <span class="sc-chip sc-csub" style="padding: 1px 5px; font-size: 9.5px;">⇄ Əvəz</span>
                                                @endif
                                            </div>
                                        @endif
                                    @elseif($isOff)
                                        <span class="sc-chip sc-coff">Off</span>
                                    @else
                                        <span style="color: #cbd5e1; font-size: 14px;">+</span>
                                    @endif
                            @if($canEdit)
                                </button>
                            @else
                                </div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($days) + 1 }}" style="padding: 28px; color: #94a3b8;">
                        Bu filiala bağlı aktiv əməkdaş tapılmadı.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($canEdit)
    {{-- Xana Redaktə Modalı --}}
    <div class="sc-modal-backdrop" id="scheduleCellModal" onclick="if(event.target === this) this.classList.remove('open')">
        <div class="sc-modal">
            <div class="sc-modal-head">
                <div>
                    <h4 id="scModalTitle" style="margin: 0; font-size: 15px; font-weight: 800; color: #0f172a;">Qrafik təyini</h4>
                    <div id="scModalSub" style="font-size: 12px; color: #64748b;"></div>
                </div>
                <button type="button" class="bp-btn bp-btn-sm bp-btn-outline" onclick="document.getElementById('scheduleCellModal').classList.remove('open')">Bağla</button>
            </div>
            <div class="sc-modal-body">
                <form method="POST" action="{{ route('branches.schedule.save-cell', $branch) }}">
                    @csrf
                    <input type="hidden" name="employee_id" id="sc_employee_id">
                    <input type="hidden" name="date" id="sc_date">
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    <input type="hidden" name="start" value="{{ $sd['start_date'] }}">

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <label class="bp-label">Növbə</label>
                            <select name="shift_number" id="sc_shift_number" class="bp-select">
                                <option value="1">1-ci növbə</option>
                                <option value="2">2-ci növbə</option>
                                <option value="3">1+2 (İkiqat növbə)</option>
                                <option value="off">Off (İstirahət)</option>
                                <option value="clear">Xananı təmizlə</option>
                            </select>
                        </div>
                        <div>
                            <label class="bp-label">Vəzifə (Ştat yeri)</label>
                            <select name="role_slot" id="sc_role_slot" class="bp-select">
                                <option value="actor">Aktyor</option>
                                <option value="reception">Resepşn</option>
                            </select>
                        </div>
                    </div>

                    <div class="sc-check-row">
                        <label class="sc-check-label">
                            <input type="checkbox" name="is_branch_admin" id="sc_is_branch_admin" value="1">
                            ★ Həmin gün Filial admini (+2 saat)
                        </label>
                        <label class="sc-check-label">
                            <input type="checkbox" name="is_substitution" id="sc_is_substitution" value="1">
                            ⇄ Əvəzetmə
                        </label>
                    </div>

                    <div>
                        <label class="bp-label">Qeyd</label>
                        <input type="text" name="note" id="sc_note" class="bp-input" placeholder="Opsional qeyd...">
                    </div>

                    <div style="margin-top: 16px; display: flex; justify-content: flex-end; gap: 8px;">
                        <button type="button" class="bp-btn bp-btn-sm bp-btn-outline" onclick="document.getElementById('scheduleCellModal').classList.remove('open')">Ləğv et</button>
                        <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">Yadda saxla</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Başqa Filialdan Əvəzedici Modalı --}}
    <div class="sc-modal-backdrop" id="subModal" onclick="if(event.target === this) this.classList.remove('open')">
        <div class="sc-modal">
            <div class="sc-modal-head">
                <h4 style="margin: 0; font-size: 15px; font-weight: 800; color: #0f172a;">Başqa filialdan əvəzedici əlavə et</h4>
                <button type="button" class="bp-btn bp-btn-sm bp-btn-outline" onclick="document.getElementById('subModal').classList.remove('open')">Bağla</button>
            </div>
            <div class="sc-modal-body">
                <form method="POST" action="{{ route('branches.schedule.substitute', $branch) }}">
                    @csrf
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    <input type="hidden" name="start" value="{{ $sd['start_date'] }}">

                    <div style="margin-bottom: 12px;">
                        <label class="bp-label">Əməkdaş</label>
                        <select name="employee_id" class="bp-select" required>
                            <option value="">— Seçin —</option>
                            @foreach($sd['substitute_candidates'] as $cand)
                                <option value="{{ $cand->id }}">{{ $cand->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                        <div>
                            <label class="bp-label">Tarix</label>
                            <input type="date" name="date" value="{{ $sd['start_date'] }}" class="bp-input" required>
                        </div>
                        <div>
                            <label class="bp-label">Növbə</label>
                            <select name="shift_number" class="bp-select" required>
                                <option value="1">1-ci növbə</option>
                                <option value="2">2-ci növbə</option>
                                <option value="3">1+2 İkiqat</option>
                            </select>
                        </div>
                        <div>
                            <label class="bp-label">Vəzifə</label>
                            <select name="role_slot" class="bp-select" required>
                                <option value="actor">Aktyor</option>
                                <option value="reception">Resepşn</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="bp-label">Qeyd</label>
                        <input type="text" name="note" class="bp-input" placeholder="Məs: Xəstəlik üzrə əvəzetmə">
                    </div>

                    <div style="margin-top: 16px; display: flex; justify-content: flex-end; gap: 8px;">
                        <button type="button" class="bp-btn bp-btn-sm bp-btn-outline" onclick="document.getElementById('subModal').classList.remove('open')">Ləğv et</button>
                        <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">Əlavə et</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function openScheduleCellModal(data) {
            document.getElementById('scModalTitle').textContent = data.employeeName;
            document.getElementById('scModalSub').textContent = data.dateLabel;
            document.getElementById('sc_employee_id').value = data.employeeId;
            document.getElementById('sc_date').value = data.date;
            document.getElementById('sc_shift_number').value = data.shiftNumber || '1';
            document.getElementById('sc_role_slot').value = data.roleSlot || 'actor';
            document.getElementById('sc_is_branch_admin').checked = !!data.isBranchAdmin;
            document.getElementById('sc_is_substitution').checked = !!data.isSubstitution;
            document.getElementById('sc_note').value = data.note || '';
            document.getElementById('scheduleCellModal').classList.add('open');
        }
    </script>
    @endpush
@endif
