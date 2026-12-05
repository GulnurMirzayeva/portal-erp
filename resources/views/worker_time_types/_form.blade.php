@push('css')
<style>
    .att-top-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 20px 24px;
        margin-bottom: 22px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .att-top-title {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 3px 0;
    }
    .att-top-desc {
        font-size: 13px;
        color: #64748b;
        margin: 0;
    }
    .settings-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 22px 24px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        margin-bottom: 20px;
    }
    .settings-card-header {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 18px;
        padding-bottom: 12px;
        border-bottom: 1px dashed #e2e8f0;
    }
    .settings-icon-badge {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .badge-emerald { background: #ecfdf5; color: #107c41; border: 1.5px solid #a7f3d0; }
    .badge-blue    { background: #eff6ff; color: #2563eb; border: 1.5px solid #bfdbfe; }
    .badge-amber   { background: #fffbeb; color: #d97706; border: 1.5px solid #fde68a; }
    .settings-title {
        font-size: 15.5px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 3px 0;
    }
    .settings-desc {
        font-size: 12.5px;
        color: #64748b;
        margin: 0;
        line-height: 1.4;
    }

    .form-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }
    .form-grid-3 {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 16px;
    }
    @media (max-width: 720px) {
        .form-grid-2, .form-grid-3 { grid-template-columns: 1fr; }
    }
    .form-field-group {
        display: flex;
        flex-direction: column;
        width: 100%;
    }
    .att-field-label {
        font-size: 11.5px;
        font-weight: 700;
        color: #334155;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }
    .att-field-label .req {
        color: #ef4444;
    }
    .att-input, .att-select, .att-textarea {
        width: 100%;
        padding: 10px 13px;
        border: 1.5px solid #cbd5e1;
        border-radius: 11px;
        font-size: 13.5px;
        font-weight: 500;
        color: #0f172a;
        background: #f8fafc;
        transition: all 0.2s;
        outline: none;
        box-sizing: border-box;
    }
    .att-input, .att-select {
        height: 42px;
    }
    .att-input:focus, .att-select:focus, .att-textarea:focus {
        background: #ffffff;
        border-color: #107c41;
        box-shadow: 0 0 0 3px rgba(16, 124, 65, 0.12);
    }
    .field-hint {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 5px;
    }
    .field-error {
        font-size: 12px;
        color: #dc2626;
        font-weight: 600;
        margin-top: 5px;
    }

    /* Mode Selector Cards */
    .mode-selector-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
        margin-bottom: 18px;
    }
    @media (max-width: 640px) {
        .mode-selector-grid { grid-template-columns: 1fr; }
    }
    .mode-card {
        border: 2px solid #e2e8f0;
        border-radius: 14px;
        padding: 15px 16px;
        cursor: pointer;
        background: #f8fafc;
        transition: all 0.18s;
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .mode-card:hover {
        border-color: #94a3b8;
        background: #ffffff;
    }
    .mode-card.is-selected {
        border-color: #107c41;
        background: #ecfdf5;
        box-shadow: 0 4px 12px rgba(16, 124, 65, 0.1);
    }
    .mode-card input[type="radio"] {
        margin-top: 3px;
        accent-color: #107c41;
        width: 17px;
        height: 17px;
        flex-shrink: 0;
    }
    .mode-card-title {
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 3px;
    }
    .mode-card-desc {
        font-size: 12px;
        color: #64748b;
        line-height: 1.4;
    }

    /* Toggle Rows */
    .toggle-list {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
    }
    @media (max-width: 720px) {
        .toggle-list { grid-template-columns: 1fr; }
    }
    .toggle-item {
        border: 1.5px solid #e2e8f0;
        border-radius: 13px;
        padding: 13px 15px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: #f8fafc;
        cursor: pointer;
    }
    .toggle-item-title {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
    }
    .toggle-item-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 2px;
    }
    .att-switch {
        width: 42px;
        height: 24px;
        accent-color: #107c41;
        cursor: pointer;
        flex-shrink: 0;
    }

    /* Swatches */
    .color-swatch-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 8px;
    }
    .color-swatch {
        width: 24px;
        height: 24px;
        border-radius: 7px;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 1.5px #cbd5e1;
        cursor: pointer;
        transition: transform 0.12s;
    }
    .color-swatch:hover {
        transform: scale(1.12);
    }

    /* Live Preview Box */
    .preview-strip {
        background: #f8fafc;
        border: 1.5px dashed #cbd5e1;
        border-radius: 14px;
        padding: 14px 18px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }
    .preview-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 46px;
        padding: 5px 12px;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 800;
        color: #ffffff;
    }

    .att-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        font-size: 13px;
        font-weight: 700;
        height: 42px;
        padding: 0 18px;
        border-radius: 12px;
        cursor: pointer;
        border: 1.5px solid transparent;
        transition: all 0.2s;
        text-decoration: none !important;
        white-space: nowrap;
    }
    .att-btn-primary {
        background: #107c41;
        color: #ffffff !important;
        border-color: #0d6334;
        box-shadow: 0 4px 12px rgba(16, 124, 65, 0.22);
    }
    .att-btn-primary:hover {
        background: #0d6334;
    }
    .att-btn-outline {
        background: #ffffff;
        color: #334155 !important;
        border-color: #cbd5e1;
    }
    .att-btn-outline:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .untimed-notice {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        font-size: 13px;
        color: #475569;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .duration-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        padding: 5px 12px;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 700;
        margin-top: 12px;
    }
