<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Schedule;
use App\Models\Specialty;
use App\Models\Symptom;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public const PERIOD_LABELS = [
        'all' => 'Toàn thời gian',
        'today' => 'Hôm nay',
        '7d' => '7 ngày qua',
        '30d' => '30 ngày qua',
    ];

    /**
     * Bảng điều khiển Quản trị viên kèm bộ lọc thời gian & biểu đồ thống kê (UC_A05).
     */
    public function index(Request $request): View
    {
        $period = $this->resolvePeriod($request->query('period'));
        [$startDate, $endDate] = $this->resolveDateRange($period);

        $baseQuery = Appointment::query();
        $this->applyDateRange($baseQuery, $startDate, $endDate);

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pending = (int) ($statusCounts[Appointment::STATUS_PENDING] ?? 0);
        $checkedIn = (int) ($statusCounts[Appointment::STATUS_CHECKED_IN] ?? 0);
        $inProgress = (int) ($statusCounts[Appointment::STATUS_IN_PROGRESS] ?? 0);
        $completed = (int) ($statusCounts[Appointment::STATUS_COMPLETED] ?? 0);
        $cancelled = (int) ($statusCounts[Appointment::STATUS_CANCELLED] ?? 0);
        $total = (int) $statusCounts->sum();

        $noShow = (clone $baseQuery)
            ->where('status', Appointment::STATUS_CANCELLED)
            ->where('cancel_reason', 'like', '%Vắng mặt%')
            ->count();

        $affectedByLeave = (clone $baseQuery)
            ->where('is_affected_by_leave', true)
            ->where('status', Appointment::STATUS_PENDING)
            ->count();

        $attendedCount = $checkedIn + $inProgress + $completed;
        $attendanceRate = $total > 0 ? round(($attendedCount / $total) * 100, 1) : 0.0;
        $cancellationRate = $total > 0 ? round(($cancelled / $total) * 100, 1) : 0.0;

        $specialtyQuery = DB::table('appointments')
            ->join('doctors', 'appointments.doctor_id', '=', 'doctors.doctor_id');

        if ($startDate && $endDate) {
            $specialtyQuery->whereDate('appointments.appointment_date', '>=', $startDate)
                ->whereDate('appointments.appointment_date', '<=', $endDate);
        }

        $appointmentsBySpecialty = $specialtyQuery
            ->selectRaw('doctors.specialty_id, COUNT(*) as total')
            ->groupBy('doctors.specialty_id')
            ->pluck('total', 'specialty_id');

        /** @var Collection<int, Specialty> $specialties */
        $specialties = Specialty::withCount(['doctors', 'symptoms'])->orderBy('specialty_id')->get();

        $maxSpecialtyAppointments = max(1, (int) $appointmentsBySpecialty->max());

        $specialtyStats = $specialties->map(function (Specialty $specialty) use ($appointmentsBySpecialty, $total, $maxSpecialtyAppointments) {
            $count = (int) ($appointmentsBySpecialty[$specialty->specialty_id] ?? 0);

            return [
                'specialty_name' => $specialty->specialty_name,
                'doctors_count' => $specialty->doctors_count,
                'symptoms_count' => $specialty->symptoms_count,
                'appointments_count' => $count,
                'share_percent' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
                'bar_percent' => $count > 0 ? max(6.0, round(($count / $maxSpecialtyAppointments) * 100, 1)) : 0.0,
            ];
        });

        $statusChartSegments = $this->buildDonutSegments($total, [
            ['key' => 'completed', 'label' => 'Hoàn thành', 'count' => $completed, 'stroke' => '#059669', 'dot' => 'bg-emerald-600'],
            ['key' => 'in_progress', 'label' => 'Đang khám', 'count' => $inProgress, 'stroke' => '#2563eb', 'dot' => 'bg-blue-600'],
            ['key' => 'checked_in', 'label' => 'Đã Check-in', 'count' => $checkedIn, 'stroke' => '#4f46e5', 'dot' => 'bg-indigo-600'],
            ['key' => 'pending', 'label' => 'Chờ khám', 'count' => $pending, 'stroke' => '#d97706', 'dot' => 'bg-amber-600'],
            ['key' => 'cancelled', 'label' => 'Đã hủy / Vắng', 'count' => $cancelled, 'stroke' => '#e11d48', 'dot' => 'bg-rose-600'],
        ]);

        $recentLogs = AuditLog::with('actor.role')
            ->latest('id')
            ->limit(6)
            ->get();

        return view('dashboards.admin', [
            'period' => $period,
            'periodLabels' => self::PERIOD_LABELS,
            'periodRangeLabel' => $startDate && $endDate
                ? Carbon::parse($startDate)->format('d/m/Y').' – '.Carbon::parse($endDate)->format('d/m/Y')
                : 'Toàn bộ lịch hẹn trong hệ thống',
            'stats' => [
                'total_appointments' => $total,
                'pending' => $pending,
                'checked_in' => $checkedIn,
                'in_progress' => $inProgress,
                'completed' => $completed,
                'cancelled' => $cancelled,
                'no_show' => $noShow,
                'affected_by_leave' => $affectedByLeave,
                'attendance_rate' => $attendanceRate,
                'cancellation_rate' => $cancellationRate,
                'specialties_count' => $specialties->count(),
                'doctors_count' => Doctor::count(),
                'symptoms_count' => Symptom::count(),
                'day_off_schedules_count' => Schedule::where('is_day_off', true)->count(),
            ],
            'specialtyStats' => $specialtyStats,
            'statusChartSegments' => $statusChartSegments,
            'recentLogs' => $recentLogs,
        ]);
    }

    /**
     * Xuất báo cáo lịch hẹn ra file CSV chuẩn UTF-8 BOM (mở trực tiếp bằng Excel không lỗi tiếng Việt).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $period = $this->resolvePeriod($request->query('period'));
        [$startDate, $endDate] = $this->resolveDateRange($period);

        $filename = sprintf('smart-clinic-bao-cao-%s-%s.csv', $period, now()->format('Ymd-His'));

        $statusLabels = [
            Appointment::STATUS_PENDING => 'Chờ khám',
            Appointment::STATUS_CHECKED_IN => 'Đã tiếp nhận',
            Appointment::STATUS_IN_PROGRESS => 'Đang khám',
            Appointment::STATUS_COMPLETED => 'Hoàn thành',
            Appointment::STATUS_CANCELLED => 'Đã hủy',
        ];

        return response()->streamDownload(function () use ($startDate, $endDate, $statusLabels): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // Ghi UTF-8 BOM để Microsoft Excel nhận diện đúng bảng mã tiếng Việt
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Mã phiếu hẹn',
                'Ngày khám',
                'Giờ bắt đầu',
                'Trạng thái',
                'Số thứ tự',
                'Bệnh nhân',
                'Số điện thoại',
                'Chuyên khoa',
                'Bác sĩ phụ trách',
                'Cơ sở khám',
                'Ảnh hưởng nghỉ đột xuất',
                'Kết quả khám / Lý do hủy',
            ]);

            $query = Appointment::with(['patient', 'doctor.user', 'doctor.specialty', 'doctor.clinic'])
                ->orderByDesc('appointment_date')
                ->orderByDesc('start_time')
                ->orderByDesc('appointment_id');

            $this->applyDateRange($query, $startDate, $endDate);

            $query->chunk(200, function ($appointments) use ($handle, $statusLabels): void {
                foreach ($appointments as $appointment) {
                    $note = $appointment->status === Appointment::STATUS_CANCELLED
                        ? $appointment->cancel_reason
                        : $appointment->examination_note;

                    fputcsv($handle, [
                        $this->sanitizeCsvCell($appointment->appointment_code),
                        $appointment->appointment_date?->format('d/m/Y') ?? '',
                        substr((string) $appointment->start_time, 0, 5),
                        $statusLabels[$appointment->status] ?? $appointment->status,
                        $appointment->queue_number ? '#'.$appointment->queue_number : '',
                        $this->sanitizeCsvCell($appointment->patient?->name),
                        $this->sanitizeCsvCell($appointment->patient?->phone),
                        $this->sanitizeCsvCell($appointment->doctor?->specialty?->specialty_name),
                        $this->sanitizeCsvCell($appointment->doctor?->user?->name),
                        $this->sanitizeCsvCell($appointment->doctor?->clinic?->clinic_name),
                        $appointment->is_affected_by_leave ? 'Có (LH16)' : 'Không',
                        $this->sanitizeCsvCell($note),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolvePeriod(mixed $raw): string
    {
        $period = is_string($raw) ? $raw : 'all';

        return array_key_exists($period, self::PERIOD_LABELS) ? $period : 'all';
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveDateRange(string $period): array
    {
        $today = Carbon::today();

        return match ($period) {
            'today' => [$today->toDateString(), $today->toDateString()],
            '7d' => [$today->copy()->subDays(6)->toDateString(), $today->toDateString()],
            '30d' => [$today->copy()->subDays(29)->toDateString(), $today->toDateString()],
            default => [null, null],
        };
    }

    /**
     * @param  Builder<Appointment>  $query
     */
    private function applyDateRange(Builder $query, ?string $startDate, ?string $endDate): void
    {
        if ($startDate && $endDate) {
            $query->whereDate('appointment_date', '>=', $startDate)
                ->whereDate('appointment_date', '<=', $endDate);
        }
    }

    /**
     * Tính toán các cung tròn cho SVG Donut Chart (chu vi chuẩn 100 đơn vị).
     *
     * @param  array<int, array{key: string, label: string, count: int, stroke: string, dot: string}>  $items
     * @return array<int, array{key: string, label: string, count: int, stroke: string, dot: string, percent: float, dash_array: string, dash_offset: float}>
     */
    private function buildDonutSegments(int $total, array $items): array
    {
        $offset = 25.0; // Bắt đầu từ đỉnh 12 giờ của vòng tròn SVG
        $segments = [];

        foreach ($items as $item) {
            $percent = $total > 0 ? round(($item['count'] / $total) * 100, 1) : 0.0;
            $dashArray = sprintf('%.2f %.2f', $percent, max(0.0, 100.0 - $percent));

            $segments[] = array_merge($item, [
                'percent' => $percent,
                'dash_array' => $dashArray,
                'dash_offset' => round($offset, 2),
            ]);

            $offset -= $percent;
        }

        return $segments;
    }

    /**
     * Chống lỗ hổng CSV Formula Injection (OWASP) khi mở file trên Excel/ Calc.
     */
    private function sanitizeCsvCell(?string $value): string
    {
        $clean = trim((string) $value);
        if ($clean !== '' && in_array($clean[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$clean;
        }

        return $clean;
    }
}
