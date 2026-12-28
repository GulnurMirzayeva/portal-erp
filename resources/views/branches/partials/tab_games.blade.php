@php
    $locale = app()->getLocale();
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="mb-0">{{ __('erp.branch_tabs.games') }}</h5>
        <small class="text-muted">Oyun kataloqu portal.land saytından avtomatik götürülür (təkrar daxil edilmir).</small>
    </div>
    <span class="badge bg-light text-dark border">{{ $gamesList->count() }} oyun</span>
</div>

@if($gamesList->isEmpty())
    <div class="text-center py-4 text-muted">
        Bu filial üçün portal.land kataloqunda oyun tapılmadı.
    </div>
@else
    <div class="row g-3">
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
                $statusBadge = match ($status) {
                    'active' => 'bg-success',
                    'repair' => 'bg-warning text-dark',
                    'closed' => 'bg-danger',
                    default => 'bg-secondary',
                };
                $openIssues = $prof ? $prof->maintenanceLogs->where('status', '!=', 'resolved')->count() : 0;
            @endphp

            <div class="col-12">
                <div class="card border shadow-none">
                    <div class="card-body">
                        <div class="row g-3">
                            {{-- Sol: Şəkil + Kataloq məlumatları --}}
                            <div class="col-md-3">
                                @if(!empty($cat['cover_image_url']))
                                    <img src="{{ $cat['cover_image_url'] }}" alt="{{ $gameName }}" class="img-fluid rounded w-100" style="height: 150px; object-fit: cover;">
                                @else
                                    <div class="rounded bg-light d-flex align-items-center justify-content-center text-muted" style="height: 150px;">
                                        {{ $gameName }}
                                    </div>
                                @endif
                            </div>

                            {{-- Sağ: Detallar və ERP status --}}
                            <div class="col-md-9">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <h5 class="mb-0 fw-bold">{{ $gameName }}</h5>
                                        <span class="badge {{ $statusBadge }}">{{ __('erp.game_statuses.' . $status) }}</span>
                                        @if(($prof?->extra_actors_count ?? 0) > 0)
                                            <span class="badge bg-primary">Ştata əlavə aktyor: +{{ $prof->extra_actors_count }}</span>
                                        @endif
                                        @if($openIssues > 0)
                                            <span class="badge bg-danger">{{ $openIssues }} açıq nasazlıq</span>
                                        @endif
                                    </div>

                                    <div class="d-flex gap-2">
                                        @if($canManageGames)
                                            <button type="button" class="btn btn-outline-primary btn-sm"
                                                    onclick="document.getElementById('gameProfileForm_{{ $gid }}').classList.toggle('d-none')">
                                                ERP profili
                                            </button>
                                        @endif
                                        @if($canLogMaintenance)
                                            <button type="button" class="btn btn-outline-warning btn-sm"
                                                    onclick="document.getElementById('gameMaintBox_{{ $gid }}').classList.toggle('d-none')">
                                                Nasazlıq / Təmir
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                @if($gamePlot)
                                    <p class="small text-muted mb-2">{{ \Illuminate\Support\Str::limit(strip_tags($gamePlot), 220) }}</p>
                                @endif

                                <div class="row g-2 small text-muted">
                                    <div class="col-md-4"><strong>Müddət:</strong> {{ $cat['game_time'] ? $cat['game_time'] . ' dəq' : '—' }}</div>
                                    <div class="col-md-4"><strong>Oyunçu sayı:</strong> {{ ($cat['min_players'] ?? null) ? $cat['min_players'] . '–' . ($cat['max_players'] ?? '?') : '—' }}</div>
                                    <div class="col-md-4"><strong>Yaş:</strong> {{ $cat['age'] ?? '—' }}</div>
                                    <div class="col-md-4"><strong>Qiymət:</strong> {{ isset($cat['price_weekday']) ? $cat['price_weekday'] . ' / ' . ($cat['price_weekend'] ?? $cat['price_weekday']) . ' ₼' : '—' }}</div>
                                    <div class="col-md-4"><strong>Qorxu / Çətinlik:</strong> {{ $prof?->fear_level ?? '—' }}/5 · {{ $prof?->difficulty_level ?? '—' }}/5</div>
                                    <div class="col-md-4"><strong>Sahə / Otaq:</strong> {{ $prof?->area_sqm ? $prof->area_sqm . ' m²' : '—' }} · {{ $prof?->rooms_count ?? '—' }} otaq</div>
                                    @if(!empty($cat['languages']))
                                        <div class="col-md-6"><strong>Dillər:</strong> {{ implode(', ', (array) $cat['languages']) }}</div>
                                    @endif
                                    <div class="col-md-6"><strong>Ssenari aktyor sayı:</strong> {{ $prof?->scenario_actors_count ?? 1 }}</div>
                                </div>

                                {{-- ERP Profil Redaktə Formu --}}
                                @if($canManageGames)
                                    <div id="gameProfileForm_{{ $gid }}" class="d-none mt-3 pt-3 border-top">
                                        <form method="POST" action="{{ route('branches.games.profile.upsert', ['branch' => $branch->id, 'portalGameId' => $gid]) }}" class="row g-2">
                                            @csrf
                                            @method('PUT')
                                            <div class="col-md-3">
                                                <label class="form-label small mb-0">Status</label>
                                                <select name="status" class="form-select form-select-sm">
                                                    @foreach(\App\Models\GameErpProfile::STATUSES as $st)
                                                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ __('erp.game_statuses.' . $st) }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small mb-0">Ştata əlavə aktyor (+N)</label>
                                                <input type="number" min="0" max="10" name="extra_actors_count" value="{{ $prof?->extra_actors_count ?? 0 }}" class="form-control form-control-sm" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label small mb-0">Ssenari aktyor</label>
                                                <input type="number" min="0" max="20" name="scenario_actors_count" value="{{ $prof?->scenario_actors_count ?? 1 }}" class="form-control form-control-sm">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label small mb-0">Qorxu (1–5)</label>
                                                <input type="number" min="1" max="5" name="fear_level" value="{{ $prof?->fear_level }}" class="form-control form-control-sm">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label small mb-0">Çətinlik (1–5)</label>
                                                <input type="number" min="1" max="5" name="difficulty_level" value="{{ $prof?->difficulty_level }}" class="form-control form-control-sm">
                                            </div>

                                            <div class="col-md-3">
                                                <label class="form-label small mb-0">Kvadratura (m²)</label>
                                                <input type="number" step="0.01" name="area_sqm" value="{{ $prof?->area_sqm }}" class="form-control form-control-sm">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small mb-0">Otaq sayı</label>
                                                <input type="number" min="1" name="rooms_count" value="{{ $prof?->rooms_count }}" class="form-control form-control-sm">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small mb-0">İstifadəyə verilmə</label>
                                                <input type="date" name="launched_at" value="{{ $prof?->launched_at?->format('Y-m-d') }}" class="form-control form-control-sm">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small mb-0">Rollər (ssenari)</label>
                                                <input type="text" name="scenario_roles" value="{{ $prof?->scenario_roles }}" class="form-control form-control-sm">
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label small mb-0">Aktyor təlimatı</label>
                                                <textarea name="actor_instructions" rows="2" class="form-control form-control-sm">{{ $prof?->actor_instructions }}</textarea>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small mb-0">Hazırlıq çek-listi</label>
                                                <textarea name="prep_checklist" rows="2" class="form-control form-control-sm">{{ $prof?->prep_checklist }}</textarea>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small mb-0">Rekvizit, geyim, qrim</label>
                                                <textarea name="props_costume_makeup" rows="2" class="form-control form-control-sm">{{ $prof?->props_costume_makeup }}</textarea>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small mb-0">Texnika və elektronika</label>
                                                <textarea name="tech_electronics" rows="2" class="form-control form-control-sm">{{ $prof?->tech_electronics }}</textarea>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small mb-0">Təhlükəsizlik qaydaları</label>
                                                <textarea name="safety_rules" rows="2" class="form-control form-control-sm">{{ $prof?->safety_rules }}</textarea>
                                            </div>

                                            <div class="col-12">
                                                <button type="submit" class="btn btn-success btn-sm">Profili yadda saxla</button>
                                            </div>
                                        </form>
                                    </div>
                                @endif

                                {{-- Nasazlıq və Təmir Jurnalı --}}
                                <div id="gameMaintBox_{{ $gid }}" class="{{ $openIssues > 0 ? '' : 'd-none' }} mt-3 pt-3 border-top">
                                    <h6 class="small fw-bold mb-2">Nasazlıq və Təmir Jurnalı</h6>

                                    @if($canLogMaintenance)
                                        <form method="POST" action="{{ route('branches.games.maintenance.store', ['branch' => $branch->id, 'portalGameId' => $gid]) }}" class="row g-2 mb-3">
                                            @csrf
                                            <div class="col-md-2">
                                                <select name="type" class="form-select form-select-sm">
                                                    <option value="issue">Nasazlıq</option>
                                                    <option value="repair">Təmir</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <select name="severity" class="form-select form-select-sm">
                                                    <option value="low">Aşağı</option>
                                                    <option value="medium" selected>Orta</option>
                                                    <option value="high">Yüksək</option>
                                                    <option value="critical">Kritik</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <input type="text" name="title" class="form-control form-control-sm" placeholder="Qısa başlıq (məs. Qapı kilidi işləmir)" required>
                                            </div>
                                            <div class="col-md-3">
                                                <input type="text" name="description" class="form-control form-control-sm" placeholder="Ətraflı izah">
                                            </div>
                                            <div class="col-md-1">
                                                <button type="submit" class="btn btn-warning btn-sm w-100">+</button>
                                            </div>
                                        </form>
                                    @endif

                                    @if($prof && $prof->maintenanceLogs->isNotEmpty())
                                        <div class="list-group list-group-flush small">
                                            @foreach($prof->maintenanceLogs->take(5) as $log)
                                                <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2">
                                                    <div>
                                                        <span class="badge {{ $log->status === 'resolved' ? 'bg-success' : 'bg-danger' }} me-1">
                                                            {{ $log->status === 'resolved' ? 'Həll olunub' : 'Açıq' }}
                                                        </span>
                                                        <strong>{{ $log->title }}</strong>
                                                        @if($log->description)
                                                            — {{ $log->description }}
                                                        @endif
                                                        <div class="text-muted" style="font-size: 11px;">
                                                            {{ $log->reportedBy?->name ?: 'Sistem' }} · {{ $log->created_at?->format('d.m.Y H:i') }}
                                                        </div>
                                                    </div>

                                                    @if($canLogMaintenance && $log->status !== 'resolved')
                                                        <form method="POST" action="{{ route('branches.games.maintenance.resolve', ['branch' => $branch->id, 'log' => $log->id]) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="btn btn-outline-success btn-sm">Bağla</button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
