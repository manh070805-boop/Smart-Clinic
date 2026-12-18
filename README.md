# Smart Clinic — Hệ Thống Quản Lý & Đặt Lịch Khám Bệnh Thông Minh

> **Đồ án phát triển phần mềm**  
> **Sinh viên thực hiện:** Nguyễn Văn Mạnh  
> **Tech Stack chính:** PHP 8.3+ | Laravel | MySQL | Tailwind CSS | Alpine.js | AI Symptom Extraction  

---

## 1. Giới thiệu tổng quan (Overview)

**Smart Clinic** là nền tảng quản lý phòng khám và hỗ trợ đặt lịch khám bệnh trực tuyến được thiết kế theo hướng hiện đại, thân thiện và thông minh. Dự án tập trung giải quyết bài toán giảm thiểu thời gian chờ đợi của bệnh nhân, chuẩn hóa quy trình phân luồng người bệnh và hỗ trợ người dùng lựa chọn đúng chuyên khoa khám thông qua trợ lý AI trích xuất triệu chứng tự động.

### Mục tiêu cốt lõi:
- **Đăng ký & bốc số thứ tự thông minh (Hospital Queue Model):** Bệnh nhân chọn chuyên khoa, bác sĩ, ngày khám và nhận **Số thứ tự khám (`STT #1, #2, #3...`)** ngay lập tức dùng chung giữa đặt online trên web và đặt vãng lai tại quầy; khi Check-in vẫn giữ nguyên STT để người đăng ký/đến trước luôn được ưu tiên.
- **Hỗ trợ định hướng bằng AI (AI Symptom Extraction):** Phân tích mô tả triệu chứng ngôn ngữ tự nhiên (Gemini API kết hợp bộ đối sánh từ khóa & từ đồng nghĩa hoạt động offline) để trích xuất từ 19 triệu chứng chuẩn và gợi ý chuyên khoa phù hợp.
- **Phân quyền và bảo mật chặt chẽ:** Quy định rõ quyền hạn và ranh giới dữ liệu ở tầng Server cho 4 vai trò (Bệnh nhân, Lễ tân, Bác sĩ, Quản trị viên), che PII (CCCD), Security Headers và ghi nhận Audit Log đầy đủ.
- **Quy trình khám liên hoàn & xử lý ngoại lệ thực tế:** Hỗ trợ Quét QR tiếp nhận nhanh, đặt lịch vãng lai (Walk-in), đồng hồ đo thời gian đang khám trực tiếp, phân tuyến chuyển chuyên khoa khi bệnh nhân chọn nhầm khoa, xử lý bác sĩ nghỉ đột xuất (`LH16`) và thông báo tự động In-app/Email.

---

## 2. Kiến trúc công nghệ (Tech Stack)

| Thành phần | Công nghệ sử dụng | Ghi chú |
|---|---|---|
| **Backend Framework** | Laravel 11 / 13 | PHP 8.3+, kiến trúc MVC chuẩn, Eloquent ORM, Service Layer |
| **Authentication** | Laravel Breeze | Quản lý đăng nhập, đăng ký, xác thực phiên bảo mật |
| **Frontend UI** | Blade + Tailwind CSS v4 + Alpine.js | Giao diện Responsive hiện đại, tương tác động mượt mà |
| **Build Tool** | Vite | Biên dịch tài nguyên CSS/JS tốc độ cao |
| **Cơ sở dữ liệu** | MySQL 8.x | Đảm bảo tính nhất quán qua Foreign Keys và Transactions |
| **Trí tuệ nhân tạo (AI)** | LLM Prompting & Rule Matcher | Trích xuất triệu chứng từ văn bản tự do và ánh xạ bộ quy tắc chuyên khoa |

---

## 3. Các vai trò người dùng (Roles & Permissions)

Hệ thống thiết kế phân quyền nghiêm ngặt theo mô hình **RBAC (Role-Based Access Control)** với 4 vai trò chính:

```
                  ┌──────────────────────┐
                  │ Quản trị viên (Admin) │
                  └──────────┬───────────┘
                             │
     ┌───────────────────────┼───────────────────────┐
     │                       │                       │
┌────┴────────────┐  ┌───────┴────────┐  ┌───────────┴──────────┐
│ Bệnh nhân       │  │ Lễ tân         │  │ Bác sĩ               │
│ (Patient)       │  │ (Receptionist) │  │ (Doctor)             │
└─────────────────┘  └────────────────┘  └──────────────────────┘
```

