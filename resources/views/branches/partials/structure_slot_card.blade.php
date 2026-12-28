@if($slot['is_empty'])
    <div class="border border-dashed rounded p-2 text-center text-muted small" style="border-style: dashed !important; background: #f8fafc;">
        {{ $slot['slot_label'] }} #{{ $slot['slot_index'] }} — <em>«{{ $slot['status_label'] }}»</em>
    </div>
@else
    @php
        $badgeClass = match ($slot['status']) {
            'on_shift' => 'bg-success',
            'left' => 'bg-secondary',
            'on_vacation' => 'bg-info text-dark',
            default => 'bg-warning text-dark',
        };
    @endphp
    <div class="border rounded p-2 d-flex align-items-center justify-content-between gap-2 bg-white">
        <div class="d-flex align-items-center gap-2">
            @if(!empty($slot['photo_url']))
                <img src="{{ $slot['photo_url'] }}" alt="{{ $slot['name'] }}" class="rounded-circle" style="width: 34px; height: 34px; object-fit: cover;">
            @else
                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; font-size: 13px;">
                    {{ $slot['initials'] }}
                </div>
            @endif

            <div>
                <div class="fw-semibold small">{{ $slot['name'] }}</div>
                <div class="small text-muted">
                    {{ $slot['check_in_time'] ?? '—' }}{{ $slot['check_out_time'] ? ' – ' . $slot['check_out_time'] : '' }}
                    @if(($slot['late_minutes'] ?? 0) > 0)
                        <span class="text-danger fw-semibold ms-1">+{{ $slot['late_minutes'] }} dəq</span>
                    @endif
                </div>
            </div>
        </div>

        <span class="badge {{ $badgeClass }}">{{ $slot['status_label'] }}</span>
    </div>
@endif
