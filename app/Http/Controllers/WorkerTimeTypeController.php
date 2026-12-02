<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBranch;
use App\Models\WorkerTimeType;
use App\Services\WorkerTimeTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkerTimeTypeController extends Controller
{
    public function __construct(
        protected WorkerTimeTypeService $timeTypeService
    ) {}

    /**
     * İş vaxtı və smen tiplərinin siyahısı.
     */
    public function index(Request $request)
    {
        $branchFilter = $request->input('branch_id', 'all');
        $mode = $request->input('mode', 'all'); // all | timed | untimed
        $status = $request->input('status', 'all'); // all | active | inactive
        $search = trim((string) $request->input('search', ''));

        $query = WorkerTimeType::with('branch')->ordered();

        if ($branchFilter === 'global') {
            $query->whereNull('attendance_branch_id');
        } elseif ($branchFilter !== 'all' && is_numeric($branchFilter)) {
            $query->where('attendance_branch_id', (int) $branchFilter);
        }

        if ($mode === 'timed') {
            $query->timed();
        } elseif ($mode === 'untimed') {
            $query->untimed();
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('short_code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $timeTypes = $query->get();
        $branches = AttendanceBranch::orderBy('name')->get();

        $allBase = WorkerTimeType::query();
        $stats = [
            'total' => (clone $allBase)->count(),
            'timed' => (clone $allBase)->timed()->count(),
            'untimed' => (clone $allBase)->untimed()->count(),
            'global' => (clone $allBase)->global()->count(),
            'branch_specific' => (clone $allBase)->whereNotNull('attendance_branch_id')->count(),
        ];

        return view('worker_time_types.index', compact(
            'timeTypes',
            'branches',
            'stats',
            'branchFilter',
            'mode',
            'status',
            'search'
        ));
    }

    /**
     * Yeni iş vaxtı tipi yaratma forması.
     */
    public function create()
    {
        $nextOrder = ((int) WorkerTimeType::max('sort_order')) + 10;
        $branches = AttendanceBranch::orderBy('name')->get();

        $timeType = new WorkerTimeType([
            'has_time' => true,
            'start_time' => '10:00',
            'end_time' => '19:00',
            'grace_period_minutes' => 15,
            'is_working_day' => true,
            'is_paid' => true,
            'badge_color' => '#107c41',
            'sort_order' => $nextOrder > 10 ? $nextOrder : 10,
            'is_active' => true,
        ]);

        return view('worker_time_types.create', compact('timeType', 'branches'));
    }

    /**
     * Yeni iş vaxtı tipini bazaya saxlayır.
     */
    public function store(Request $request): RedirectResponse
    {
        $attributes = $this->validateAndPrepare($request);
        $attributes['slug'] = $this->timeTypeService->generateUniqueSlug(
            $attributes['name'],
            $attributes['attendance_branch_id']
        );

        $timeType = WorkerTimeType::create($attributes);

        return redirect()->route('worker-time-types.index')
            ->with('success', "«{$timeType->name}» iş vaxtı tipi uğurla yaradıldı.");
    }

    /**
     * Mövcud iş vaxtı tipini redaktə forması.
     */
    public function edit(WorkerTimeType $workerTimeType)
    {
        $branches = AttendanceBranch::orderBy('name')->get();

        return view('worker_time_types.edit', [
            'timeType' => $workerTimeType,
            'branches' => $branches,
        ]);
    }

    /**
     * Mövcud iş vaxtı tipini yeniləyir.
     */
    public function update(Request $request, WorkerTimeType $workerTimeType): RedirectResponse
    {
        $attributes = $this->validateAndPrepare($request, $workerTimeType->id);
        $workerTimeType->update($attributes);

        return redirect()->route('worker-time-types.index')
            ->with('success', "«{$workerTimeType->name}» iş vaxtı tipi yeniləndi.");
    }

    /**
     * Aktiv / deaktiv statusunu AJAX ilə dəyişir.
     */
    public function toggleStatus(WorkerTimeType $workerTimeType): JsonResponse
    {
        $workerTimeType->update(['is_active' => !$workerTimeType->is_active]);

        return response()->json([
            'success' => true,
            'is_active' => $workerTimeType->is_active,
            'message' => "«{$workerTimeType->name}» statusu yeniləndi.",
        ]);
    }

    /**
     * İş vaxtı tipini silir (SoftDelete).
     */
    public function destroy(WorkerTimeType $workerTimeType): RedirectResponse
    {
        $name = $workerTimeType->name;
        $workerTimeType->delete();

        return redirect()->route('worker-time-types.index')
            ->with('success', "«{$name}» iş vaxtı tipi silindi.");
    }

    /**
     * Store və update üçün vahid validasiya və məlumat hazırlığı.
     */
    private function validateAndPrepare(Request $request, ?int $ignoreId = null): array
    {
        $hasTime = $request->boolean('has_time');
        $branchId = $request->filled('attendance_branch_id')
            ? (int) $request->input('attendance_branch_id')
            : null;

        $uniqueNameRule = Rule::unique('worker_time_types', 'name')
            ->where(function ($q) use ($branchId) {
                $q->whereNull('deleted_at');
                if ($branchId === null) {
                    $q->whereNull('attendance_branch_id');
                } else {
                    $q->where('attendance_branch_id', $branchId);
                }
            });

        if ($ignoreId !== null) {
            $uniqueNameRule->ignore($ignoreId);
        }

        $rules = [
            'name' => ['required', 'string', 'max:120', $uniqueNameRule],
            'short_code' => ['required', 'string', 'max:30'],
            'attendance_branch_id' => ['nullable', 'integer', 'exists:attendance_branches,id'],
            'badge_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:9999'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        if ($hasTime) {
            $rules['start_time'] = ['required', 'date_format:H:i'];
            $rules['end_time'] = ['required', 'date_format:H:i', 'different:start_time'];
            $rules['weekend_start_time'] = ['nullable', 'required_with:weekend_end_time', 'date_format:H:i'];
            $rules['weekend_end_time'] = ['nullable', 'required_with:weekend_start_time', 'date_format:H:i', 'different:weekend_start_time'];
            $rules['holiday_start_time'] = ['nullable', 'required_with:holiday_end_time', 'date_format:H:i'];
            $rules['holiday_end_time'] = ['nullable', 'required_with:holiday_start_time', 'date_format:H:i', 'different:holiday_start_time'];
            $rules['grace_period_minutes'] = ['nullable', 'integer', 'min:0', 'max:240'];
        } else {
            $rules['start_time'] = ['nullable'];
            $rules['end_time'] = ['nullable'];
            $rules['weekend_start_time'] = ['nullable'];
            $rules['weekend_end_time'] = ['nullable'];
            $rules['holiday_start_time'] = ['nullable'];
            $rules['holiday_end_time'] = ['nullable'];
            $rules['grace_period_minutes'] = ['nullable'];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'İş vaxtı / smen adı mütləq daxil edilməlidir.',
            'name.unique' => 'Bu filial (və ya ümumi siyahı) üzrə eyni adda iş vaxtı tipi artıq mövcuddur.',
            'short_code.required' => 'Tabel üçün qısa kod mütləq daxil edilməlidir (məs: S1, Full, Off, M).',
            'attendance_branch_id.exists' => 'Seçilmiş filial tapılmadı.',
            'start_time.required' => 'Saatlı tip seçildiyi üçün başlama saatı daxil edilməlidir.',
            'start_time.date_format' => 'Başlama saatı HH:MM formatında olmalıdır (məs: 10:00).',
            'end_time.required' => 'Saatlı tip seçildiyi üçün bitmə saatı daxil edilməlidir.',
            'end_time.date_format' => 'Bitmə saatı HH:MM formatında olmalıdır (məs: 19:00).',
            'end_time.different' => 'Bitmə saatı başlama saatı ilə eyni ola bilməz.',
            'weekend_start_time.required_with' => 'Həftəsonu bitmə saatı daxil edilibsə, başlama saatı da yazılmalıdır.',
            'weekend_end_time.required_with' => 'Həftəsonu başlama saatı daxil edilibsə, bitmə saatı da yazılmalıdır.',
            'weekend_end_time.different' => 'Həftəsonu bitmə saatı başlama saatı ilə eyni ola bilməz.',
            'holiday_start_time.required_with' => 'Bayram bitmə saatı daxil edilibsə, başlama saatı da yazılmalıdır.',
            'holiday_end_time.required_with' => 'Bayram başlama saatı daxil edilibsə, bitmə saatı da yazılmalıdır.',
            'holiday_end_time.different' => 'Bayram bitmə saatı başlama saatı ilə eyni ola bilməz.',
            'grace_period_minutes.integer' => 'Bağışlama vaxtı tam rəqəm (dəqiqə) olmalıdır.',
            'grace_period_minutes.min' => 'Bağışlama vaxtı 0-dan kiçik ola bilməz.',
            'grace_period_minutes.max' => 'Bağışlama vaxtı 240 dəqiqədən böyük ola bilməz.',
            'badge_color.regex' => 'Rəng kodu düzgün HEX formatında olmalıdır (məs: #107c41).',
            'sort_order.required' => 'Sıralama nömrəsi daxil edilməlidir.',
        ]);

        return [
            'name' => trim($validated['name']),
            'short_code' => trim($validated['short_code']),
            'attendance_branch_id' => $branchId,
            'has_time' => $hasTime,
            'start_time' => $hasTime ? $validated['start_time'] : null,
            'end_time' => $hasTime ? $validated['end_time'] : null,
            'weekend_start_time' => $hasTime ? (($validated['weekend_start_time'] ?? null) ?: null) : null,
            'weekend_end_time' => $hasTime ? (($validated['weekend_end_time'] ?? null) ?: null) : null,
            'holiday_start_time' => $hasTime ? (($validated['holiday_start_time'] ?? null) ?: null) : null,
            'holiday_end_time' => $hasTime ? (($validated['holiday_end_time'] ?? null) ?: null) : null,
            'grace_period_minutes' => $hasTime
                ? (isset($validated['grace_period_minutes']) && $validated['grace_period_minutes'] !== ''
                    ? (int) $validated['grace_period_minutes']
                    : 0)
                : null,
            'is_working_day' => $request->boolean('is_working_day'),
            'is_paid' => $request->boolean('is_paid'),
            'badge_color' => ($validated['badge_color'] ?? null) ?: '#107c41',
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => $request->boolean('is_active', true),
            'description' => isset($validated['description']) && trim($validated['description']) !== ''
                ? trim($validated['description'])
                : null,
        ];
    }
}
