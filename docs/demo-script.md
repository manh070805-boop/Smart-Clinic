# 🎬 KỊCH BẢN DEMO BẢO VỆ ĐỒ ÁN — SMART CLINIC (END-TO-END)

> **Tác giả:** Nguyễn Văn Mạnh — Lớp 64K CNTT CLC  
> **Mục tiêu:** Trình bày trọn vẹn vòng đời khám bệnh thực tế trên cả 4 vai trò (Khách/Bệnh nhân → Lễ tân → Bác sĩ → Quản trị viên), nhấn mạnh các điểm kỹ thuật cốt lõi (AI trích xuất triệu chứng, bốc số thứ tự bệnh viện, QR Check-in, phân tuyến chuyển khoa, bảo mật RBAC/PII & kiểm thử tự động).

---

## 0. Chuẩn bị trước khi Demo (2 phút)

1. Khởi tạo lại dữ liệu mẫu sạch (hoặc kiểm tra MySQL `smart_clinic` đã migrate đầy đủ):
   ```bash
   php artisan migrate:fresh --seed
   npm run build
   php artisan serve
   ```
2. Xác nhận nhanh bộ kiểm thử tự động xanh 100% trước giờ bảo vệ:
   ```bash
   php artisan test
   ```
3. Danh sách tài khoản Demo (mật khẩu chung: `password`):
   - **Bệnh nhân đủ hồ sơ:** `patient1@smartclinic.vn`
   - **Bệnh nhân thiếu CCCD:** `patient2@smartclinic.vn`
   - **Lễ tân:** `receptionist@smartclinic.vn`
   - **Bác sĩ Nội tổng quát:** `bs.nguyenvana@smartclinic.vn`
   - **Bác sĩ Tai Mũi Họng:** `bs.levanc@smartclinic.vn`
   - **Quản trị viên:** `admin@smartclinic.vn`

---

## Phần 1 — Cổng thông tin công khai & Ràng buộc hồ sơ (2 phút)

1. Mở trang chủ `http://127.0.0.1:8000` (chưa đăng nhập):
   - Tra cứu danh sách 4 chuyên khoa, 5 bác sĩ và số lượt khám còn trống theo ngày (dữ liệu thật từ DB, không lộ thông tin bệnh nhân).
2. Đăng nhập bằng tài khoản **`patient2@smartclinic.vn`** (chưa có CCCD):
   - Bấm **Đặt lịch khám** → hệ thống tự động chặn (`LH17`) và chuyển về `/profile` kèm cảnh báo bổ sung CCCD, SĐT, Ngày sinh.
   - Thử nhập **SĐT trùng** với `patient1@smartclinic.vn` (`0912345678`) → hệ thống **chặn lưu** và hiển thị **duy nhất 1 khung cảnh báo đỏ** yêu cầu dùng SĐT khác.
   - Nhập CCCD 12 số hợp lệ và SĐT riêng → Lưu thành công.

---

## Phần 2 — AI Trích xuất triệu chứng & Bốc số thứ tự Online (3 phút)

1. Đăng nhập bằng **`patient1@smartclinic.vn`** và vào `/patient/booking`:
   - **Bước 1 (AI Symptom Extraction):** Nhập mô tả tự nhiên *"Tôi bị đau họng, ho có đờm và nghẹt mũi 2 ngày nay"* → bấm **Phân tích triệu chứng**.
   - Chỉ ra AI trích xuất đúng các triệu chứng chuẩn (`Đau họng`, `Ho có đờm`, `Nghẹt mũi`) và gợi ý chuyên khoa **Tai Mũi Họng**.
   - **Bước 2 (Cố tình chọn nhầm khoa để demo phân tuyến ở Phần 4):** Tự chọn sang chuyên khoa **Nội tổng quát** → chọn **BS. Nguyễn Văn A** (chứng minh bệnh nhân có quyền tự quyết, AI chỉ định hướng tham khảo).
   - **Bước 3–4 (Bốc số theo Cách A):** Chọn ngày khám (VD: Ngày mai) → hệ thống hiển thị **STT dự kiến `#1`** và tổng số lượt còn nhận trong ngày (không bắt chọn khung giờ 30 phút).
   - Bấm **Xác Nhận Lấy Số Thứ Tự** → chuyển sang **Phiếu hẹn điện tử** hiển thị rõ **STT `#1`**, **Mã phiếu `SC-...`**, **Mã QR** (tải PNG / in phiếu) và chuông thông báo tăng lên `1`.

---

## Phần 3 — Quầy Tiếp Đón Lễ tân: Vãng lai & QR Check-in giữ STT ưu tiên (3 phút)

