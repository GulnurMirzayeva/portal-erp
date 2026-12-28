<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBranch;
use App\Models\GameErpProfile;
use App\Models\GameMaintenanceLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchGameController extends Controller
{
    /**
     * TT §2.3 — Oyunun ERP profilini yaradır və ya yeniləyir (status, +N əlavə aktyor, təlimat, rekvizit, təhlükəsizlik).
     */
    public function upsertProfile(Request $request, AttendanceBranch $branch, int $portalGameId): RedirectResponse
    {
        $user = $request->user();
        if (!$user->can('games.manage') && !$user->hasAnyRole(['Admin', 'Owner', 'Director', 'BranchAdmin'])) {
            abort(403);
        }

        $validated = $request->validate([
            'brand' => 'nullable|in:portal_games,portal_kids',
            'area_sqm' => 'nullable|numeric|min:0|max:99999',
            'rooms_count' => 'nullable|integer|min:1|max:50',
            'fear_level' => 'nullable|integer|min:1|max:5',
            'difficulty_level' => 'nullable|integer|min:1|max:5',
            'scenario_actors_count' => 'nullable|integer|min:0|max:20',
            'scenario_roles' => 'nullable|string|max:2000',
            'extra_actors_count' => 'required|integer|min:0|max:10',
            'status' => 'required|in:' . implode(',', GameErpProfile::STATUSES),
            'launched_at' => 'nullable|date',
            'actor_instructions' => 'nullable|string|max:5000',
            'prep_checklist' => 'nullable|string|max:5000',
            'props_costume_makeup' => 'nullable|string|max:5000',
            'tech_electronics' => 'nullable|string|max:5000',
            'safety_rules' => 'nullable|string|max:5000',
        ]);

        $validated['attendance_branch_id'] = $branch->id;
        $validated['updated_by_user_id'] = $user->id;
        $validated['scenario_actors_count'] = $validated['scenario_actors_count'] ?? 1;

        GameErpProfile::updateOrCreate(
            ['portal_game_id' => $portalGameId],
            $validated
        );

        return redirect()
            ->route('branches.show', ['branch' => $branch->id, 'tab' => 'games'])
            ->with('success', 'Oyunun ERP profili yadda saxlanıldı.');
    }

    /**
     * TT §2.3 — Nasazlıq və ya təmir qeydi əlavə edir (Texnik və Filial admini).
     */
    public function storeMaintenanceLog(Request $request, AttendanceBranch $branch, int $portalGameId): RedirectResponse
    {
        $user = $request->user();
        if (!$user->can('games.maintenance') && !$user->hasAnyRole(['Admin', 'Owner', 'BranchAdmin', 'Technician'])) {
            abort(403);
        }

        $validated = $request->validate([
            'type' => 'required|in:issue,repair',
            'severity' => 'required|in:' . implode(',', GameMaintenanceLog::SEVERITIES),
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:3000',
        ]);

        $profile = GameErpProfile::firstOrCreate(
            ['portal_game_id' => $portalGameId],
            [
                'attendance_branch_id' => $branch->id,
                'status' => GameErpProfile::STATUS_ACTIVE,
                'extra_actors_count' => 0,
            ]
        );

        GameMaintenanceLog::create([
            'game_erp_profile_id' => $profile->id,
            'attendance_branch_id' => $branch->id,
            'type' => $validated['type'],
            'severity' => $validated['severity'],
            'status' => $validated['type'] === 'repair'
                ? GameMaintenanceLog::STATUS_RESOLVED
                : GameMaintenanceLog::STATUS_OPEN,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'reported_by_user_id' => $user->id,
            'resolved_by_user_id' => $validated['type'] === 'repair' ? $user->id : null,
            'resolved_at' => $validated['type'] === 'repair' ? now() : null,
        ]);

        return redirect()
            ->route('branches.show', ['branch' => $branch->id, 'tab' => 'games'])
            ->with('success', 'Texniki jurnal qeydi əlavə edildi.');
    }

    /**
     * Nasazlıq qeydini həll olunmuş kimi bağlayır.
     */
    public function resolveMaintenanceLog(Request $request, AttendanceBranch $branch, GameMaintenanceLog $log): RedirectResponse
    {
        $user = $request->user();
        if (!$user->can('games.maintenance') && !$user->hasAnyRole(['Admin', 'Owner', 'BranchAdmin', 'Technician'])) {
            abort(403);
        }

        if ((int) $log->attendance_branch_id !== (int) $branch->id) {
            abort(404);
        }

        $validated = $request->validate([
            'resolution_note' => 'nullable|string|max:2000',
        ]);

        $log->update([
            'status' => GameMaintenanceLog::STATUS_RESOLVED,
            'resolution_note' => $validated['resolution_note'] ?? null,
            'resolved_by_user_id' => $user->id,
            'resolved_at' => now(),
        ]);

        return redirect()
            ->route('branches.show', ['branch' => $branch->id, 'tab' => 'games'])
            ->with('success', 'Nasazlıq həll olunmuş kimi bağlandı.');
    }
}