</style>
@endpush

@php
    $hasTimeValue = old('has_time', $timeType->has_time ? '1' : '0');
    $isTimed = (string) $hasTimeValue === '1';
    $selectedBranchId = old('attendance_branch_id', $timeType->attendance_branch_id);
    $badgeColor = old('badge_color', $timeType->badge_color ?: '#107c41');
    $isEdit = $timeType->exists;
@endphp

@if($errors->any())
    <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 14px; padding: 14px 18px; margin-bottom: 18px; font-size: 13px; font-weight: 600;">
        <div style="font-weight: 800; margin-bottom: 4px;">Zəhmət olmasa aşağıdakı xətaları düzəldin:</div>
        <ul style="margin: 0; padding-left: 18px;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Live Tabel Preview --}}
<div class="preview-strip">
    <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
        <span style="font-size: 11.5px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Tabel Önizləməsi:</span>
        <span id="previewBadge" class="preview-badge" style="background: {{ $badgeColor }};">{{ old('short_code', $timeType->short_code ?: 'S1') }}</span>
        <span id="previewName" style="font-size: 14px; font-weight: 800; color: #0f172a;">{{ old('name', $timeType->name ?: 'Yeni İş Vaxtı Tipi') }}</span>
        <span id="previewTime" style="font-size: 12.5px; font-weight: 700; color: #1d4ed8; background: #eff6ff; border: 1px solid #bfdbfe; padding: 3px 10px; border-radius: 8px;"></span>
    </div>
    <span id="previewBranch" style="font-size: 12px; font-weight: 700; color: #475569;"></span>
</div>

