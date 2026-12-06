<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBranch;
use App\Models\AttendanceLog;
use App\Models\AttendanceWorker;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\HrDocument;
use App\Models\WorkerTimeType;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class HrDocumentController extends Controller
{
    public function index(Request $request): View
    {
        $type = (string) $request->query('type', HrDocument::TYPE_EXPLANATION);
        if (!array_key_exists($type, HrDocument::TYPES)) {
            $type = HrDocument::TYPE_EXPLANATION;
        }

        $statusFilter = (string) $request->query('status', 'all');
        $employeeFilter = $request->query('employee_id');
        $branchFilter = $request->query('branch_id');
        $monthFilter = (string) $request->query('month', '');

        $branches = AttendanceBranch::where('is_active', true)->orderBy('name')->get();
        $employees = Employee::with('branches')
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get();

        // Tab sayğacları
        $typeCounts = HrDocument::selectRaw('type, COUNT(*) as cnt')
            ->groupBy('type')
            ->pluck('cnt', 'type')
            ->all();

        // Əsas sənədlər sorğusu
        $query = HrDocument::with(['employee.branches', 'reviewedBy', 'createdBy'])
            ->where('type', $type)
            ->orderByDesc('start_date')
            ->orderByDesc('id');

        if (in_array($statusFilter, [HrDocument::STATUS_PENDING, HrDocument::STATUS_APPROVED, HrDocument::STATUS_REJECTED], true)) {
            $query->where('status', $statusFilter);
        }

        if (!empty($employeeFilter)) {
            $query->where('employee_id', (int) $employeeFilter);
        }

        if (!empty($branchFilter)) {
            $query->whereHas('employee.branches', fn ($q) => $q->where('attendance_branches.id', (int) $branchFilter));
        }

        if ($monthFilter !== '' && preg_match('/^\d{4}-\d{2}$/', $monthFilter)) {
            $mStart = Carbon::createFromFormat('Y-m', $monthFilter)->startOfMonth()->toDateString();
            $mEnd = Carbon::createFromFormat('Y-m', $monthFilter)->endOfMonth()->toDateString();
            $query->whereDate('start_date', '<=', $mEnd)
                ->where(function ($q) use ($mStart) {
                    $q->whereDate('end_date', '>=', $mStart)
                        ->orWhere(function ($q2) use ($mStart) {
                            $q2->whereNull('end_date')->whereDate('start_date', '>=', $mStart);
                        });
                });
        }

        $documents = $query->paginate(20)->withQueryString();

        // QR-dan avtomatik gələn gecikmə izahatları (İzahatlar tabı) və tez çıxma ərizələri (Ərizələr tabı)
        $qrLogs = collect();
        if (in_array($type, [HrDocument::TYPE_EXPLANATION, HrDocument::TYPE_APPLICATION], true)) {
            $qrQuery = AttendanceLog::with(['worker', 'branch', 'hrReviewer'])
                ->where('status', 'success')
                ->orderByDesc('date')
                ->orderByDesc('scanned_at');

            if ($type === HrDocument::TYPE_EXPLANATION) {
                $qrQuery->where('type', 'check_in')
                    ->where(function ($q) {
                        $q->where('late_minutes', '>', 0)
                            ->orWhere(fn ($r) => $r->whereNotNull('reason')->where('reason', '!=', ''));
                    });
            } else {
                $qrQuery->where('type', 'check_out')
                    ->where(function ($q) {
                        $q->where('early_leave_minutes', '>', 0)
                            ->orWhere(fn ($r) => $r->whereNotNull('reason')->where('reason', '!=', ''));
                    });
            }

            if (!empty($branchFilter)) {
                $qrQuery->where('branch_id', (int) $branchFilter);
            }

            if (!empty($employeeFilter)) {
                $selEmp = $employees->firstWhere('id', (int) $employeeFilter);
                if ($selEmp) {
                    $pId = $selEmp->portal_worker_id ?: $selEmp->id;
                    $attWorkerIds = AttendanceWorker::where('portal_worker_id', $pId)->pluck('id')->all();
                    $qrQuery->whereIn('worker_id', !empty($attWorkerIds) ? $attWorkerIds : [-1]);
                }
            }

            if ($monthFilter !== '' && preg_match('/^\d{4}-\d{2}$/', $monthFilter)) {
                $mStart = Carbon::createFromFormat('Y-m', $monthFilter)->startOfMonth()->toDateString();
                $mEnd = Carbon::createFromFormat('Y-m', $monthFilter)->endOfMonth()->toDateString();
                $qrQuery->whereBetween('date', [$mStart, $mEnd]);
            }

            if ($statusFilter === HrDocument::STATUS_PENDING) {
                $qrQuery->where(fn ($q) => $q->whereNull('hr_review_status')->orWhere('hr_review_status', 'pending'));
            } elseif ($statusFilter === HrDocument::STATUS_APPROVED) {
                $qrQuery->where('hr_review_status', 'excused');
            } elseif ($statusFilter === HrDocument::STATUS_REJECTED) {
                $qrQuery->where('hr_review_status', 'unexcused');
            }

            $qrLogs = $qrQuery->limit(50)->get();
        }

        // Cari il üzrə işçilərin illik məzuniyyət balansı xəritəsi (Məzuniyyət tabı üçün)
        $currentYear = (int) Carbon::now()->year;
        $usedVacationsByEmp = HrDocument::where('type', HrDocument::TYPE_VACATION)
            ->where('sub_type', 'annual_vacation')
            ->where('status', HrDocument::STATUS_APPROVED)
            ->whereYear('start_date', $currentYear)
            ->selectRaw('employee_id, SUM(days_count) as used_days')
            ->groupBy('employee_id')
            ->pluck('used_days', 'employee_id')
            ->all();

        $vacationBalances = [];
        foreach ($employees as $emp) {
            $limit = (int) ($emp->annual_vacation_days ?? 21);
            $used = (int) ($usedVacationsByEmp[$emp->id] ?? 0);
            $vacationBalances[$emp->id] = [
                'year' => $currentYear,
                'limit' => $limit,
                'used' => $used,
                'remaining' => max(0, $limit - $used),
            ];
        }

        $canManage = auth()->user()?->hasAnyRole(['Admin', 'HR'])
            || auth()->user()?->can('hr-documents.create');

        return view('hr_documents.index', [
            'activeType' => $type,
            'typeCounts' => $typeCounts,
            'documents' => $documents,
            'qrLogs' => $qrLogs,
            'branches' => $branches,
            'employees' => $employees,
            'vacationBalances' => $vacationBalances,
            'canManage' => $canManage,
            'filters' => [
                'status' => $statusFilter,
                'employee_id' => $employeeFilter,
                'branch_id' => $branchFilter,
                'month' => $monthFilter,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'type' => 'required|in:explanation,application,leave,vacation',
            'sub_type' => 'nullable|string|max:60',
            'title' => 'nullable|string|max:200',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'hours_count' => 'nullable|numeric|min:0.5|max:24',
            'description' => 'nullable|string|max:2000',
            'status' => 'nullable|in:pending,approved,rejected',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);

        $start = Carbon::parse($validated['start_date']);
        $end = !empty($validated['end_date']) ? Carbon::parse($validated['end_date']) : $start->copy();
        $daysCount = (int) $start->diffInDays($end) + 1;

        // Ödənişli əmək məzuniyyəti qalıq illik balansı aşa bilməz
        if ($validated['type'] === HrDocument::TYPE_VACATION && ($validated['sub_type'] ?? null) === 'annual_vacation') {
            $employee = Employee::findOrFail((int) $validated['employee_id']);
            $balance = $employee->getVacationBalance((int) $start->year);
            if ($daysCount > $balance['remaining']) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'end_date' => "«{$employee->full_name}» üçün {$balance['year']}-ci il üzrə cəmi {$balance['remaining']} gün ödənişli məzuniyyət balansı qalıb (seçilən: {$daysCount} gün).",
                    ]);
            }
        }

        $status = $validated['status'] ?? HrDocument::STATUS_APPROVED;

        $filePath = null;
        $fileOriginalName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $fileOriginalName = $file->getClientOriginalName();
            $filePath = $file->store('hr-documents/' . date('Y-m'), 'local');
        }

        $doc = HrDocument::create([
            'employee_id' => (int) $validated['employee_id'],
            'type' => $validated['type'],
            'sub_type' => $validated['sub_type'] ?: null,
            'title' => !empty($validated['title']) ? trim($validated['title']) : null,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days_count' => $daysCount,
            'hours_count' => !empty($validated['hours_count']) ? (float) $validated['hours_count'] : null,
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
            'file_path' => $filePath,
            'file_original_name' => $fileOriginalName,
            'status' => $status,
            'reviewed_by_user_id' => $status !== HrDocument::STATUS_PENDING ? auth()->id() : null,
            'reviewed_at' => $status !== HrDocument::STATUS_PENDING ? now() : null,
            'created_by_user_id' => auth()->id(),
        ]);

        if ($doc->status === HrDocument::STATUS_APPROVED) {
            $this->syncDocumentToTabel($doc);
        }

        return redirect()
            ->route('hr-documents.index', ['type' => $doc->type])
            ->with('success', $doc->type_label . ' uğurla əlavə edildi.');
    }

    public function review(Request $request, HrDocument $hrDocument): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected,pending',
            'review_note' => 'nullable|string|max:500',
        ]);

        $oldStatus = $hrDocument->status;
        $newStatus = $validated['status'];

        // Təsdiqləyərkən ödənişli əmək məzuniyyəti qalıq balansı aşa bilməz
        if (
            $newStatus === HrDocument::STATUS_APPROVED
            && $oldStatus !== HrDocument::STATUS_APPROVED
            && $hrDocument->type === HrDocument::TYPE_VACATION
            && $hrDocument->sub_type === 'annual_vacation'
        ) {
            $balance = $hrDocument->employee->getVacationBalance((int) $hrDocument->start_date->year);
            if ($hrDocument->days_count > $balance['remaining']) {
                return back()->withErrors([
                    'status' => "Təsdiqləmək mümkün olmadı: işçinin {$balance['year']}-ci il üzrə cəmi {$balance['remaining']} gün məzuniyyət balansı qalıb (sənəd: {$hrDocument->days_count} gün).",
                ]);
            }
        }

        $hrDocument->update([
            'status' => $newStatus,
            'reviewed_by_user_id' => $newStatus === HrDocument::STATUS_PENDING ? null : auth()->id(),
            'reviewed_at' => $newStatus === HrDocument::STATUS_PENDING ? null : now(),
            'review_note' => $validated['review_note'] ?? $hrDocument->review_note,
        ]);

        if ($newStatus === HrDocument::STATUS_APPROVED) {
            $this->syncDocumentToTabel($hrDocument);
        } elseif ($oldStatus === HrDocument::STATUS_APPROVED && $hrDocument->synced_to_tabel) {
            $this->unsyncDocumentFromTabel($hrDocument);
        }

        return back()->with('success', 'Sənəd statusu yeniləndi: ' . $hrDocument->status_label);
    }

    public function downloadFile(HrDocument $hrDocument)
    {
        if (!$hrDocument->file_path || !Storage::disk('local')->exists($hrDocument->file_path)) {
            abort(404, 'Fayl tapılmadı.');
        }

        return Storage::disk('local')->response(
            $hrDocument->file_path,
            $hrDocument->file_original_name ?: basename($hrDocument->file_path)
        );
    }

    /**
     * Təsdiqlənmiş Məzuniyyət və günlük İcazələri Aylıq Tabelə (employee_schedules) avtomatik yazır.
     */
    protected function syncDocumentToTabel(HrDocument $doc): void
    {
        $timeType = $this->resolveTabelTimeTypeForDocument($doc);
        if (!$timeType) {
            return;
        }

        $cursor = $doc->start_date->copy();
        $end = ($doc->end_date ?: $doc->start_date)->copy();

        while ($cursor->lte($end)) {
            EmployeeSchedule::updateOrCreate(
                [
                    'employee_id' => $doc->employee_id,
                    'date' => $cursor->toDateString(),
                ],
                [
                    'worker_time_type_id' => $timeType->id,
                    'note' => $doc->sub_type_label,
                    'is_edited' => true,
                    'edited_by_user_id' => auth()->id(),
                    'edited_at' => now(),
                ]
            );
            $cursor->addDay();
        }

        $doc->updateQuietly(['synced_to_tabel' => true]);
    }

    /**
     * Sənəd rədd edildikdə və ya silindikdə onun Tabelə yazdığı avtomatik qeydləri geri alır.
     */
    protected function unsyncDocumentFromTabel(HrDocument $doc): void
    {
        $timeType = $this->resolveTabelTimeTypeForDocument($doc, false);
        if ($timeType) {
            $start = $doc->start_date->toDateString();
            $end = ($doc->end_date ?: $doc->start_date)->toDateString();

            EmployeeSchedule::where('employee_id', $doc->employee_id)
                ->whereDate('date', '>=', $start)
                ->whereDate('date', '<=', $end)
                ->where('worker_time_type_id', $timeType->id)
                ->delete();
        }

        $doc->updateQuietly(['synced_to_tabel' => false]);
    }

    /**
     * Sənəd növünə uyğun saatsız WorkerTimeType tapır (yoxdursa yaradır).
     */
    protected function resolveTabelTimeTypeForDocument(HrDocument $doc, bool $createIfMissing = true): ?WorkerTimeType
    {
        if ($doc->type === HrDocument::TYPE_VACATION) {
            if ($doc->sub_type === 'sick_leave') {
                $targetSlug = 'xestelik';
                $targetName = 'Xəstəlik';
                $shortCode = 'Xəs';
                $keywords = ['xestelik', 'xəstəlik', 'bulleten', 'bülleten'];
                $color = '#ef4444';
            } else {
                $targetSlug = 'mezuniyyet';
                $targetName = 'Məzuniyyət';
                $shortCode = 'Məz';
                $keywords = ['mezuniyyet', 'məzuniyyət'];
                $color = '#2563eb';
            }
        } elseif ($doc->type === HrDocument::TYPE_LEAVE && $doc->sub_type !== 'hourly_leave') {
            $targetSlug = 'icazeli';
            $targetName = 'İcazəli';
            $shortCode = 'İcz';
            $keywords = ['icaze', 'icazə'];
            $color = '#f59e0b';
        } else {
            return null;
        }

        $existing = WorkerTimeType::where('has_time', false)
            ->where('is_active', true)
            ->get()
            ->first(function (WorkerTimeType $t) use ($keywords) {
                $hay = mb_strtolower($t->name . ' ' . $t->slug);
                foreach ($keywords as $kw) {
                    if (str_contains($hay, $kw)) {
                        return true;
                    }
                }
                return false;
            });

        if ($existing || !$createIfMissing) {
            return $existing;
        }

        return WorkerTimeType::create([
            'name' => $targetName,
            'short_code' => $shortCode,
            'slug' => $targetSlug . '-' . uniqid(),
            'has_time' => false,
            'is_working_day' => false,
            'is_paid' => $doc->sub_type === 'annual_vacation',
            'badge_color' => $color,
            'sort_order' => 90,
            'is_active' => true,
        ]);
    }
}
