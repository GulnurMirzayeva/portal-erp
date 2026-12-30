@php
    $locale = app()->getLocale();
@endphp

<style>
    .gm-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
    .gm-head h3 { font-size: 17px; font-weight: 800; color: #0f172a; margin: 0 0 2px 0; }
    .gm-head p { font-size: 12.5px; color: #64748b; margin: 0; }
    .gm-list { display: flex; flex-direction: column; gap: 16px; }

    .gm-card {
        border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px;
        background: #ffffff; transition: border-color 0.16s, box-shadow 0.16s;
    }
    .gm-card:hover { border-color: #cbd5e1; box-shadow: 0 6px 18px rgba(15, 23, 42, 0.04); }

    .gm-row { display: grid; grid-template-columns: 210px minmax(0, 1fr); gap: 18px; align-items: start; }
    @media (max-width: 780px) { .gm-row { grid-template-columns: 1fr; } }

    .gm-img { width: 100%; height: 148px; border-radius: 12px; overflow: hidden; background: linear-gradient(135deg, #143826, #1e4d35); }
    .gm-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .gm-img-empty { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,0.7); font-weight: 700; font-size: 14px; }

    .gm-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 8px; }
    .gm-title-wrap { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .gm-title { font-size: 16px; font-weight: 800; color: #0f172a; margin: 0; }

    .gm-badge { padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
    .gm-st-active { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .gm-st-repair { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .gm-st-closed { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .gm-st-preparing { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
    .gm-badge-extra { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .gm-badge-issue { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .gm-badge-primary { background: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; }
    .gm-badge-linked { background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; }

    .gm-plot { font-size: 12.5px; color: #64748b; margin: 0 0 12px 0; line-height: 1.5; }
    .gm-specs {
        display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px 16px;
        background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 12px; padding: 11px 14px;
        font-size: 12px; color: #64748b;
    }
    @media (max-width: 640px) { .gm-specs { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .gm-specs strong { color: #0f172a; font-weight: 700; }

    .gm-subbox { margin-top: 16px; padding-top: 16px; border-top: 1px solid #e2e8f0; }
    .gm-maint-item {
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fafcfb;
        margin-bottom: 8px; font-size: 12.5px;
    }
    .gm-maint-meta { font-size: 11px; color: #94a3b8; margin-top: 2px; }
</style>

<div class="gm-head">
    <div>
        <h3>{{ __('erp.branch_tabs.games') }}</h3>
        <p>Oyun kataloqu portal.land saytından avtomatik götürülür (təkrar daxil edilmir).</p>
    </div>
    <span class="bp-pill bp-pill-gray">
        @if(($roomSummary['linked_games_count'] ?? 0) > 0)
            {{ $gamesList->count() }} oyun ({{ $roomSummary['physical_rooms_count'] }} fiziki otaq)
        @else
            {{ $gamesList->count() }} oyun
        @endif
    </span>
</div>

@if($gamesList->isEmpty())
    <div class="bp-placeholder">Bu filial üçün portal.land kataloqunda oyun tapılmadı.</div>
@else
    <div class="gm-list">
        @foreach($gamesList as $item)
            @php
                $gid = $item['portal_game_id'];
                $cat = $item['catalog'];
                $prof = $item['profile'];
                $gameName = $locale === 'ru'
                    ? ($cat['name_ru'] ?? $cat['name'] ?? ('Oyun #' . $gid))
                    : ($cat['name_az'] ?? $cat['name'] ?? ('Oyun #' . $gid));
                $gamePlot = $locale === 'ru'
                    ? ($cat['content_ru'] ?? $cat['content_az'] ?? null)
                    : ($cat['content_az'] ?? null);
                $status = $prof?->status ?? 'active';
                $statusClass = match ($status) {
                    'active' => 'gm-st-active',
                    'repair' => 'gm-st-repair',
                    'closed' => 'gm-st-closed',
                    default => 'gm-st-preparing',
                };
                $openIssues = $prof ? $prof->maintenanceLogs->where('status', '!=', 'resolved')->count() : 0;
                $roomInfo = $roomSummary['room_map'][$gid] ?? null;
            @endphp

            <div class="gm-card">
                <div class="gm-row">
                    <div class="gm-img">
                        @if(!empty($cat['cover_image_url']))
                            <img src="{{ $cat['cover_image_url'] }}" alt="{{ $gameName }}">
                        @else
                            <div class="gm-img-empty">{{ $gameName }}</div>
                        @endif
                    </div>

                    <div>
                        <div class="gm-top">
                            <div class="gm-title-wrap">
                                <h4 class="gm-title">{{ $gameName }}</h4>
                                <span class="gm-badge {{ $statusClass }}">{{ __('erp.game_statuses.' . $status) }}</span>
                                @if($roomInfo && ($roomInfo['group_size'] ?? 1) > 1)
                                    @if($roomInfo['is_primary'])
                                        <span class="gm-badge gm-badge-primary" title="Bu otaqdakı əlaqəli oyunlar ştatda 1 fiziki otaq kimi sayılır">
                                            Əsas oyun · eyni otaq: {{ implode(', ', $roomInfo['peer_names']) }}
                                        </span>
                                    @else
                                        <span class="gm-badge gm-badge-linked" title="Eyni kvest otağı olduğu üçün ştat hesabında ayrı oyun kimi sayılmır">
                                            Əlaqəli oyun ({{ $roomInfo['primary_game_name'] }}) · ştatda ayrı sayılmır
                                        </span>
                                    @endif
                                @endif
                                @if(($prof?->extra_actors_count ?? 0) > 0)
                                    <span class="gm-badge gm-badge-extra">Ştata əlavə aktyor: +{{ $prof->extra_actors_count }}</span>
                                @endif
                                @if($openIssues > 0)
                                    <span class="gm-badge gm-badge-issue">{{ $openIssues }} açıq nasazlıq</span>
                                @endif
                            </div>

                            <div class="bp-actions">
                                @if($canManageGames)
                                    <button type="button" class="bp-btn bp-btn-sm bp-btn-outline"
                                            onclick="document.getElementById('gameProfileForm_{{ $gid }}').classList.toggle('bp-hidden')">
                                        ERP profili
                                    </button>
                                @endif
                                @if($canLogMaintenance)
                                    <button type="button" class="bp-btn bp-btn-sm bp-btn-warn"
                                            onclick="document.getElementById('gameMaintBox_{{ $gid }}').classList.toggle('bp-hidden')">
                                        Nasazlıq / Təmir
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if($gamePlot)
                            <p class="gm-plot">{{ \Illuminate\Support\Str::limit(strip_tags($gamePlot), 220) }}</p>
                        @endif

                        <div class="gm-specs">
                            <div>Müddət: <strong>{{ !empty($cat['game_time']) ? $cat['game_time'] . ' dəq' : '—' }}</strong></div>
                            <div>Oyunçu: <strong>{{ ($cat['min_players'] ?? null) ? $cat['min_players'] . '–' . ($cat['max_players'] ?? '?') : '—' }}</strong></div>
                            <div>Yaş: <strong>{{ $cat['age'] ?? '—' }}</strong></div>
                            <div>Qiymət: <strong>{{ isset($cat['price_weekday']) ? $cat['price_weekday'] . ' / ' . ($cat['price_weekend'] ?? $cat['price_weekday']) . ' ₼' : '—' }}</strong></div>
                            <div>Qorxu / Çətinlik: <strong>{{ $prof?->fear_level ?? '—' }}/5 · {{ $prof?->difficulty_level ?? '—' }}/5</strong></div>
                            <div>Sahə / Otaq: <strong>{{ $prof?->area_sqm ? $prof->area_sqm . ' m²' : '—' }} · {{ $prof?->rooms_count ?? '—' }} otaq</strong></div>
                            <div>Ssenari aktyor: <strong>{{ $prof?->scenario_actors_count ?? 1 }}</strong></div>
                            @if(!empty($cat['languages']))
                                <div style="grid-column: span 2;">Dillər: <strong>{{ implode(', ', (array) $cat['languages']) }}</strong></div>
                            @endif
                        </div>

                        {{-- ERP Profil Redaktə Formu --}}
                        @if($canManageGames)
                            <div id="gameProfileForm_{{ $gid }}" class="gm-subbox bp-hidden">
                                <form method="POST" action="{{ route('branches.games.profile.upsert', ['branch' => $branch->id, 'portalGameId' => $gid]) }}" class="bp-form-grid">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <label class="bp-label">Status</label>
                                        <select name="status" class="bp-select">
                                            @foreach(\App\Models\GameErpProfile::STATUSES as $st)
                                                <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ __('erp.game_statuses.' . $st) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="bp-label">Ştata əlavə aktyor (+N)</label>
                                        <input type="number" min="0" max="10" name="extra_actors_count" value="{{ $prof?->extra_actors_count ?? 0 }}" class="bp-input" required>
                                    </div>
                                    <div>
                                        <label class="bp-label">Ssenari aktyor sayı</label>
                                        <input type="number" min="0" max="20" name="scenario_actors_count" value="{{ $prof?->scenario_actors_count ?? 1 }}" class="bp-input">
                                    </div>
                                    <div>
                                        <label class="bp-label">İstifadəyə verilmə</label>
                                        <input type="date" name="launched_at" value="{{ $prof?->launched_at?->format('Y-m-d') }}" class="bp-input">
                                    </div>

                                    <div>
                                        <label class="bp-label">Qorxu (1–5)</label>
                                        <input type="number" min="1" max="5" name="fear_level" value="{{ $prof?->fear_level }}" class="bp-input">
                                    </div>
                                    <div>
                                        <label class="bp-label">Çətinlik (1–5)</label>
                                        <input type="number" min="1" max="5" name="difficulty_level" value="{{ $prof?->difficulty_level }}" class="bp-input">
                                    </div>
                                    <div>
                                        <label class="bp-label">Kvadratura (m²)</label>
                                        <input type="number" step="0.01" name="area_sqm" value="{{ $prof?->area_sqm }}" class="bp-input">
                                    </div>
                                    <div>
                                        <label class="bp-label">Otaq sayı</label>
                                        <input type="number" min="1" name="rooms_count" value="{{ $prof?->rooms_count }}" class="bp-input">
                                    </div>

                                    <div class="bp-col-2">
                                        <label class="bp-label">Aktyor təlimatı</label>
                                        <textarea name="actor_instructions" rows="2" class="bp-textarea">{{ $prof?->actor_instructions }}</textarea>
                                    </div>
                                    <div class="bp-col-2">
                                        <label class="bp-label">Hazırlıq çek-listi</label>
                                        <textarea name="prep_checklist" rows="2" class="bp-textarea">{{ $prof?->prep_checklist }}</textarea>
                                    </div>
                                    <div class="bp-col-2">
                                        <label class="bp-label">Rekvizit, geyim, qrim</label>
                                        <textarea name="props_costume_makeup" rows="2" class="bp-textarea">{{ $prof?->props_costume_makeup }}</textarea>
                                    </div>
                                    <div class="bp-col-2">
                                        <label class="bp-label">Texnika və elektronika</label>
                                        <textarea name="tech_electronics" rows="2" class="bp-textarea">{{ $prof?->tech_electronics }}</textarea>
                                    </div>
                                    <div class="bp-col-full">
                                        <label class="bp-label">Təhlükəsizlik qaydaları</label>
                                        <textarea name="safety_rules" rows="2" class="bp-textarea">{{ $prof?->safety_rules }}</textarea>
                                    </div>

                                    <div class="bp-col-full">
                                        <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">Profili yadda saxla</button>
                                    </div>
                                </form>
                            </div>
                        @endif

                        {{-- Nasazlıq və Təmir Jurnalı --}}
                        <div id="gameMaintBox_{{ $gid }}" class="gm-subbox {{ $openIssues > 0 ? '' : 'bp-hidden' }}">
                            <div style="font-size: 13px; font-weight: 800; color: #0f172a; margin-bottom: 10px;">Nasazlıq və Təmir Jurnalı</div>

                            @if($canLogMaintenance)
                                <form method="POST" action="{{ route('branches.games.maintenance.store', ['branch' => $branch->id, 'portalGameId' => $gid]) }}" class="bp-form-grid" style="margin-bottom: 12px;">
                                    @csrf
                                    <div>
                                        <select name="type" class="bp-select">
                                            <option value="issue">Nasazlıq</option>
                                            <option value="repair">Təmir</option>
                                        </select>
                                    </div>
                                    <div>
                                        <select name="severity" class="bp-select">
                                            <option value="low">Aşağı</option>
                                            <option value="medium" selected>Orta</option>
                                            <option value="high">Yüksək</option>
                                            <option value="critical">Kritik</option>
                                        </select>
                                    </div>
                                    <div class="bp-col-2">
                                        <input type="text" name="title" class="bp-input" placeholder="Başlıq (məs. Qapı kilidi işləmir)" required>
                                    </div>
                                    <div class="bp-col-2" style="grid-column: span 3;">
                                        <input type="text" name="description" class="bp-input" placeholder="Ətraflı izah">
                                    </div>
                                    <div>
                                        <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary" style="width: 100%; height: 38px;">Əlavə et</button>
                                    </div>
                                </form>
                            @endif

                            @if($prof && $prof->maintenanceLogs->isNotEmpty())
                                @foreach($prof->maintenanceLogs->take(5) as $log)
                                    <div class="gm-maint-item">
                                        <div>
                                            <span class="gm-badge {{ $log->status === 'resolved' ? 'gm-st-active' : 'gm-badge-issue' }}" style="margin-right: 6px;">
                                                {{ $log->status === 'resolved' ? 'Həll olunub' : 'Açıq' }}
                                            </span>
                                            <strong style="color: #0f172a;">{{ $log->title }}</strong>
                                            @if($log->description)
                                                <span style="color: #64748b;">— {{ $log->description }}</span>
                                            @endif
                                            <div class="gm-maint-meta">
                                                {{ $log->reportedBy?->name ?: 'Sistem' }} · {{ $log->created_at?->format('d.m.Y H:i') }}
                                            </div>
                                        </div>

                                        @if($canLogMaintenance && $log->status !== 'resolved')
                                            <form method="POST" action="{{ route('branches.games.maintenance.resolve', ['branch' => $branch->id, 'log' => $log->id]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">Bağla</button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