### Chi tiết quyền hạn:
1. **Bệnh nhân (Patient):**
   - Đăng ký, đăng nhập và quản lý hồ sơ cá nhân (bắt buộc hoàn thiện CCCD 12 số duy nhất, Số điện thoại duy nhất, Ngày sinh trước khi đặt lịch).
   - Tra cứu chuyên khoa, đội ngũ bác sĩ và lượt khám còn nhận trong ngày ngay từ trang chủ công khai.
   - Nhập triệu chứng ngôn ngữ tự nhiên -> Nhận gợi ý chuyên khoa từ AI (tùy chọn).
   - Đăng ký lấy **Số thứ tự khám (`STT #N`)**, nhận phiếu hẹn điện tử kèm **mã QR** và thông báo In-app/Email.
   - Hủy lịch hoặc đổi lịch khám (yêu cầu trước giờ khám tối thiểu 2 giờ; miễn mốc 2 giờ khi bác sĩ nghỉ đột xuất `LH16`).
   - Tra cứu lịch sử khám bệnh, kết quả khám & lời dặn của bác sĩ.

2. **Lễ tân (Receptionist):**
   - Tra cứu danh sách lịch hẹn theo ngày, tìm nhanh theo Mã phiếu / CCCD / SĐT / Họ tên.
   - Tiếp đón bệnh nhân bằng thao tác thủ công hoặc **quét mã QR (Camera / Ảnh / Máy quét USB)** -> chuyển `Checked-in` và **giữ nguyên STT đã bốc** (hoặc cấp mới nếu chưa có).
   - **Đặt lịch vãng lai tại quầy (Walk-in)** cho khách đến trực tiếp theo CCCD, bốc số chung dãy STT với đặt online.
   - Đánh dấu vắng mặt (`Cancelled - No Show`) khi bệnh nhân trễ hẹn quá 15 phút và theo dõi hỗ trợ các ca bác sĩ nghỉ đột xuất (`LH16`).

3. **Bác sĩ (Doctor):**
   - Xem không gian tổng quát hiển thị **ca đang khám kèm đồng hồ đo thời gian thực tế (`exam_started_at`)**, hàng đợi sắp khám theo đúng thứ tự **STT tăng dần**, và thao tác ngay tại chỗ.
   - Xem chi tiết triệu chứng bệnh nhân, kết quả trích xuất AI và **hồ sơ bệnh sử các lần khám trước**.
   - Cập nhật tiến trình khám bệnh: `Checked-in` ➔ `In Progress` ➔ `Completed` (kèm kết quả khám & lời dặn).
   - **Phân tuyến chuyển chuyên khoa linh hoạt** nếu phát hiện bệnh nhân chọn nhầm chuyên khoa (kèm lý do chuyển khoa, cấp STT tại khoa đích, ghi Audit Log và gửi thông báo).

4. **Quản trị viên (Admin):**
   - Quản trị tài khoản người dùng, phân vai trò, khóa/mở khóa và đặt lại mật khẩu.
   - Quản lý danh mục cơ sở y tế (Clinics), chuyên khoa (Specialties), bác sĩ (Doctors), triệu chứng chuẩn (Symptoms).
   - Quản lý lịch làm việc của bác sĩ và đánh dấu ca nghỉ đột xuất (`is_day_off`, `LH16`).
   - Xem Dashboard thống kê kèm biểu đồ trực quan, xuất báo cáo CSV và tra cứu nhật ký kiểm toán hệ thống (`audit_logs`).

---

## 4. Quy trình nghiệp vụ cốt lõi (Core Business Workflows)

### 4.1. Vòng đời trạng thái lịch hẹn (Appointment Lifecycle)
Mỗi lịch hẹn tuân theo quy trình chuyển trạng thái 1 chiều nghiêm ngặt:

```mermaid
stateDiagram-v2
    [*] --> Pending: Đặt lịch thành công
    Pending --> Checked_in: Lễ tân xác nhận đến
    Pending --> Cancelled: Bệnh nhân hủy (>2h) / Quá hạn 15p (No-show)
    Checked_in --> In_Progress: Bác sĩ gọi vào khám
    In_Progress --> Completed: Khám hoàn tất
    Completed --> [*]
    Cancelled --> [*]
```

