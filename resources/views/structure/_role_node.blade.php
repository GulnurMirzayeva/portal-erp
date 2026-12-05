@php
    $isHighlight = $highlight ?? false;
    $layout = $layout ?? 'horizontal'; // 'horizontal' (yan-yana kartlar) və ya 'vertical' (alt-alta ayrı kartlar)
    $employees = $node['employees'];
    $count = $employees->count();
    $children = $node['children'] ?? [];
    $workerType = $node['worker_type'] ?? null;
@endphp

<div class="org-branch-stack">
    @if($count === 1)
        @php
            $emp = $employees->first();
            $primaryRole = $emp->resolvedPrimaryRole();
            $roleTitle = $workerType ? $workerType->getNameForGender($emp->gender ?? 'male') : $node['title'];
            $gameNames = $node['requires_game'] ? $emp->games->pluck('game_name')->implode(' ') : '';
            $searchText = mb_strtolower(trim($roleTitle . ' ' . $emp->full_name . ' ' . $gameNames));
        @endphp
        <a href="{{ route('employees.show', $emp) }}"
           class="org-node org-person-card {{ $isHighlight ? 'is-highlight' : '' }}"
           data-org-node
           data-emp-id="{{ $emp->id }}"
           data-emp-name="{{ mb_strtolower($emp->full_name) }}"
           data-search="{{ $searchText }}">
            <div class="org-node-head">
                <span class="org-node-title">{{ $roleTitle }}</span>
            </div>
            <div class="org-emp-name-row">
                <span class="org-emp-name">{{ $emp->full_name }}</span>
                @if($emp->is_intern)
                    <span class="org-pill org-pill-intern">stajor</span>
                @endif
                @if(($showBranchCount ?? false) && $emp->branches->count() > 1)
                    <span class="org-pill org-pill-multi">{{ $emp->branches->count() }} filial</span>
                @endif
            </div>
            @if($emp->workerTypes->count() > 1)
                <span class="org-emp-sub">
                    {{ $primaryRole && $primaryRole->id === $node['id'] ? 'əsas vəzifə' : 'əlavə vəzifə' }}
                </span>
            @endif
            @if($node['requires_game'] && $emp->games->isNotEmpty())
                <div class="org-games-wrap">
                    @foreach($emp->games as $g)
                        <span class="org-pill org-pill-game">{{ $g->game_name }}</span>
                    @endforeach
                </div>
            @endif
        </a>
    @else
        {{-- 2 və ya daha çox işçi olduqda hər işçi öz ayrı kartında görünür --}}
        <div class="org-group-box {{ $layout === 'vertical' ? 'is-vertical' : '' }}">
            <div class="org-group-label">{{ $node['title'] }} · {{ $count }}</div>
            <div class="org-group-cards {{ $layout === 'vertical' ? 'is-vertical' : '' }}">
                @foreach($employees as $emp)
                    @php
                        $primaryRole = $emp->resolvedPrimaryRole();
                        $roleTitle = $workerType ? $workerType->getNameForGender($emp->gender ?? 'male') : $node['title'];
                        $gameNames = $node['requires_game'] ? $emp->games->pluck('game_name')->implode(' ') : '';
                        $searchText = mb_strtolower(trim($roleTitle . ' ' . $node['title'] . ' ' . $emp->full_name . ' ' . $gameNames));
                    @endphp
                    <a href="{{ route('employees.show', $emp) }}"
                       class="org-node org-person-card {{ $isHighlight ? 'is-highlight' : '' }}"
                       data-org-node
                       data-emp-id="{{ $emp->id }}"
                       data-emp-name="{{ mb_strtolower($emp->full_name) }}"
                       data-search="{{ $searchText }}">
                        <div class="org-node-head">
                            <span class="org-node-title">{{ $roleTitle }}</span>
                        </div>
                        <div class="org-emp-name-row">
                            <span class="org-emp-name">{{ $emp->full_name }}</span>
                            @if($emp->is_intern)
                                <span class="org-pill org-pill-intern">stajor</span>
                            @endif
                            @if(($showBranchCount ?? false) && $emp->branches->count() > 1)
                                <span class="org-pill org-pill-multi">{{ $emp->branches->count() }} filial</span>
                            @endif
                        </div>
                        @if($emp->workerTypes->count() > 1)
                            <span class="org-emp-sub">
                                {{ $primaryRole && $primaryRole->id === $node['id'] ? 'əsas vəzifə' : 'əlavə vəzifə' }}
                            </span>
                        @endif
                        @if($node['requires_game'] && $emp->games->isNotEmpty())
                            <div class="org-games-wrap">
                                @foreach($emp->games as $g)
                                    <span class="org-pill org-pill-game">{{ $g->game_name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if(count($children) === 1)
        <div class="org-vline-sm"></div>
        @include('structure._role_node', ['node' => $children[0], 'highlight' => false, 'layout' => $layout])
    @elseif(count($children) > 1)
        <div class="org-vline-sm"></div>
        <div class="org-children-row">
            @foreach($children as $childNode)
                <div class="org-child-wrap">
                    <div class="org-child-stem"></div>
                    @include('structure._role_node', ['node' => $childNode, 'highlight' => false, 'layout' => $layout])
                </div>
            @endforeach
        </div>
    @endif
</div>
