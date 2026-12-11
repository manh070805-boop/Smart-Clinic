<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Schedule;
use App\Models\Specialty;
use App\Models\Symptom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Cổng thông tin công khai Smart Clinic: Giới thiệu, Chuyên khoa, Bác sĩ & Tra cứu lịch trống (Task 14 / SC22).
     */
    public function index(): View
    {
        $specialties = collect();
        $doctors = collect();
        $availableDates = collect();
        $initialSlots = collect();
        $clinicName = 'Smart Clinic Vinh';
        $clinicAddress = 'Số 182 Lê Duẩn, TP. Vinh, Nghệ An';
        $clinicPhone = '1900 6868';
        $statsData = [
            'doctors' => 0,
            'specialties' => 0,
            'symptoms' => 0,
            'slots' => 0,
        ];

        try {
            if (Schema::hasTable('clinics')) {
                $firstClinic = Clinic::orderBy('clinic_id')->first();
                if ($firstClinic) {
                    $clinicName = $firstClinic->clinic_name;
                    $clinicAddress = $firstClinic->address ?: $clinicAddress;
                    $clinicPhone = $firstClinic->phone ?: $clinicPhone;
                }
            }

            if (Schema::hasTable('specialties')) {
                $specialties = Specialty::with('symptoms')
                    ->withCount('doctors')
                    ->orderBy('specialty_id')
                    ->get();
                $statsData['specialties'] = $specialties->count();
            }

            if (Schema::hasTable('doctors')) {
                $doctors = Doctor::with(['user', 'specialty', 'clinic'])
                    ->orderBy('doctor_id')
                    ->get();
                $statsData['doctors'] = $doctors->count();
            }

            if (Schema::hasTable('symptoms')) {
                $statsData['symptoms'] = Symptom::count();
            }

            if (Schema::hasTable('schedules')) {
                $today = Carbon::today()->toDateString();

                $statsData['slots'] = Schedule::where('status', Schedule::STATUS_AVAILABLE)
                    ->where('is_day_off', false)
                    ->whereDate('work_date', '>=', $today)
                    ->count();

                $availableDates = Schedule::where('status', Schedule::STATUS_AVAILABLE)
                    ->where('is_day_off', false)
                    ->whereDate('work_date', '>=', $today)
                    ->select('work_date')
                    ->distinct()
                    ->orderBy('work_date')
                    ->limit(10)
                    ->pluck('work_date')
                    ->map(fn ($date) => [
                        'value' => Carbon::parse($date)->toDateString(),
                        'label' => Carbon::parse($date)->format('d/m/Y'),
                    ])
                    ->values();

                $defaultDate = $availableDates->first()['value'] ?? null;
                $initialSlots = $this->queryAvailablePublicSlots(null, null, $defaultDate, 18);
            }
        } catch (\Throwable) {
            // Giữ fallback an toàn khi môi trường test chưa chạy migration
        }

        return view('welcome', [
            'clinicName' => $clinicName,
            'clinicAddress' => $clinicAddress,
            'clinicPhone' => $clinicPhone,
            'specialties' => $specialties,
            'doctors' => $doctors,
            'statsData' => $statsData,
            'availableDates' => $availableDates,
            'initialSlots' => $initialSlots,
            'defaultDate' => $availableDates->first()['value'] ?? '',
        ]);
    }

    /**
     * API công khai tra cứu khung giờ khám còn trống theo Chuyên khoa / Bác sĩ / Ngày khám.
     * Tuyệt đối chỉ trả thông tin ca trống, không trả bất kỳ dữ liệu bệnh nhân nào.
     */
    public function schedules(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'specialty_id' => ['nullable', 'integer', 'exists:specialties,specialty_id'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,doctor_id'],
            'work_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $slots = $this->queryAvailablePublicSlots(
            isset($validated['specialty_id']) ? (int) $validated['specialty_id'] : null,
            isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
            $validated['work_date'] ?? null,
            48
        );

        return response()->json([
            'success' => true,
            'total' => $slots->count(),
            'data' => $slots->values(),
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function queryAvailablePublicSlots(?int $specialtyId, ?int $doctorId, ?string $workDate, int $limit): Collection
    {
        $now = Carbon::now();

        $query = Schedule::with(['doctor.user', 'doctor.specialty', 'clinic'])
            ->withCount(['appointments as active_appointments_count' => fn ($q) => $q->active()])
            ->where('status', Schedule::STATUS_AVAILABLE)
            ->where('is_day_off', false)
            ->whereDate('work_date', '>=', $now->toDateString());

        if ($specialtyId !== null) {
            $query->whereHas('doctor', fn ($q) => $q->where('specialty_id', $specialtyId));
        }

        if ($doctorId !== null) {
            $query->where('doctor_id', $doctorId);
        }

        if ($workDate !== null && $workDate !== '') {
            $query->whereDate('work_date', $workDate);
        }

        return $query
            ->orderBy('work_date')
            ->orderBy('start_time')
            ->orderBy('doctor_id')
            ->limit($limit * 2)
            ->get()
            ->filter(function (Schedule $schedule): bool {
                if (! $schedule->work_date) {
                    return false;
                }

                $startAt = Carbon::parse($schedule->work_date->format('Y-m-d').' '.$schedule->start_time);
                $remaining = max(0, (int) $schedule->max_patients - (int) ($schedule->active_appointments_count ?? 0));

                return $startAt->isFuture() && $remaining > 0;
            })
            ->take($limit)
            ->map(function (Schedule $schedule): array {
                $remaining = max(0, (int) $schedule->max_patients - (int) ($schedule->active_appointments_count ?? 0));

                return [
                    'schedule_id' => $schedule->schedule_id,
                    'work_date' => $schedule->work_date?->format('Y-m-d'),
                    'work_date_label' => $schedule->work_date?->format('d/m/Y'),
                    'start_time' => substr((string) $schedule->start_time, 0, 5),
                    'end_time' => substr((string) $schedule->end_time, 0, 5),
                    'remaining_slots' => $remaining,
                    'max_patients' => (int) $schedule->max_patients,
                    'doctor_id' => $schedule->doctor_id,
                    'doctor_name' => $schedule->doctor?->user?->name ?? 'Bác sĩ phụ trách',
                    'doctor_degree' => $schedule->doctor?->degree ?? '',
                    'specialty_id' => $schedule->doctor?->specialty_id,
                    'specialty_name' => $schedule->doctor?->specialty?->specialty_name ?? 'Đa khoa',
                    'clinic_name' => $schedule->clinic?->clinic_name ?? 'Smart Clinic',
                ];
            })
            ->values();
    }
}
