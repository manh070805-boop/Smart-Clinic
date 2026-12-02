# Bản Đồ Ánh Xạ Kịch Bản Test ↔ Code Xử Lý (`TASK 11` / `SC19`)

Tài liệu này giúp tra cứu nhanh: **mỗi thao tác bấm trên giao diện khi test `TASK 11`** được xử lý bởi **Route → Controller → Service → Model → View** nào trong mã nguồn `Smart-Clinic`.

---

## 1. Mục 1 — Dashboard động của Bệnh nhân (`/patient/dashboard`) & Phiếu hẹn điện tử

| Thao tác / Thành phần trên màn hình | Route & File xử lý | Hàm / Phương thức chịu trách nhiệm | Nhiệm vụ cụ thể |
|---|---|---|---|
| Truy cập `/patient/dashboard` | [routes/web.php](../routes/web.php) → [Patient/DashboardController.php](../app/Http/Controllers/Patient/DashboardController.php) | `DashboardController::index()` | Đếm tổng số lịch theo trạng thái bằng 1 query `GROUP BY status`; tìm **Lịch hẹn sắp tới gần nhất** (`active()`, `appointment_date >= today`); đếm số lịch `is_affected_by_leave = true` (`LH16`); lấy **Kết quả khám gần nhất** (`STATUS_COMPLETED`). |
| Hiển thị 4 thẻ số liệu, banner đỏ `LH16`, thẻ lịch sắp tới & kết quả khám gần nhất | [dashboards/patient.blade.php](../resources/views/dashboards/patient.blade.php) | Blade template | Hiển thị động `$stats`, `$upcomingAppointment`, `$latestCompleted` và cảnh báo thiếu CCCD qua `User::hasCompleteBookingProfile()`. |
| Mở **Phiếu hẹn điện tử** & xem trạng thái thời gian thực | [BookingController.php](../app/Http/Controllers/Patient/BookingController.php) → [patient/receipt.blade.php](../resources/views/patient/receipt.blade.php) | `BookingController::receipt()` | Kiểm tra quyền chủ sở hữu (`403` nếu khác `patient_id`), load quan hệ bác sĩ/phòng khám; view `receipt.blade.php` ánh xạ động 5 trạng thái (`pending` / `checked_in` / `in_progress` / `completed` / `cancelled`), hiện **STT `#queue_number`**, cảnh báo `LH16`, kết quả khám và lý do hủy. |

---

## 2. Mục 2 — Luồng Lễ tân Check-in → Bác sĩ Khám, Ghi kết quả & Xem lịch sử (`UC_D02`, `UC_P07`)

