<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBranchAccess
{
    public function handle(Request $request, Closure $next, string $paramName = 'branch'): Response
    {
        $user = $request->user();
        if (!$user) {
            abort(401);
        }

        $branchParam = $request->route($paramName) ?? $request->input('branch_id');
        if ($branchParam === null || $branchParam === '' || $branchParam === 'all') {
            return $next($request);
        }

        $branchId = is_object($branchParam) ? (int) $branchParam->id : (int) $branchParam;

        if ($branchId > 0 && !$user->canAccessBranch($branchId)) {
            abort(403, 'Bu filiala çıxış hüququnuz yoxdur.');
        }

        return $next($request);
    }
}