- **Quy tắc chặn sai quy trình (Validation):**
  - Không thể nhảy cóc từ `Pending` thẳng sang `In Progress` hoặc `Completed` mà chưa qua bước lễ tân tiếp nhận.
  - Lịch đã `Checked-in`, `In Progress` hoặc `Completed` tuyệt đối không thể bị hủy (`Cancelled`).
  - Lịch `Completed` không thể đảo ngược trạng thái.

---

### 4.2. Luồng Đặt lịch & Hỗ trợ AI (Booking Flow)
1. **Kiểm tra điều kiện tiên quyết:** Bệnh nhân phải đăng nhập và đã cập nhật số CCCD/Định danh cá nhân.
2. **Khai báo triệu chứng (Tùy chọn):**
   - Bệnh nhân nhập mô tả triệu chứng tự do (ví dụ: *"Tôi bị đau họng 2 ngày nay, nuốt đau và sốt nhẹ"*).
   - Trợ lý AI phân tích và trích xuất danh sách triệu chứng chuẩn (Đau họng, Sốt nhẹ).
   - Hệ thống so khớp bộ quy tắc để đề xuất chuyên khoa ưu tiên (ví dụ: *Tai Mũi Họng*).
   - Bệnh nhân có thể chấp nhận gợi ý hoặc tự chọn chuyên khoa khác theo nguyện vọng.
3. **Lựa chọn khung giờ:** Bệnh nhân chọn Bác sĩ, Ngày khám và Khung giờ còn trống (`Appointment Slot`).
4. **Xác nhận giao dịch (Transaction):**
   - Hệ thống khóa giữ chỗ và kiểm tra tính hợp lệ tại máy chủ (chống đặt trùng bởi 2 người cùng lúc).
   - Tạo mã phiếu hẹn duy nhất, ghi nhận trạng thái ban đầu là `Pending`.

---

### 4.3. Quy tắc Hủy và Đổi lịch (Cancellation & Rescheduling)
- **Hủy lịch:** Chỉ được hủy khi còn **ít nhất 2 giờ** trước giờ khám bắt đầu. Hủy thành công sẽ tự động giải phóng khung giờ cho bệnh nhân khác.
- **Đổi lịch:** Chỉ được đổi khi còn **ít nhất 2 giờ**, chuyển sang một khung giờ mới còn trống thuộc cùng chuyên khoa. Thao tác thực hiện qua Database Transaction để bảo toàn lịch cũ nếu đổi thất bại.

---

## 5. Thiết kế Cơ sở dữ liệu (Database Schema)

Hệ thống được thiết kế theo 2 giai đoạn:

### 5.1. Mô hình 8 bảng cốt lõi (Core Implementation)
Hiện tại, dự án đã triển khai đầy đủ Migration và Eloquent Models cho 8 bảng nền tảng:

1. **`roles`**: Danh mục vai trò (`Patient`, `Receptionist`, `Doctor`, `Admin`).
2. **`users`**: Tài khoản người dùng (tích hợp trường `cccd`, `phone`, `dob`, liên kết `role_id`).
3. **`clinics`**: Thông tin cơ sở y tế / phòng khám (Tên cơ sở, địa chỉ).
4. **`specialties`**: Danh mục chuyên khoa y tế (Nội tổng quát, Tai Mũi Họng, Da liễu, Cơ xương khớp,...).
5. **`doctors`**: Hồ sơ bác sĩ (liên kết `user_id`, `specialty_id`, `clinic_id`).
6. **`symptoms`**: Danh mục triệu chứng chuẩn dùng cho AI mapping (liên kết `specialty_id`).
7. **`schedules`**: Ca làm việc của bác sĩ theo ngày (`work_date`, `start_time`, `end_time`, `is_day_off`).
8. **`appointments`**: Lịch hẹn của bệnh nhân (`patient_id`, `doctor_id`, `schedule_id`, ngày hẹn, giờ khám, `status`, `ai_symptoms`).

### 5.2. Thiết kế ERD mở rộng (Target Architecture - 24 bảng)
Tài liệu thiết kế chi tiết tại [docs/erd.md](docs/erd.md) định hướng mở rộng toàn diện bao gồm:
- **Quản lý giữ chỗ & khung giờ mịn:** `WORK_SHIFTS`, `APPOINTMENT_SLOTS`, `SLOT_RESERVATIONS`, `DOCTOR_LEAVES`.
- **Triệu chứng & AI Logging:** `SYMPTOM_FORMS`, `AI_CONFIG_VERSIONS`, `AI_EXTRACTION_RUNS`, `FORM_SYMPTOMS`.
- **Tập luật gợi ý chuyên khoa:** `RULE_SETS`, `RECOMMENDATION_RULES`, `RULE_CONDITIONS`, `RECOMMENDATION_RUNS`, `RECOMMENDATION_RESULTS`.
- **Nhật ký & Tiếp đón:** `APPOINTMENT_EVENTS`, `CHECK_INS`, `AUDIT_LOGS`.