| Thao tác / Thành phần trên màn hình | Route & File xử lý | Hàm / Phương thức chịu trách nhiệm | Nhiệm vụ cụ thể |
|---|---|---|---|
| Mở Dashboard Lễ tân (`/receptionist/dashboard`) | [Receptionist/DashboardController.php](../app/Http/Controllers/Receptionist/DashboardController.php) → [dashboards/receptionist.blade.php](../resources/views/dashboards/receptionist.blade.php) | `DashboardController::index()` gọi `ReceptionistCheckInService::getDailySummary()` | Tính thống kê hôm nay, đếm số lịch `pending` quá 15 phút (`$noShowEligibleCount`) và số ca nghỉ đột xuất chưa gọi (`$uncontactedLeaveCount`). |
| Bấm **✓ Tiếp nhận (Check-in)** | `POST /receptionist/appointments/{appointment}/check-in` → [CheckInController.php](../app/Http/Controllers/Receptionist/CheckInController.php) → [ReceptionistCheckInService.php](../app/Services/ReceptionistCheckInService.php) | `CheckInController::checkIn()` → `ReceptionistCheckInService::checkIn()` | Khóa dòng bằng `lockForUpdate()`, kiểm tra trạng thái `pending` & không phải ca nghỉ đột xuất, tính `MAX(queue_number) + 1` theo bác sĩ trong ngày, đổi sang `checked_in` và ghi `audit_logs` (`appointment.checked_in`). |
| Mở Dashboard Bác sĩ (`/doctor/dashboard`) | [Doctor/DashboardController.php](../app/Http/Controllers/Doctor/DashboardController.php) → [dashboards/doctor.blade.php](../resources/views/dashboards/doctor.blade.php) | `DashboardController::index()` | Đếm số lượt hôm nay theo trạng thái, tìm bệnh nhân đang khám (`$currentInProgress`) hoặc tiếp theo (`$nextCheckedIn`), tải các ca trực hôm nay kèm `withCount()`. |
| Mở hàng đợi Bác sĩ (`/doctor/queue`) & xem **Lịch sử các lần khám trước** | [ExaminationController.php](../app/Http/Controllers/Doctor/ExaminationController.php) → [DoctorExaminationService.php](../app/Services/DoctorExaminationService.php) → [doctor/queue.blade.php](../resources/views/doctor/queue.blade.php) | `getQueueAppointments()` & `getPatientCompletedHistoryMap()` | Chỉ lấy lịch của đúng bác sĩ đang đăng nhập (`PQ05`), gom lịch sử 5 lần khám `completed` gần nhất của tất cả bệnh nhân trên màn hình bằng **1 query `whereIn`** (không N+1) và truyền vào modal Alpine.js. |
| Bấm **▶ Bắt đầu khám** | `POST /doctor/appointments/{appointment}/start` → [ExaminationController.php](../app/Http/Controllers/Doctor/ExaminationController.php) → [DoctorExaminationService.php](../app/Services/DoctorExaminationService.php) | `DoctorExaminationService::startExam()` | Chặn thao tác trên lượt khám của bác sĩ khác (`PQ06`), bắt buộc trạng thái hiện tại là `checked_in` (`SC04`), chuyển sang `in_progress` + ghi `audit_logs` (`appointment.exam_started`). |
| Bấm **✓ Hoàn tất & Ghi kết quả** | `POST /doctor/appointments/{appointment}/complete` → [ExaminationController.php](../app/Http/Controllers/Doctor/ExaminationController.php) → [DoctorExaminationService.php](../app/Services/DoctorExaminationService.php) | `DoctorExaminationService::completeExam()` | Validate `examination_note` (tối đa 1.000 ký tự), kiểm tra đang ở `in_progress`, cập nhật `status = completed` + lưu `examination_note` + ghi `audit_logs` (`appointment.exam_completed`). |
| Bệnh nhân xem lại kết quả khám & lọc lịch sử | [patient/appointments.blade.php](../resources/views/patient/appointments.blade.php) & [patient/receipt.blade.php](../resources/views/patient/receipt.blade.php) | Blade `@if ($appointment->examination_note)` + bộ lọc Alpine.js | Hiển thị khung xanh **Kết quả khám & Dặn dò của Bác sĩ** ngay trên thẻ lịch sử và trên Phiếu hẹn điện tử; lọc nhanh theo *Tất cả / Đang hoạt động / Hoàn thành / Đã hủy*. |

---

## 3. Mục 3 — Luồng Nghỉ Đột Xuất (`LH16`), Đánh Dấu Đã Liên Hệ (`UC_R04`) & Miễn Mốc 2 Giờ

| Thao tác / Thành phần trên màn hình | Route & File xử lý | Hàm / Phương thức chịu trách nhiệm | Nhiệm vụ cụ thể |
|---|---|---|---|
| Admin mở màn hình Lịch làm việc gọn (`/admin/schedules`) | [Admin/ScheduleController.php](../app/Http/Controllers/Admin/ScheduleController.php) → [admin/schedules.blade.php](../resources/views/admin/schedules.blade.php) | `ScheduleController::index()` | Dùng `withCount()` đếm lịch active, gom nhóm theo `Ngày + Bác sĩ` (`$scheduleGroups`) để hiển thị dạng thẻ lưới 6 cột nhỏ gọn kèm form tạo đóng/mở và chip lọc ngày nhanh. |
| Admin bấm **Nghỉ đột xuất** trên 1 khung giờ | `POST /admin/schedules/{schedule}/day-off` → [AdminScheduleService.php](../app/Services/AdminScheduleService.php) | `AdminScheduleService::markDayOff()` | Khóa `Schedule`, đặt `is_day_off = true`, `status = cancelled`; tự động cập nhật `is_affected_by_leave = true` cho tất cả lịch `pending` thuộc ca đó (không xóa lịch) + ghi `audit_logs` (`schedule.day_off`). |
| Lễ tân bấm **✓ Đánh dấu đã liên hệ** (tab *Nghỉ đột xuất*) | `POST /receptionist/appointments/{appointment}/leave-contacted` → [CheckInController.php](../app/Http/Controllers/Receptionist/CheckInController.php) → [ReceptionistCheckInService.php](../app/Services/ReceptionistCheckInService.php) | `ReceptionistCheckInService::markLeaveContacted()` | Kiểm tra quyền Lễ tân & kiểm tra `is_affected_by_leave = true`, lưu `leave_contacted_at`, `leave_contacted_by`, `leave_support_note` + ghi `audit_logs` (`appointment.leave_contacted`). |
| Bệnh nhân được **miễn mốc 2 giờ** khi đổi/hủy ca `LH16` | [Appointment.php](../app/Models/Appointment.php) → [AppointmentManagementService.php](../app/Services/AppointmentManagementService.php) | `Appointment::canBeCancelledOrRescheduled()` & `AppointmentManagementService::reschedule()` | Trả về `true` ngay nếu `status === pending` và `is_affected_by_leave === true` (bỏ qua kiểm tra `>= 120 phút`). Khi đổi lịch xong, tự reset `is_affected_by_leave = false` và xóa sạch `leave_contacted_*`, đồng thời ghi `audit_logs` (`appointment.rescheduled`). |