1. Đăng nhập bằng **`receptionist@smartclinic.vn`** và vào **Quầy Tiếp Đón** (`/receptionist/check-in`):
   - **Tạo khách vãng lai (Walk-in):** Bấm **`+ Đặt lịch vãng lai (Walk-in)`** → chọn khoa **Nội tổng quát**, **BS. Nguyễn Văn A**, cùng ngày khám ở Phần 2 → thấy hệ thống báo ngay **`Cấp STT #2`** (nối tiếp dãy số với đơn đặt web `#1`!). Nhập CCCD/Họ tên/SĐT khách vãng lai, tích **Check-in ngay** → xác nhận thành công với **`STT #2`**, trạng thái `Đã tiếp nhận`.
   - **Check-in bệnh nhân đặt online bằng QR/Mã phiếu:** Dán mã `SC-...` của `patient1` vào ô **Tiếp nhận nhanh QR** (hoặc quét ảnh QR vừa tải) → bấm **`✓ Tiếp nhận QR`**.
   - **Điểm nhấn nghiệp vụ:** `patient1` chuyển sang `Đã tiếp nhận` và **giữ nguyên `STT #1`** (ưu tiên trước khách vãng lai `STT #2` vì đã đăng ký trước!).
   - Chỉ ra số CCCD trên danh sách tổng được che dạng PII (`********1234`).

---

## Phần 4 — Không gian Bác sĩ: Khám theo STT, Đồng hồ thời gian & Chuyển chuyên khoa (4 phút)

1. Đăng nhập **`bs.nguyenvana@smartclinic.vn`** (Nội tổng quát) tại `/doctor/dashboard`:
   - Quan sát thẻ **Thứ tự hàng đợi chờ khám (Theo STT)**: `patient1` (**`STT #1`**) đứng đầu trước khách vãng lai (**`STT #2`**).
   - Bấm **`▶ Gọi số #1 vào khám`** ngay trên Dashboard → thẻ **Lượt khám hiện tại** hiển thị **`Đang khám • STT #1`** kèm **giờ bắt đầu thực tế (`Bắt đầu HH:mm`)** và **đồng hồ đếm thời gian đang khám chạy trực tiếp (`mm:ss`)**.
   - Bấm **Xem chi tiết** ngay trên thẻ → mở modal thấy đầy đủ mô tả triệu chứng, **kết quả trích xuất AI** (`Đau họng`, `Ho có đờm`, `Nghẹt mũi` — gợi ý *Tai Mũi Họng*) và lịch sử khám trước.
   - **Demo Phân tuyến chuyển chuyên khoa:** Vì bệnh nhân chọn nhầm Nội tổng quát, bấm **`⇄ Chuyển khoa`** → hệ thống gợi ý sẵn **Tai Mũi Họng**, chọn **BS. Lê Văn C**, nhập lý do *"Triệu chứng hô hấp trên thuộc chuyên khoa Tai Mũi Họng"* → xác nhận.
   - Kết quả: ca này biến mất khỏi hàng đợi BS. Nguyễn Văn A, giải phóng phòng để gọi tiếp **`STT #2`**; đồng thời hệ thống ghi `AuditLog` và gửi thông báo cho bệnh nhân & BS. Lê Văn C.
2. Đăng nhập **`bs.levanc@smartclinic.vn`** (Tai Mũi Họng):
   - Thấy chuông thông báo tiếp nhận ca chuyển khoa; trên Dashboard thấy ngay bệnh nhân `patient1` kèm nhãn **`Chuyển từ Nội tổng quát`** và lý do chuyển khoa trong chi tiết.
   - Bấm **Gọi khám** → **✓ Hoàn tất & Ghi kết quả** ngay trên Dashboard (nhập lời dặn bác sĩ) → chuyển `Completed`.

---

## Phần 5 — Quản trị viên (Admin): Nghỉ đột xuất, Thống kê, CSV & Audit Log (2 phút)

1. Đăng nhập **`admin@smartclinic.vn`**:
   - **Dashboard Admin:** Xem biểu đồ lượt khám theo chuyên khoa & trạng thái, bấm **Xuất báo cáo CSV**.
   - **Lịch làm việc & Nghỉ đột xuất (`LH16`):** Đánh dấu 1 ca trực là **Nghỉ đột xuất** → chứng minh hệ thống khóa ca đó và gắn cờ cảnh báo sang tab **Ca nghỉ đột xuất** của Lễ tân mà không xóa lịch hẹn.
   - **Nhật ký hệ thống (`/admin/audit-logs`):** Kiểm tra toàn bộ chuỗi hành động vừa demo (`appointment.booked`, `appointment.walk_in_booked`, `appointment.checked_in`, `appointment.exam_started`, `appointment.transferred_specialty`, `appointment.exam_completed`) đều có tác nhân, thời điểm và **tuyệt đối không lưu CCCD thô**.