---

## 6. Cấu trúc thư mục dự án (Project Directory Structure)

```plaintext
Smart-Clinic/
├── app/
│   ├── Http/
│   │   └── Controllers/         # Bộ điều khiển xử lý nghiệp vụ (Auth, Profile,...)
│   └── Models/                  # 8 Eloquent Models cốt lõi (User, Doctor, Appointment,...)
├── config/                      # Cấu hình hệ thống Laravel
├── database/
│   ├── factories/               # Model factories phục vụ sinh dữ liệu test
│   ├── migrations/              # Lược đồ tạo bảng cơ sở dữ liệu
│   └── seeders/                 # Dữ liệu khởi tạo ban đầu (Master Data)
├── docs/                        # Tài liệu đặc tả kỹ thuật chi tiết
│   ├── appointment-rules.md     # Quy tắc đặt, hủy, đổi lịch khám (SC03)
│   ├── appointment-statuses.md  # Đặc tả vòng đời trạng thái & xử lý vắng mặt (SC04)
│   ├── data-dictionary.md       # Từ điển dữ liệu chi tiết các bảng (SC08)
│   ├── erd.md                   # Thuyết minh sơ đồ ERD mở rộng (SC05)
│   ├── mock-categories.md       # Dữ liệu danh mục mô phỏng (SC06)
│   ├── permissions.md           # Ma trận phân quyền RBAC (SC02)
│   └── use-cases.md             # Danh sách Use Case & Quy trình nghiệp vụ (SC07)
├── public/                      # Thư mục web gốc chứa index.php và assets
├── resources/
│   ├── css/                     # Tailwind CSS styles
│   ├── js/                      # Script JS frontend (Alpine.js)
│   └── views/                   # Giao diện Blade Templates
├── routes/
│   ├── auth.php                 # Tuyến đường đăng nhập/đăng ký
│   └── web.php                  # Tuyến đường ứng dụng web
├── tests/                       # Unit & Feature Test cases
├── composer.json                # Quản lý phụ thuộc PHP
├── package.json                 # Quản lý phụ thuộc Node.js & Vite
├── README.md                    # Tài liệu tổng quan dự án
└── TASKS.md                     # Bảng nhiệm vụ chi tiết theo từng giai đoạn (T1.1 -> T5.3)
```

---

## 7. Dữ liệu danh mục mô phỏng & Tài khoản Demo (Demo Master Data)

Hệ thống đi kèm bộ Seeder đầy đủ (`php artisan migrate:fresh --seed`) phục vụ kiểm thử và bảo vệ đồ án:
- **1 Cơ sở khám:** Smart Clinic Vinh (Thành phố Vinh, Nghệ An).
- **4 Chuyên khoa chính:** *Nội tổng quát*, *Tai Mũi Họng*, *Da liễu*, *Cơ xương khớp*.
- **5 Bác sĩ phụ trách:** Phân bổ cho 4 chuyên khoa cùng 420 khung lịch khám trong 7 ngày.
- **19 Triệu chứng chuẩn:** Dùng cho AI trích xuất triệu chứng & gợi ý chuyên khoa.

### Tài khoản mẫu (Mật khẩu mặc định: `password`)
| Vai trò | Email | Ghi chú |
|---|---|---|
| **Quản trị viên (Admin)** | `admin@smartclinic.vn` | Quản lý danh mục, lịch trực, người dùng, Audit Log & CSV |
| **Lễ tân (Receptionist)** | `receptionist@smartclinic.vn` | Tiếp nhận Check-in/QR, đặt vãng lai Walk-in, No-show |
| **Bác sĩ (Doctor)** | `bs.nguyenvana@smartclinic.vn` | Chuyên khoa Nội tổng quát (cùng `bs.tranthib`, `bs.levanc`, `bs.phamthid`, `bs.hoangvane`) |
| **Bệnh nhân đủ hồ sơ** | `patient1@smartclinic.vn` | Đã có CCCD, SĐT, Ngày sinh — đặt lịch & lấy STT ngay |
| **Bệnh nhân thiếu CCCD** | `patient2@smartclinic.vn` | Dùng kiểm chứng chặn đặt lịch khi thiếu CCCD (`LH17`) |