---

## 4. Mục 4 — Tra Cứu Nhật Ký Hệ Thống (`/admin/audit-logs`)

| Thao tác / Thành phần trên màn hình | Route & File xử lý | Hàm / Phương thức chịu trách nhiệm | Nhiệm vụ cụ thể |
|---|---|---|---|
| Ghi nhật ký tự động từ mọi Service | [AuditLogService.php](../app/Services/AuditLogService.php) | `AuditLogService::record()` & `sanitize()` | Tự lấy `actor_id`, `ip_address`, lọc bỏ trường nhạy cảm (`password`, `cccd`, `token`, `secret`) và lưu vào bảng `audit_logs`. |
| Admin tra cứu & xem thay đổi Trước / Sau tiếng Việt | [AuditLogController.php](../app/Http/Controllers/Admin/AuditLogController.php) → [AuditLog.php](../app/Models/AuditLog.php) → [admin/audit-logs.blade.php](../resources/views/admin/audit-logs.blade.php) | `AuditLogController::index()` & `AuditLog::formatValues()` | Lọc theo `action`, `date`, `search` (phân trang 20 dòng), dịch JSON `old_values`/`new_values` sang nhãn & giá trị tiếng Việt dễ đọc. |

---

## 5. Giải Thích Quy Tắc "Quá Giờ Hẹn" Theo Đặc Tả `SC04`

| Tình huống thực tế khi đồng hồ vượt qua `start_time` | Trạng thái hiện tại | Ai xử lý để kết thúc cuộc hẹn? | Code kiểm tra ở đâu? |
|---|---|---|---|
| **Bệnh nhân chưa đến** (quá giờ hẹn **≥ 15 phút**) | `pending` | **Lễ tân** bấm **Đánh dấu Vắng mặt (No-show)** → chuyển `cancelled` và mở lại khung giờ (`available`). *(Hệ thống không tự hủy ngầm để tránh hủy nhầm người đang đứng chờ làm thủ tục tại quầy).* | `Appointment::isNoShowEligible()` & `ReceptionistCheckInService::markNoShow()` |
| **Bệnh nhân đã Check-in hoặc Đang khám** (dù đồng hồ đã qua khung 30 phút) | `checked_in` / `in_progress` | **Đúng — bắt buộc Bác sĩ xác nhận Hoàn tất khám (`completed`)** thì cuộc hẹn mới kết thúc, vì thực tế khám bệnh có thể kéo dài hơn dự kiến và cần Bác sĩ ghi nhận kết quả khám (`SC04` mục 2 & 3). | `DoctorExaminationService::startExam()` & `completeExam()` |

---

## 6. Kiểm Thử Tự Động Bảo Vệ Các Luồng Trên

- File test: [tests/Feature/Task11LifecycleAndDashboardsTest.php](../tests/Feature/Task11LifecycleAndDashboardsTest.php)
  - `test_doctor_can_record_examination_note_and_patient_and_history_display_it`
  - `test_patient_affected_by_leave_bypasses_two_hour_rule_while_normal_appointment_is_blocked`
  - `test_receptionist_can_mark_leave_contacted_and_non_receptionist_is_forbidden`
  - `test_dynamic_dashboards_render_live_stats_for_patient_receptionist_and_doctor` (bao gồm kiểm chứng Phiếu hẹn điện tử cập nhật đúng `Đã tiếp nhận (Check-in)` & `STT #1`)
