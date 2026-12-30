<?php

namespace App\Http\Controllers;

use App\Models\CompetitorItem;
use App\Models\CompetitorPrice;
use App\Models\CompetitorSocialAccount;
use App\Models\CompetitorSocialMetric;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CompetitorAnalysisController extends Controller
{
    public function index(Request $request)
    {
        $currentYear = (int)Carbon::now()->year;
        $year = (int)$request->query('year', $currentYear);
        if ($year < 2020 || $year > 2050) {
            $year = $currentYear;
        }

        $tab = $request->query('tab', 'prices');
        if (!in_array($tab, ['prices', 'social'])) {
            $tab = 'prices';
        }

        $itemYears = CompetitorItem::select('year')->distinct()->pluck('year')->all();
        $accountYears = CompetitorSocialAccount::select('year')->distinct()->pluck('year')->all();
        $priceYears = CompetitorPrice::select('year')->distinct()->pluck('year')->all();
        $socialYears = CompetitorSocialMetric::select('year')->distinct()->pluck('year')->all();
        $availableYears = collect(array_merge([2025, 2026, $currentYear, $year], $itemYears, $accountYears, $priceYears, $socialYears))
            ->map(fn($y) => (int)$y)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $monthsAz = [
            1 => 'Yanvar', 2 => 'Fevral', 3 => 'Mart', 4 => 'Aprel',
            5 => 'May', 6 => 'İyun', 7 => 'İyul', 8 => 'Avqust',
            9 => 'Sentyabr', 10 => 'Oktyabr', 11 => 'Noyabr', 12 => 'Dekabr',
        ];

        // 1. Qiymətlər (Цены) cədvəli üçün qruplaşdırma: category -> company (ardıcıl bloklar) -> items
        $items = CompetitorItem::where('year', $year)->orderBy('sort_order')->orderBy('id')->get();
        $pricesRaw = CompetitorPrice::where('year', $year)->get();
        $pricesByItemMonth = [];
        foreach ($pricesRaw as $p) {
            $pricesByItemMonth[$p->competitor_item_id][$p->month] = $p;
        }

        $priceGroups = [];
        foreach ($items as $item) {
            $cat = $item->category;
            $comp = $item->company_name;
            if (!isset($priceGroups[$cat])) {
                $priceGroups[$cat] = [];
            }
            $lastIdx = count($priceGroups[$cat]) - 1;
            if ($lastIdx >= 0 && $priceGroups[$cat][$lastIdx]['company_name'] === $comp) {
                $priceGroups[$cat][$lastIdx]['items'][] = [
                    'model' => $item,
                    'months' => $pricesByItemMonth[$item->id] ?? [],
                ];
            } else {
                $priceGroups[$cat][] = [
                    'company_name' => $comp,
                    'is_own' => $item->is_own,
                    'items' => [[
                        'model' => $item,
                        'months' => $pricesByItemMonth[$item->id] ?? [],
                    ]],
                ];
            }
        }

        // 2. Sosial Şəbəkələr (Соц. сети) cədvəli üçün qruplaşdırma: category -> company (ardıcıl bloklar) -> accounts
        $accounts = CompetitorSocialAccount::where('year', $year)->orderBy('sort_order')->orderBy('id')->get();
        $metricsRaw = CompetitorSocialMetric::where('year', $year)->get();
        $metricsByAccMonth = [];
        foreach ($metricsRaw as $m) {
            $metricsByAccMonth[$m->competitor_social_account_id][$m->month] = $m;
        }

        $socialGroups = [];
        foreach ($accounts as $acc) {
            $cat = $acc->category;
            $comp = $acc->company_name;
            if (!isset($socialGroups[$cat])) {
                $socialGroups[$cat] = [];
            }
            $lastIdx = count($socialGroups[$cat]) - 1;
            if ($lastIdx >= 0 && $socialGroups[$cat][$lastIdx]['company_name'] === $comp) {
                $socialGroups[$cat][$lastIdx]['accounts'][] = [
                    'model' => $acc,
                    'months' => $metricsByAccMonth[$acc->id] ?? [],
                ];
            } else {
                $socialGroups[$cat][] = [
                    'company_name' => $comp,
                    'is_own' => $acc->is_own,
                    'accounts' => [[
                        'model' => $acc,
                        'months' => $metricsByAccMonth[$acc->id] ?? [],
                    ]],
                ];
            }
        }

        $priceCategories = array_keys($priceGroups);
        $socialCategories = array_keys($socialGroups);
        $canEdit = auth()->check() && auth()->user()->can('crm.competitors.edit');

        return view('crm.competitors.index', [
            'year' => $year,
            'tab' => $tab,
            'availableYears' => $availableYears,
            'monthsAz' => $monthsAz,
            'priceGroups' => $priceGroups,
            'socialGroups' => $socialGroups,
            'priceCategories' => $priceCategories,
            'socialCategories' => $socialCategories,
            'canEdit' => $canEdit,
        ]);
    }

    public function savePriceCell(Request $request)
    {
        $validated = $request->validate([
            'item_id' => 'required|integer|exists:competitor_items,id',
            'year' => 'required|integer|min:2020|max:2050',
            'month' => 'required|integer|min:1|max:12',
            'field' => 'required|in:weekday_price,weekend_price,promo_note,weekday_color,weekend_color,promo_color',
            'value' => 'nullable|string|max:128',
        ]);

        $record = CompetitorPrice::firstOrNew([
            'competitor_item_id' => $validated['item_id'],
            'year' => $validated['year'],
            'month' => $validated['month'],
        ]);

        $val = isset($validated['value']) && trim($validated['value']) !== '' ? trim($validated['value']) : null;
        if (str_ends_with($validated['field'], '_color') && !in_array($val, ['red', 'yellow', null], true)) {
            $val = null;
        }

        // Yazılmış xana (mətn və ya rəng) sonradan dəyişdirilə bilməz
        $pairMap = [
            'weekday_price' => ['weekday_price', 'weekday_color'],
            'weekday_color' => ['weekday_price', 'weekday_color'],
            'weekend_price' => ['weekend_price', 'weekend_color'],
            'weekend_color' => ['weekend_price', 'weekend_color'],
            'promo_note'    => ['promo_note', 'promo_color'],
            'promo_color'   => ['promo_note', 'promo_color'],
        ];
        [$textCol, $colorCol] = $pairMap[$validated['field']];
        $hasExistingText = $record->exists && $record->{$textCol} !== null && trim((string)$record->{$textCol}) !== '';
        $hasExistingColor = $record->exists && $record->{$colorCol} !== null && trim((string)$record->{$colorCol}) !== '';

        if ($hasExistingText || $hasExistingColor) {
            return response()->json([
                'success' => false,
                'locked' => true,
                'message' => 'Yazılmış məlumatı redaktə etmək olmaz.',
            ], 403);
        }

        if ($val === null) {
            return response()->json(['success' => true, 'locked' => false]);
        }

        $record->{$validated['field']} = $val;
        $record->updated_by = auth()->id();
        $record->save();

        return response()->json(['success' => true, 'locked' => true]);
    }

    public function saveSocialCell(Request $request)
    {
        $validated = $request->validate([
            'account_id' => 'required|integer|exists:competitor_social_accounts,id',
            'year' => 'nullable|integer|min:2020|max:2050',
            'month' => 'nullable|integer|min:1|max:12',
            'field' => 'required|in:value,cell_color,profile_url',
            'value' => 'nullable|string|max:500',
        ]);

        $val = isset($validated['value']) && trim($validated['value']) !== '' ? trim($validated['value']) : null;

        if ($validated['field'] === 'profile_url') {
            $acc = CompetitorSocialAccount::findOrFail($validated['account_id']);
            if ($acc->profile_url !== null && trim((string)$acc->profile_url) !== '') {
                return response()->json([
                    'success' => false,
                    'locked' => true,
                    'message' => 'Yazılmış linki dəyişdirmək olmaz.',
                ], 403);
            }
            if ($val === null) {
                return response()->json(['success' => true, 'locked' => false]);
            }
            $acc->profile_url = $val;
            $acc->save();
            return response()->json(['success' => true, 'locked' => true, 'profile_url' => $acc->profile_url]);
        }

        $request->validate([
            'year' => 'required|integer|min:2020|max:2050',
            'month' => 'required|integer|min:1|max:12',
        ]);

        $record = CompetitorSocialMetric::firstOrNew([
            'competitor_social_account_id' => $validated['account_id'],
            'year' => $validated['year'],
            'month' => $validated['month'],
        ]);

        if ($validated['field'] === 'cell_color' && !in_array($val, ['red', 'yellow', null], true)) {
            $val = null;
        }

        $hasExistingVal = $record->exists && $record->value !== null && trim((string)$record->value) !== '';
        $hasExistingColor = $record->exists && $record->cell_color !== null && trim((string)$record->cell_color) !== '';

        if ($hasExistingVal || $hasExistingColor) {
            return response()->json([
                'success' => false,
                'locked' => true,
                'message' => 'Yazılmış məlumatı redaktə etmək olmaz.',
            ], 403);
        }

        if ($val === null) {
            return response()->json(['success' => true, 'locked' => false]);
        }

        $record->{$validated['field']} = $val;
        $record->updated_by = auth()->id();
        $record->save();

        return response()->json(['success' => true, 'locked' => true]);
    }

    public function storePriceItem(Request $request)
    {
        $validated = $request->validate([
            'year' => 'nullable|integer|min:2020|max:2050',
            'category' => 'required|string|max:100',
            'company_name' => 'required|string|max:150',
            'item_name' => 'nullable|string|max:150',
            'is_own' => 'nullable|boolean',
        ]);

        $year = (int)($validated['year'] ?? Carbon::now()->year);
        $maxOrder = (int)CompetitorItem::where('year', $year)->where('category', $validated['category'])->max('sort_order');

        CompetitorItem::create([
            'year' => $year,
            'category' => trim($validated['category']),
            'company_name' => trim($validated['company_name']),
            'item_name' => isset($validated['item_name']) && trim($validated['item_name']) !== '' ? trim($validated['item_name']) : null,
            'sort_order' => $maxOrder + 10,
            'is_own' => !empty($validated['is_own']),
        ]);

        return back()->with('success', 'Yeni rəqib / oyun sətri əlavə olundu.');
    }

    public function destroyPriceItem(int $id)
    {
        $item = CompetitorItem::findOrFail($id);
        if ($item->prices()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Yazılmış məlumatı olan sətri silmək olmaz.',
            ], 403);
        }
        $item->delete();
        return response()->json(['success' => true]);
    }

    public function storeSocialCompany(Request $request)
    {
        $validated = $request->validate([
            'year' => 'nullable|integer|min:2020|max:2050',
            'category' => 'required|string|max:100',
            'company_name' => 'required|string|max:150',
            'platforms' => 'required|array|min:1',
            'platforms.*' => 'string|max:50',
            'is_own' => 'nullable|boolean',
        ]);

        $year = (int)($validated['year'] ?? Carbon::now()->year);
        $maxOrder = (int)CompetitorSocialAccount::where('year', $year)->where('category', $validated['category'])->max('sort_order');
        $order = $maxOrder + 10;

        foreach ($validated['platforms'] as $platform) {
            CompetitorSocialAccount::create([
                'year' => $year,
                'category' => trim($validated['category']),
                'company_name' => trim($validated['company_name']),
                'platform' => trim($platform),
                'sort_order' => $order,
                'is_own' => !empty($validated['is_own']),
            ]);
            $order += 2;
        }

        return back()->with('success', 'Yeni sosial şəbəkə sətirləri əlavə olundu.');
    }

    public function destroySocialAccount(int $id)
    {
        $acc = CompetitorSocialAccount::findOrFail($id);
        if ($acc->metrics()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Yazılmış məlumatı olan sətri silmək olmaz.',
            ], 403);
        }
        $acc->delete();
        return response()->json(['success' => true]);
    }
}