{{-- Card 1: Əsas Məlumatlar --}}
<div class="settings-card">
    <div class="settings-card-header">
        <div class="settings-icon-badge badge-emerald">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
        </div>
        <div>
            <h6 class="settings-title">Əsas Məlumatlar və Filial Əhatəsi</h6>
            <p class="settings-desc">İş vaxtı tipinin adını, tabeldə görünəcək qısa kodunu və hansı filiala aid olduğunu təyin edin.</p>
        </div>
    </div>

    <div class="form-grid-2" style="margin-bottom: 16px;">
        <div class="form-field-group">
            <label class="att-field-label" for="inputName">İş Vaxtı / Smen Adı <span class="req">*</span></label>
            <input type="text" id="inputName" name="name" value="{{ old('name', $timeType->name) }}"
                   class="att-input" placeholder="Məs: 1-ci Smen, Full Time, Off, Məzuniyyət" required>
            @error('name') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-field-group">
            <label class="att-field-label" for="inputShortCode">Tabel Qısa Kodu <span class="req">*</span></label>
            <input type="text" id="inputShortCode" name="short_code" value="{{ old('short_code', $timeType->short_code) }}"
                   class="att-input" placeholder="Məs: S1, S2, Full, Off, M, İ, X" maxlength="30" required>
            <div class="field-hint">Aylıq filial tabelində gün xanasının içində görünəcək qısa işarə.</div>
            @error('short_code') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="form-grid-3" style="margin-bottom: 16px;">
        <div class="form-field-group">
            <label class="att-field-label" for="selectBranch">Filial Seçimi (İxtiyari)</label>
            <select id="selectBranch" name="attendance_branch_id" class="att-select">
                <option value="">Bütün filiallar (Ümumi)</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" {{ (string)$selectedBranchId === (string)$branch->id ? 'selected' : '' }}>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>
            <div class="field-hint">Boş buraxsanız bütün filiallara aid ediləcək; filial seçsəniz yalnız həmin filiala.</div>
            @error('attendance_branch_id') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-field-group">
            <label class="att-field-label" for="inputSortOrder">Sıralama Nömrəsi <span class="req">*</span></label>
            <input type="number" id="inputSortOrder" name="sort_order" value="{{ old('sort_order', $timeType->sort_order ?: 10) }}"
                   class="att-input" min="1" max="9999" required>
            <div class="field-hint">Siyahı və seçim menyularında göstərilmə sırası.</div>
            @error('sort_order') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-field-group">
            <label class="att-field-label" for="inputBadgeColor">Tabel / Badge Rəngi</label>
            <div style="display: flex; align-items: center; gap: 8px;">
                <input type="color" id="colorPicker" value="{{ $badgeColor }}" style="width: 44px; height: 42px; padding: 3px; border: 1.5px solid #cbd5e1; border-radius: 11px; background: #ffffff; cursor: pointer;">
                <input type="text" id="inputBadgeColor" name="badge_color" value="{{ $badgeColor }}" class="att-input" placeholder="#107c41" maxlength="7">
            </div>
            <div class="color-swatch-row">
                @foreach(['#107c41', '#2563eb', '#7c3aed', '#0891b2', '#d97706', '#dc2626', '#64748b', '#db2777'] as $hex)
                    <button type="button" class="color-swatch" style="background: {{ $hex }};" onclick="setBadgeColor('{{ $hex }}')" title="{{ $hex }}"></button>
                @endforeach
            </div>
            @error('badge_color') <div class="field-error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="form-field-group">
        <label class="att-field-label" for="inputDescription">Qısa Qeyd / İzah (İxtiyari)</label>
        <textarea id="inputDescription" name="description" rows="2" class="att-textarea" placeholder="Məs: 28 Mall həftəsonu 1-ci smen qrafiki...">{{ old('description', $timeType->description) }}</textarea>
        @error('description') <div class="field-error">{{ $message }}</div> @enderror
    </div>
</div>

