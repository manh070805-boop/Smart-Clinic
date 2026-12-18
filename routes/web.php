<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Doctor\DashboardController as DoctorDashboardController;
use App\Http\Controllers\Doctor\ExaminationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Patient\AppointmentController;
use App\Http\Controllers\Patient\BookingController;
use App\Http\Controllers\Patient\DashboardController as PatientDashboardController;
use App\Http\Controllers\Patient\SymptomAnalysisController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Receptionist\CheckInController;
use App\Http\Controllers\Receptionist\DashboardController as ReceptionistDashboardController;
use Illuminate\Support\Facades\Route;

// Cổng thông tin công khai: Trang chủ, Chuyên khoa, Bác sĩ & Tra cứu lịch trống (Task 14 / SC22)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/public/schedules', [HomeController::class, 'schedules'])
    ->middleware('throttle:60,1')
    ->name('public.schedules');

// Dispatcher trung tâm điều hướng sau khi đăng nhập theo vai trò
Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }
    if ($user->isDoctor()) {
        return redirect()->route('doctor.dashboard');
    }
    if ($user->isReceptionist()) {
        return redirect()->route('receptionist.dashboard');
    }
    if ($user->isPatient()) {
        return redirect()->route('patient.dashboard');
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Nhóm route Quản trị viên (Admin Portal)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export-csv', [AdminDashboardController::class, 'exportCsv'])->name('dashboard.export-csv');

    // Quản lý danh mục Chuyên khoa, Phòng khám, Bác sĩ, Triệu chứng (T4.3 - UC_A02)
    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::post('/catalog/specialties', [CatalogController::class, 'storeSpecialty'])->name('catalog.specialties.store');
    Route::delete('/catalog/specialties/{specialty}', [CatalogController::class, 'destroySpecialty'])->name('catalog.specialties.destroy');
    Route::post('/catalog/clinics', [CatalogController::class, 'storeClinic'])->name('catalog.clinics.store');
    Route::put('/catalog/clinics/{clinic}', [CatalogController::class, 'updateClinic'])->name('catalog.clinics.update');
    Route::delete('/catalog/clinics/{clinic}', [CatalogController::class, 'destroyClinic'])->name('catalog.clinics.destroy');
    Route::post('/catalog/symptoms', [CatalogController::class, 'storeSymptom'])->name('catalog.symptoms.store');
    Route::delete('/catalog/symptoms/{symptom}', [CatalogController::class, 'destroySymptom'])->name('catalog.symptoms.destroy');
    Route::post('/catalog/doctors', [CatalogController::class, 'storeDoctor'])->name('catalog.doctors.store');

    // Quản lý tài khoản & phân quyền (UC_A01)
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role.update');
    Route::patch('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');
    Route::patch('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');

    // Nhật ký thay đổi toàn hệ thống (SC02, SC03)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // Quản lý lịch làm việc & xử lý bác sĩ nghỉ đột xuất (T4.3 - UC_A03, UC_A04, LH16)
    Route::get('/schedules', [AdminScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/schedules', [AdminScheduleController::class, 'store'])->name('schedules.store');
    Route::post('/schedules/{schedule}/day-off', [AdminScheduleController::class, 'markDayOff'])->name('schedules.day-off');
});

// Nhóm route Bác sĩ (Doctor Portal)
Route::middleware(['auth', 'role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
    Route::get('/dashboard', [DoctorDashboardController::class, 'index'])->name('dashboard');

    // Hàng đợi khám bệnh, xem triệu chứng AI & cập nhật tiến trình khám (T4.2)
    Route::get('/queue', [ExaminationController::class, 'index'])->name('queue.index');
    Route::post('/appointments/{appointment}/start', [ExaminationController::class, 'startExam'])->name('appointments.start');
    Route::post('/appointments/{appointment}/complete', [ExaminationController::class, 'completeExam'])->name('appointments.complete');
    Route::post('/appointments/{appointment}/transfer', [ExaminationController::class, 'transferSpecialty'])->name('appointments.transfer');
});

// Nhóm route Lễ tân (Receptionist Portal)
Route::middleware(['auth', 'role:receptionist'])->prefix('receptionist')->name('receptionist.')->group(function () {
    Route::get('/dashboard', [ReceptionistDashboardController::class, 'index'])->name('dashboard');

    // Tiếp nhận (Check-in), cấp số thứ tự, đánh dấu vắng mặt sau 15 phút, đặt lịch vãng lai & theo dõi nghỉ đột xuất (T4.1, UC_R04, Task 16)
    Route::get('/check-in', [CheckInController::class, 'index'])->name('checkin.index');
    Route::post('/check-in/qr', [CheckInController::class, 'quickQrCheckIn'])
        ->middleware('throttle:60,1')
        ->name('checkin.qr');
    Route::post('/walk-in', [CheckInController::class, 'storeWalkIn'])
        ->middleware('throttle:30,1')
        ->name('walk-in.store');
    Route::post('/appointments/{appointment}/check-in', [CheckInController::class, 'checkIn'])->name('appointments.check-in');
    Route::post('/appointments/{appointment}/no-show', [CheckInController::class, 'markNoShow'])->name('appointments.no-show');
    Route::post('/appointments/{appointment}/leave-contacted', [CheckInController::class, 'markLeaveContacted'])->name('appointments.leave-contacted');
});

// Nhóm route Bệnh nhân (Patient Portal)
Route::middleware(['auth', 'role:patient'])->prefix('patient')->name('patient.')->group(function () {
    Route::get('/dashboard', [PatientDashboardController::class, 'index'])->name('dashboard');

    // Quản lý lịch sử đặt lịch, hủy lịch & đổi lịch của Bệnh nhân (T3.3)
    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/{appointment}/reschedule-slots', [AppointmentController::class, 'rescheduleSlots'])->name('appointments.reschedule-slots');
    Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
        ->middleware('throttle:20,1')
        ->name('appointments.cancel');
    Route::post('/appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])
        ->middleware('throttle:20,1')
        ->name('appointments.reschedule');

    // Luồng Đặt lịch khám: Bắt buộc hồ sơ phải đủ CCCD, SĐT, Ngày sinh (SC03, LH17)
    Route::middleware('profile.completed')->group(function () {
        Route::get('/booking', [BookingController::class, 'index'])->name('booking');
        Route::get('/booking/schedules', [BookingController::class, 'schedules'])->name('booking.schedules');
        Route::post('/booking', [BookingController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('booking.store');
        Route::get('/appointments/{appointment}/receipt', [BookingController::class, 'receipt'])->name('booking.receipt');

        // API Phân tích triệu chứng tự nhiên & Gợi ý chuyên khoa (T3.1)
        Route::post('/symptoms/analyze', SymptomAnalysisController::class)
            ->middleware('throttle:15,1')
            ->name('symptoms.analyze');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
