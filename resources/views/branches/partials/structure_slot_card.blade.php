@if($slot['is_empty'])
    <div class="st-slot-empty">
        {{ $slot['slot_label'] }} #{{ $slot['slot_index'] }} — <em>«{{ $slot['status_label'] }}»</em>
    </div>
@else
    @php
        $pillClass = match ($slot['status']) {
            'on_shift' => 'st-pill-on',
            'left' => 'st-pill-left',
            'on_vacation' => 'st-pill-vac',
            default => 'st-pill-abs',
        };
    @endphp
    <div class="st-slot-filled">
        <div class="st-slot-left">
            <div class="st-avatar">
                @if(!empty($slot['photo_url']))
                    <img src="{{ $slot['photo_url'] }}" alt="{{ $slot['name'] }}">
                @else
                    {{ $slot['initials'] }}
                @endif
            </div>
            <div style="min-width: 0;">
                <div class="st-emp-name">{{ $slot['name'] }}</div>
                <div class="st-emp-time">
                    {{ $slot['check_in_time'] ?? '—' }}{{ $slot['check_out_time'] ? ' – ' . $slot['check_out_time'] : '' }}
                    @if(($slot['late_minutes'] ?? 0) > 0)
                        <span class="st-late">+{{ $slot['late_minutes'] }} dəq</span>
                    @endif
                </div>
            </div>
        </div>
        <span class="st-pill {{ $pillClass }}">{{ $slot['status_label'] }}</span>
    </div>
@endif