{{-- Card 2: Saatlı / Saatsız Rejimi --}}
<div class="settings-card">
    <div class="settings-card-header">
        <div class="settings-icon-badge badge-blue">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
        </div>
        <div>
            <h6 class="settings-title">Saat Rejimi (Saatlı Smen yoxsa Saatsız Status?)</h6>
            <p class="settings-desc">Bəzi tiplərin konkret başlama-bitmə saatı olur (Smenlər), bəziləri isə saatsız olur (Off, Məzuniyyət, İcazəli, Xəstəlik).</p>
        </div>
    </div>

    <div class="mode-selector-grid">
        <label class="mode-card {{ $isTimed ? 'is-selected' : '' }}" id="modeCardTimed">
            <input type="radio" name="has_time" value="1" {{ $isTimed ? 'checked' : '' }} onchange="handleHasTimeChange(true)">
            <div>
                <div class="mode-card-title">Saatlı Tip (İş Smeni)</div>
                <div class="mode-card-desc">Başlama və bitmə saatı, eləcə də gecikmə bağışlama dəqiqəsi təyin olunur. QR gecikmə/tez çıxma bu saata görə yoxlanacaq.</div>
            </div>
        </label>

        <label class="mode-card {{ !$isTimed ? 'is-selected' : '' }}" id="modeCardUntimed">
            <input type="radio" name="has_time" value="0" {{ !$isTimed ? 'checked' : '' }} onchange="handleHasTimeChange(false)">
            <div>
                <div class="mode-card-title">Saatsız Tip (Tabel Statusu)</div>
                <div class="mode-card-desc">Saat aralığı yoxdur. Off (istirahət), Məzuniyyət, İcazəli, Bülleten kimi tabel qeydləri üçün istifadə olunur.</div>
            </div>
        </label>
    </div>

    <div id="timedFieldsBox" style="{{ $isTimed ? '' : 'display: none;' }}">
        <div class="form-grid-3">
            <div class="form-field-group">
                <label class="att-field-label" for="inputStartTime">Həftəiçi Başlama (B.e – Cümə) <span class="req">*</span></label>
                <input type="time" id="inputStartTime" name="start_time" value="{{ old('start_time', $timeType->start_time ?: '10:00') }}" class="att-input">
                @error('start_time') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-field-group">
                <label class="att-field-label" for="inputEndTime">Həftəiçi Bitmə <span class="req">*</span></label>
                <input type="time" id="inputEndTime" name="end_time" value="{{ old('end_time', $timeType->end_time ?: '19:00') }}" class="att-input">
                <div class="field-hint">Gecəyarısını keçən smenlər də dəstəklənir (məs: 22:00 – 06:00).</div>
                @error('end_time') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-field-group">
                <label class="att-field-label" for="inputGrace">Gecikmə Bağışlama (Dəqiqə)</label>
                <input type="number" id="inputGrace" name="grace_period_minutes" value="{{ old('grace_period_minutes', $timeType->grace_period_minutes ?? 15) }}"
                       class="att-input" min="0" max="240" placeholder="15">
                <div class="field-hint">Bu dəqiqəni keçdikdən sonra QR girişdə izahat tələb olunacaq.</div>
                @error('grace_period_minutes') <div class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div id="durationPreview" class="duration-pill" style="display: none;"></div>

        <div class="form-grid-2" style="margin-top: 16px; padding-top: 16px; border-top: 1px dashed #e2e8f0;">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px;">
                <div class="att-field-label" style="margin-bottom: 8px; color: #1d4ed8;">Həftəsonu Saatı (Şənbə – Bazar · İxtiyari)</div>
                <div class="form-grid-2" style="gap: 10px;">
                    <div class="form-field-group">
                        <input type="time" name="weekend_start_time" value="{{ old('weekend_start_time', $timeType->weekend_start_time) }}" class="att-input" aria-label="Həftəsonu başlama">
                        @error('weekend_start_time') <div class="field-error">{{ $message }}</div> @enderror
                    </div>
                    <div class="form-field-group">
                        <input type="time" name="weekend_end_time" value="{{ old('weekend_end_time', $timeType->weekend_end_time) }}" class="att-input" aria-label="Həftəsonu bitmə">
                        @error('weekend_end_time') <div class="field-error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="field-hint">Boş buraxsanız, həftəiçi saatı tətbiq olunacaq.</div>
            </div>

            <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: 14px;">
                <div class="att-field-label" style="margin-bottom: 8px; color: #b45309;">Bayram Günü Saatı (İxtiyari)</div>
                <div class="form-grid-2" style="gap: 10px;">
                    <div class="form-field-group">
                        <input type="time" name="holiday_start_time" value="{{ old('holiday_start_time', $timeType->holiday_start_time) }}" class="att-input" aria-label="Bayram başlama">
                        @error('holiday_start_time') <div class="field-error">{{ $message }}</div> @enderror
                    </div>
                    <div class="form-field-group">
                        <input type="time" name="holiday_end_time" value="{{ old('holiday_end_time', $timeType->holiday_end_time) }}" class="att-input" aria-label="Bayram bitmə">
                        @error('holiday_end_time') <div class="field-error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="field-hint">Bayram günləri saytdan oxunur. Boş qalsa həftəsonu (yoxdursa həftəiçi) saatı işləyir.</div>
            </div>
        </div>
    </div>

    <div id="untimedNoticeBox" class="untimed-notice" style="{{ !$isTimed ? '' : 'display: none;' }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
        <span>Saatsız tip seçildiyi üçün başlama/bitmə saatı və gecikmə bağışlama vaxtı boş saxlanılacaq. Bu tip aylıq tabeldə gün statusu kimi görünəcək.</span>
    </div>
