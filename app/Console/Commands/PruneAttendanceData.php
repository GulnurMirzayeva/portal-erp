<?php

namespace App\Console\Commands;

use App\Models\AttendanceLog;
use App\Models\EmployeeSchedule;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PruneAttendanceData extends Command
{
    protected $signature = 'attendance:prune {--months=6 : Neçə aydan köhnə QR log və tabel qeydləri silinsin}';

    protected $description = 'Yalnız 6 aydan köhnə QR giriş/çıxış loglarını və tabel qeydlərini təmizləyir (digər cədvəllərə toxunmur)';

    public function handle(): int
    {
        $months = max(1, (int) $this->option('months'));
        $cutoffDate = Carbon::now()->startOfMonth()->subMonths($months - 1)->toDateString();

        // Yalnız bu 2 cədvəldən köhnə gündəlik qeydlər silinir
        $deletedLogs = AttendanceLog::whereDate('date', '<', $cutoffDate)->delete();
        $deletedSchedules = EmployeeSchedule::whereDate('date', '<', $cutoffDate)->delete();

        $this->info("Cutoff tarixi: {$cutoffDate} (son {$months} ay qorundu)");
        $this->info("Silinən attendance_logs: {$deletedLogs}");
        $this->info("Silinən employee_schedules: {$deletedSchedules}");

        return self::SUCCESS;
    }
}
