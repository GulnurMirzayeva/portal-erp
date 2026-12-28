<?php

namespace App\Http\Controllers;

use App\Models\StaffingRule;
use App\Services\StaffingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffingRuleController extends Controller
{
    public function __construct(
        protected StaffingService $staffingService
    ) {}

    /**
     * TT §3.1 — Ştat cədvəli və versiya tarixçəsi (yalnız Sahibkar və Direktor).
     */
    public function index(): View
    {
        $currentTable = $this->staffingService->getCurrentTable();
        $history = StaffingRule::with('createdBy')
            ->orderByDesc('effective_from')
            ->orderBy('games_count')
            ->limit(100)
            ->get();

        return view('staffing.index', compact('currentTable', 'history'));
    }

    /**
     * Yeni ştat cədvəli versiyası (və ya 9+ oyun sətri) əlavə edir.
     * Dəyişiklik seçilən effective_from tarixindən qüvvəyə minir, keçmiş günləri dəyişmir.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'games_count' => 'required|integer|min:1|max:50',
            'actors_per_shift' => 'required|integer|min:0|max:50',
            'receptionists_per_shift' => 'required|integer|min:0|max:20',
            'admins_per_branch' => 'nullable|integer|min:1|max:5',
            'effective_from' => 'required|date',
            'note' => 'nullable|string|max:255',
        ]);

        StaffingRule::create([
            'games_count' => (int) $validated['games_count'],
            'actors_per_shift' => (int) $validated['actors_per_shift'],
            'receptionists_per_shift' => (int) $validated['receptionists_per_shift'],
            'admins_per_branch' => (int) ($validated['admins_per_branch'] ?? 1),
            'effective_from' => $validated['effective_from'],
            'created_by_user_id' => $request->user()->id,
            'note' => $validated['note'] ?? null,
        ]);

        return redirect()
            ->route('staffing.index')
            ->with('success', "{$validated['games_count']} oyun üçün ştat qaydası ({$validated['effective_from']} tarixindən) əlavə edildi.");
    }

    /**
     * Səhvən əlavə olunmuş ştat qaydası versiyasını silir.
     */
    public function destroy(StaffingRule $staffingRule): RedirectResponse
    {
        $gamesCount = $staffingRule->games_count;
        $date = $staffingRule->effective_from?->format('d.m.Y');
        $staffingRule->delete();

        return redirect()
            ->route('staffing.index')
            ->with('success', "{$gamesCount} oyun üçün {$date} versiyası silindi.");
    }
}