</div>

{{-- Card 3: Tabel & Maaş Davranışı --}}
<div class="settings-card">
    <div class="settings-card-header">
        <div class="settings-icon-badge badge-amber">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
        </div>
        <div>
            <h6 class="settings-title">Tabel və Maaş Davranışı</h6>
            <p class="settings-desc">Bu tipin aylıq iş günləri sayına və əməkhaqqı hesablanmasına necə təsir edəcəyini seçin.</p>
        </div>
    </div>

    <div class="toggle-list">
        <label class="toggle-item">
            <div>
                <div class="toggle-item-title">İş günü sayılır</div>
                <div class="toggle-item-sub">Tabeldə işlənmiş gün kimi hesablanır</div>
            </div>
            <input type="hidden" name="is_working_day" value="0">
            <input type="checkbox" id="chkWorkingDay" name="is_working_day" value="1" class="att-switch"
                   {{ old('is_working_day', $timeType->is_working_day ? '1' : '0') == '1' ? 'checked' : '' }}>
        </label>

        <label class="toggle-item">
            <div>
                <div class="toggle-item-title">Ödənişlidir</div>
                <div class="toggle-item-sub">Maaş hesablamasına müsbət daxildir</div>
            </div>
            <input type="hidden" name="is_paid" value="0">
            <input type="checkbox" id="chkPaid" name="is_paid" value="1" class="att-switch"
                   {{ old('is_paid', $timeType->is_paid ? '1' : '0') == '1' ? 'checked' : '' }}>
        </label>

        <label class="toggle-item">
            <div>
                <div class="toggle-item-title">Aktivdir</div>
                <div class="toggle-item-sub">QR və Tabel seçimlərində görünür</div>
            </div>
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="chkActive" name="is_active" value="1" class="att-switch"
                   {{ old('is_active', $timeType->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>
        </label>
    </div>
</div>

@push('scripts')
<script>
const isEditMode = {{ $isEdit ? 'true' : 'false' }};

function setBadgeColor(hex) {
    document.getElementById('inputBadgeColor').value = hex;
    document.getElementById('colorPicker').value = hex;
    updatePreview();
}

function handleHasTimeChange(isTimed) {
    const timedBox = document.getElementById('timedFieldsBox');
    const untimedBox = document.getElementById('untimedNoticeBox');
    const cardTimed = document.getElementById('modeCardTimed');
    const cardUntimed = document.getElementById('modeCardUntimed');
    const startInput = document.getElementById('inputStartTime');
    const endInput = document.getElementById('inputEndTime');
    const chkWorking = document.getElementById('chkWorkingDay');

    if (isTimed) {
        timedBox.style.display = '';
        untimedBox.style.display = 'none';
        cardTimed.classList.add('is-selected');
        cardUntimed.classList.remove('is-selected');
        startInput.required = true;
        endInput.required = true;
        if (!isEditMode && chkWorking) {
            chkWorking.checked = true;
        }
    } else {
        timedBox.style.display = 'none';
        untimedBox.style.display = '';
        cardTimed.classList.remove('is-selected');
        cardUntimed.classList.add('is-selected');
        startInput.required = false;
        endInput.required = false;
        if (!isEditMode && chkWorking) {
            chkWorking.checked = false;
        }
    }

    updatePreview();
}

function calcDurationText(start, end) {
    if (!start || !end) return '';
    const [sh, sm] = start.split(':').map(Number);
    const [eh, em] = end.split(':').map(Number);
    if (isNaN(sh) || isNaN(sm) || isNaN(eh) || isNaN(em)) return '';

    let s = sh * 60 + sm;
    let e = eh * 60 + em;
    if (s === e) return '';

    let overnight = false;
    if (e < s) {
        e += 24 * 60;
        overnight = true;
    }

    const diff = e - s;
    const h = Math.floor(diff / 60);
    const m = diff % 60;
    let label = '';
    if (h > 0 && m > 0) label = `${h} saat ${m} dəq`;
    else if (h > 0) label = `${h} saat`;
    else label = `${m} dəq`;

    return overnight ? `Müddət: ${label} (gecəyarısını keçən smen)` : `Müddət: ${label}`;
}

function updatePreview() {
    const name = document.getElementById('inputName').value.trim() || 'Yeni İş Vaxtı Tipi';
    const code = document.getElementById('inputShortCode').value.trim() || 'S1';
    const color = document.getElementById('inputBadgeColor').value.trim() || '#107c41';
    const branchSel = document.getElementById('selectBranch');
    const branchText = branchSel.options[branchSel.selectedIndex]?.text || 'Bütün filiallar';
    const isTimed = document.querySelector('input[name="has_time"]:checked')?.value === '1';
    const start = document.getElementById('inputStartTime').value;
    const end = document.getElementById('inputEndTime').value;

    const previewBadge = document.getElementById('previewBadge');
    const previewName = document.getElementById('previewName');
    const previewTime = document.getElementById('previewTime');
    const previewBranch = document.getElementById('previewBranch');
    const durationEl = document.getElementById('durationPreview');

    previewBadge.textContent = code;
    if (/^#[0-9a-fA-F]{6}$/.test(color)) {
        previewBadge.style.background = color;
    }
    previewName.textContent = name;
    previewBranch.textContent = 'Filial: ' + branchText;

    if (isTimed) {
        previewTime.textContent = (start && end) ? `${start} – ${end}` : 'Saat seçilməyib';
        previewTime.style.background = '#eff6ff';
        previewTime.style.color = '#1d4ed8';
        previewTime.style.borderColor = '#bfdbfe';

        const dur = calcDurationText(start, end);
        if (dur) {
            durationEl.textContent = dur;
            durationEl.style.display = 'inline-flex';
        } else {
            durationEl.style.display = 'none';
        }
    } else {
        previewTime.textContent = 'Saatsız status';
        previewTime.style.background = '#f1f5f9';
        previewTime.style.color = '#475569';
        previewTime.style.borderColor = '#cbd5e1';
        durationEl.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    ['inputName', 'inputShortCode', 'inputBadgeColor', 'selectBranch', 'inputStartTime', 'inputEndTime'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', updatePreview);
            el.addEventListener('change', updatePreview);
        }
    });

    const picker = document.getElementById('colorPicker');
    if (picker) {
        picker.addEventListener('input', (e) => {
            document.getElementById('inputBadgeColor').value = e.target.value;
            updatePreview();
        });
    }

    const isTimedInit = document.querySelector('input[name="has_time"]:checked')?.value === '1';
    document.getElementById('inputStartTime').required = isTimedInit;
    document.getElementById('inputEndTime').required = isTimedInit;
    updatePreview();
});
</script>
@endpush
