@php
    $isHighlight = $highlight ?? false;
    $empNames = $node['employees']->pluck('full_name')->implode(' ');
    $gameNames = $node['requires_game']
        ? $node['employees']->flatMap->games->pluck('game_name')->implode(' ')
        : '';
    $searchText = mb_strtolower(trim($node['title'] . ' ' . $empNames . ' ' . $gameNames));
    $children = $node['children'] ?? [];
@endphp

<div class="org-branch-stack">
    <div class="org-node {{ $isHighlight ? 'is-highlight' : '' }}"
         data-org-node
         data-search="{{ $searchText }}">
        <div class="org-node-head">
            <span class="org-node-title">{{ $node['title'] }}</span>
            <span class="org-node-badge">{{ $node['employees']->count() }}</span>
        </div>

        <div class="org-emp-list">
            @foreach($node['employees'] as $emp)
                @php $primaryRole = $emp->resolvedPrimaryRole(); @endphp
                <div class="org-emp-item" data-emp-id="{{ $emp->id }}" data-emp-name="{{ mb_strtolower($emp->full_name) }}">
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
                </div>
            @endforeach
        </div>
    </div>

    @if(count($children) === 1)
        <div class="org-vline-sm"></div>
        @include('structure._role_node', ['node' => $children[0], 'highlight' => false])
    @elseif(count($children) > 1)
        <div class="org-vline-sm"></div>
        <div class="org-children-row">
            @foreach($children as $childNode)
                <div class="org-child-wrap">
                    <div class="org-child-stem"></div>
                    @include('structure._role_node', ['node' => $childNode, 'highlight' => false])
                </div>
            @endforeach
        </div>
    @endif
</div>