> 🎬 **Kịch bản Demo bảo vệ đồ án (End-to-End):** Xem chi tiết từng bước trình bày tại **[docs/demo-script.md](docs/demo-script.md)**.

---

## 8. Hướng dẫn cài đặt và Khởi chạy (Getting Started)

### Yêu cầu hệ thống:
- PHP >= 8.3 (với các extensions: `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, `curl`)
- Composer >= 2.x
- Node.js >= 18.x & NPM
- MySQL Server >= 8.0 (hoặc MariaDB tương đương qua Laragon / XAMPP)

### Các bước cài đặt:

1. **Di chuyển vào thư mục dự án:**
   ```bash
   cd d:/laragon/www/DA/Smart-Clinic
   ```

2. **Cài đặt các gói phụ thuộc PHP & JavaScript:**
   ```bash
   composer install
   npm install
   ```

3. **Cấu hình biến môi trường (`.env`):**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *Kiểm tra thông số kết nối Database trong file `.env`:*
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=smart_clinic
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Chạy Migration & Seeder để khởi tạo cơ sở dữ liệu mẫu:**
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Biên dịch Assets và Khởi chạy máy chủ:**
   - Môi trường phát triển (hot reload):
     ```bash
     npm run dev
     php artisan serve
     ```
   - Hoặc build bản production và chạy server:
     ```bash
     npm run build
     php artisan serve
     ```
   - Chạy kiểm thử tự động & kiểm tra chuẩn code:
     ```bash
     php artisan test
     ./vendor/bin/pint --test
     ```
   - Truy cập hệ thống tại: `http://127.0.0.1:8000`

---

## 9. Lộ trình phát triển (Milestones & Roadmap)

> 📌 Xem bảng phân rã nhiệm vụ chi tiết theo mã công việc (`T1.1` ➔ `T5.3`, `Task 13` ➔ `Task 16`, `SC24`) tại **[TASKS.md](TASKS.md)**.

- [x] **Giai đoạn 1 (Thiết kế & Kiến trúc):**
  - Hoàn thiện tài liệu nghiệp vụ (Use cases, Quy tắc lịch hẹn, Phân quyền, Từ điển dữ liệu) và ERD 24 bảng.
  - Khởi tạo khung dự án Laravel, Breeze Auth, Tailwind CSS, Migration, Models và Seeders chuẩn `SC06`.
- [x] **Giai đoạn 2 (Chức năng Bệnh nhân & AI):**
  - Hồ sơ cá nhân bắt buộc CCCD/SĐT duy nhất (`LH17`), dịch vụ AI trích xuất triệu chứng & gợi ý chuyên khoa.
  - Luồng đăng ký lấy số thứ tự khám an toàn với Transaction + `lockForUpdate()`, phiếu hẹn QR, hủy/đổi lịch mốc 2 giờ.
- [x] **Giai đoạn 3 (Phân hệ Lễ tân, Bác sĩ & Quản trị viên):**
  - Quầy Tiếp Đón Lễ tân: Check-in thủ công & quét mã QR, đặt vãng lai Walk-in chung dãy STT, đánh dấu No-show sau 15 phút, theo dõi ca nghỉ đột xuất.
  - Không gian Bác sĩ: Dashboard thao tác trực tiếp, đồng hồ thời gian đang khám, hàng đợi theo STT, hồ sơ bệnh sử và phân tuyến chuyển chuyên khoa linh hoạt.
  - Bảng điều khiển Quản trị viên: Danh mục y tế, lịch trực & nghỉ đột xuất (`LH16`), quản lý người dùng, biểu đồ thống kê, xuất CSV và Audit Log che PII.
- [x] **Giai đoạn 4 (Mở rộng, Kiểm thử & Nghiệm thu):**
  - Hệ thống thông báo tự động In-app & Email, trang chủ công khai tra cứu lịch trống, gia cố bảo mật Production (`SecurityHeaders`, `throttle`, PII masking).
  - Bộ kiểm thử tự động 143+ tests PASS 100%, chuẩn hóa PSR-12 bằng Laravel Pint và kịch bản Demo bảo vệ đồ án ([docs/demo-script.md](docs/demo-script.md)).
