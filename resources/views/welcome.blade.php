@php
    $clinicName = $clinicName ?? 'Smart Clinic Vinh';
    $clinicAddress = $clinicAddress ?? 'Số 182 Lê Duẩn, TP. Vinh, Nghệ An';
    $clinicPhone = $clinicPhone ?? '1900 6868';
    $specialties = $specialties ?? collect();
    $doctors = $doctors ?? collect();
    $availableDates = $availableDates ?? collect();
    $initialSlots = $initialSlots ?? collect();
    $defaultDate = $defaultDate ?? '';
    $statsData = $statsData ?? [
        'doctors' => $doctors->count(),
        'specialties' => $specialties->count(),
        'symptoms' => 0,
        'slots' => $initialSlots->count(),
    ];

    if ($specialties->isEmpty()) {
        $specialties = collect([
            (object) [
                'specialty_id' => 1,
                'specialty_name' => 'Nội tổng quát',
                'description' => 'Khám, tầm soát và điều trị các bệnh lý nội khoa phổ biến: sốt, rối loạn tiêu hóa, huyết áp, tim mạch cơ bản và mệt mỏi kéo dài.',
                'symptoms' => collect([(object) ['symptom_name' => 'Sốt cao'], (object) ['symptom_name' => 'Đau bụng'], (object) ['symptom_name' => 'Chóng mặt'], (object) ['symptom_name' => 'Mệt mỏi']]),
            ],
            (object) [
                'specialty_id' => 2,
                'specialty_name' => 'Tai Mũi Họng',
                'description' => 'Chẩn đoán nội soi và điều trị viêm họng, viêm xoang, viêm tai giữa, ù tai, nghẹt mũi và ho kéo dài cho người lớn & trẻ em.',
                'symptoms' => collect([(object) ['symptom_name' => 'Đau họng'], (object) ['symptom_name' => 'Nghẹt mũi'], (object) ['symptom_name' => 'Ho có đờm'], (object) ['symptom_name' => 'Ù tai']]),
            ],
            (object) [
                'specialty_id' => 3,
                'specialty_name' => 'Da liễu',
                'description' => 'Thăm khám chuyên sâu các bệnh lý da liễu dị ứng, nổi mẩn đỏ, viêm da cơ địa, nấm da, mụn viêm và chăm sóc phục hồi da.',
                'symptoms' => collect([(object) ['symptom_name' => 'Nổi mẩn đỏ'], (object) ['symptom_name' => 'Ngứa da'], (object) ['symptom_name' => 'Mụn viêm']]),
            ],
            (object) [
                'specialty_id' => 4,
                'specialty_name' => 'Cơ xương khớp',
                'description' => 'Điều trị đau nhức cột sống cổ - thắt lưng, thoái hóa khớp gối, tê bì chân tay, chấn thương vận động và phục hồi chức năng.',
                'symptoms' => collect([(object) ['symptom_name' => 'Đau lưng'], (object) ['symptom_name' => 'Đau khớp gối'], (object) ['symptom_name' => 'Tê bì tay chân']]),
            ],
        ]);
    }

    if ($doctors->isEmpty()) {
        $doctors = collect([
            (object) ['doctor_id' => 0, 'specialty_id' => 1, 'name' => 'BS.CKI Nguyễn Văn A', 'specialty' => 'Nội tổng quát', 'clinic' => $clinicName, 'bio' => 'Hơn 12 năm kinh nghiệm chẩn đoán nội khoa tổng quát và tầm soát bệnh lý mạn tính.'],
            (object) ['doctor_id' => 0, 'specialty_id' => 2, 'name' => 'ThS.BS Trần Thị B', 'specialty' => 'Tai Mũi Họng', 'clinic' => $clinicName, 'bio' => 'Chuyên gia nội soi Tai Mũi Họng ít xâm lấn, tận tâm trong điều trị bệnh lý hô hấp trên.'],
            (object) ['doctor_id' => 0, 'specialty_id' => 3, 'name' => 'BS.CKI Lê Văn C', 'specialty' => 'Da liễu', 'clinic' => $clinicName, 'bio' => 'Chuyên sâu điều trị viêm da dị ứng, bệnh lý da miễn dịch và phác đồ cá nhân hóa.'],
            (object) ['doctor_id' => 0, 'specialty_id' => 4, 'name' => 'BS.CKI Phạm Thị D', 'specialty' => 'Cơ xương khớp', 'clinic' => $clinicName, 'bio' => 'Kinh nghiệm dày dặn trong điều trị thoái hóa cột sống, đau thần kinh tọa và khớp gối.'],
        ]);
    }

    $bookingUrl = auth()->check()
        ? (auth()->user()->isPatient() ? route('patient.booking') : route('dashboard'))
        : route('login');

    $departmentImages = [
        asset('medilab/img/departments-1.jpg'),
        asset('medilab/img/departments-2.jpg'),
        asset('medilab/img/departments-3.jpg'),
        asset('medilab/img/departments-4.jpg'),
        asset('medilab/img/departments-5.jpg'),
    ];

    $doctorImages = [
        asset('medilab/img/doctors/doctors-1.jpg'),
        asset('medilab/img/doctors/doctors-2.jpg'),
        asset('medilab/img/doctors/doctors-3.jpg'),
        asset('medilab/img/doctors/doctors-4.jpg'),
    ];
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>{{ $clinicName }} — Hệ Thống Đặt Lịch Khám Bệnh Thông Minh</title>
    <meta name="description" content="Hệ thống quản lý và đặt lịch khám bệnh thông minh tích hợp AI định hướng chuyên khoa, phiếu hẹn QR và check-in một chạm.">

    <link href="{{ asset('medilab/img/favicon.png') }}" rel="icon">
    <link href="{{ asset('medilab/img/apple-touch-icon.png') }}" rel="apple-touch-icon">

    <!-- Fonts hỗ trợ tiếng Việt sắc nét -->
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Medilab Vendor CSS Files -->
    <link href="{{ asset('medilab/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('medilab/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('medilab/vendor/aos/aos.css') }}" rel="stylesheet">
    <link href="{{ asset('medilab/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('medilab/vendor/glightbox/css/glightbox.min.css') }}" rel="stylesheet">
    <link href="{{ asset('medilab/vendor/swiper/swiper-bundle.min.css') }}" rel="stylesheet">

    <!-- Medilab Main CSS File -->
    <link href="{{ asset('medilab/css/main.css') }}" rel="stylesheet">

    <!-- Tùy biến bảng màu Xanh lá Y tế hiện đại (Medical Emerald) -->
    <style>
        :root {
            --default-font: "Be Vietnam Pro", system-ui, -apple-system, sans-serif;
            --heading-font: "Outfit", "Be Vietnam Pro", sans-serif;
            --nav-font: "Be Vietnam Pro", sans-serif;

            --background-color: #ffffff;
            --default-color: #334155;
            --heading-color: #064e3b;
            --accent-color: #059669;
            --surface-color: #ffffff;
            --contrast-color: #ffffff;

            --nav-color: #0f3d2e;
            --nav-hover-color: #059669;
            --nav-mobile-background-color: #ffffff;
            --nav-dropdown-background-color: #ffffff;
            --nav-dropdown-color: #0f3d2e;
            --nav-dropdown-hover-color: #059669;
        }

        .light-background {
            --background-color: #f0fdf4;
            --surface-color: #ffffff;
        }

        .header .topbar {
            background: linear-gradient(90deg, #064e3b 0%, #059669 100%);
        }

        .header .cta-btn {
            background: linear-gradient(135deg, #10b981 0%, #047857 100%);
            font-weight: 600;
            padding: 9px 24px;
            box-shadow: 0 6px 18px rgba(5, 150, 105, 0.25);
        }

        .header .cta-btn:hover {
            background: linear-gradient(135deg, #059669 0%, #065f46 100%);
            transform: translateY(-1px);
        }

        .header .cta-outline-btn {
            color: #059669;
            border: 1.5px solid rgba(5, 150, 105, 0.35);
            border-radius: 50px;
            padding: 7px 18px;
            font-size: 14px;
            font-weight: 600;
            transition: 0.25s;
            background: #ecfdf5;
        }

        .header .cta-outline-btn:hover {
            background: #059669;
            color: #ffffff;
        }

        .brand-mark {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, #10b981 0%, #047857 100%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 20px;
            box-shadow: 0 6px 16px rgba(5, 150, 105, 0.24);
        }

        .hero .welcome h2 {
            color: #064e3b;
            font-weight: 800;
            letter-spacing: -0.02em;
            text-shadow: 0 2px 18px rgba(255, 255, 255, 0.9);
        }

        .hero .welcome p {
            color: #1e293b;
            font-weight: 500;
            max-width: 680px;
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(8px);
            display: inline-block;
            padding: 8px 16px;
            border-radius: 999px;
            border: 1px solid rgba(5, 150, 105, 0.18);
        }

        .hero .content .why-box {
            background: linear-gradient(145deg, #059669 0%, #064e3b 100%);
            border-radius: 18px;
            box-shadow: 0 18px 38px rgba(6, 78, 59, 0.24);
        }

        .hero .content .icon-box {
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(16, 185, 129, 0.18);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .hero .content .icon-box:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px rgba(5, 150, 105, 0.14);
        }

        .ai-banner-card {
            background: linear-gradient(135deg, #064e3b 0%, #059669 58%, #0d9488 100%);
            border-radius: 24px;
            padding: 44px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 22px 45px rgba(6, 78, 59, 0.22);
        }

        .ai-banner-card::after {
            content: "";
            position: absolute;
            right: -60px;
            top: -60px;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(167, 243, 208, 0.28) 0%, transparent 70%);
            pointer-events: none;
        }

        .symptom-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .doctors .team-member {
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        }

        .services .service-item {
            border-radius: 18px;
        }
    </style>
</head>

<body class="index-page">

    <!-- Header Medilab -->
    <header id="header" class="header sticky-top">

        <div class="topbar d-flex align-items-center">
            <div class="container d-flex justify-content-center justify-content-md-between">
                <div class="contact-info d-flex align-items-center flex-wrap gap-2">
                    <i class="bi bi-envelope d-flex align-items-center"><a href="mailto:cskh@smartclinic.vn">cskh@smartclinic.vn</a></i>
                    <i class="bi bi-telephone d-flex align-items-center ms-md-4"><span>1900 6868</span></i>
                    <i class="bi bi-geo-alt d-none d-lg-flex align-items-center ms-4"><span>{{ $clinicAddress }}</span></i>
                </div>
                <div class="d-none d-md-flex align-items-center text-white small fw-medium">
                    <i class="bi bi-clock me-2"></i> Thứ 2 – Chủ Nhật: 07:30 – 17:30
                </div>
            </div>
        </div>

        <div class="branding d-flex align-items-center">
            <div class="container position-relative d-flex align-items-center justify-content-between">
                <a href="{{ url('/') }}" class="logo d-flex align-items-center gap-2 me-auto">
                    <span class="brand-mark"><i class="fa-solid fa-staff-snake"></i></span>
                    <div>
                        <h1 class="sitename mb-0" style="font-size: 24px; line-height: 1.1;">Smart Clinic</h1>
                        <span class="d-none d-sm-block" style="font-size: 11px; color: #059669; font-weight: 600; letter-spacing: 0.04em;">Y TẾ THÔNG MINH &bull; AI TRIAGE</span>
                    </div>
                </a>

                <nav id="navmenu" class="navmenu">
                    <ul>
                        <li><a href="#hero" class="active">Trang chủ</a></li>
                        <li><a href="#about">Quy trình</a></li>
                        <li><a href="#services">Tiện ích số</a></li>
                        <li><a href="#departments">Chuyên khoa</a></li>
                        <li><a href="#doctors">Bác sĩ</a></li>
                        <li><a href="#public-schedules">Lịch trống</a></li>
                        <li><a href="#faq">Hỏi đáp</a></li>
                        <li><a href="#contact">Liên hệ</a></li>
                    </ul>
                    <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
                </nav>

                <div class="d-flex align-items-center gap-2 ms-3">
                    @auth
                        @if (auth()->user()->isPatient())
                            <a class="cta-outline-btn d-none d-md-inline-block" href="{{ route('patient.dashboard') }}">
                                <i class="bi bi-person-check me-1"></i> Cổng Bệnh Nhân
                            </a>
                            <a class="cta-btn" href="{{ route('patient.booking') }}">
                                <i class="bi bi-calendar2-check me-1"></i> Đặt lịch ngay
                            </a>
                        @else
                            <a class="cta-btn" href="{{ route('dashboard') }}">
                                <i class="bi bi-grid-1x2 me-1"></i> Không gian làm việc
                            </a>
                        @endif
                    @else
                        <a class="cta-outline-btn d-none d-sm-inline-block" href="{{ route('login') }}">
                            Đăng nhập
                        </a>
                        @if (Route::has('register'))
                            <a class="cta-outline-btn d-none d-lg-inline-block" href="{{ route('register') }}">
                                Đăng ký
                            </a>
                        @endif
                        <a class="cta-btn" href="{{ route('login') }}">
                            <i class="bi bi-calendar-plus me-1"></i> Đặt lịch khám
                        </a>
                    @endauth
                </div>
            </div>
        </div>

    </header>

    <main class="main">

        <!-- Hero Section -->
        <section id="hero" class="hero section light-background">
            <img src="{{ asset('medilab/img/hero-bg.jpg') }}" alt="Smart Clinic Hero" data-aos="fade-in">

            <div class="container position-relative">
                <div class="welcome position-relative" data-aos="fade-down" data-aos-delay="100">
                    <h2>CHĂM SÓC SỨC KHỎE CHỦ ĐỘNG &amp; THÔNG MINH</h2>
                    <p class="mt-2"><i class="bi bi-stars text-success me-1"></i> Đặt lịch khám trực tuyến &bull; AI định hướng chuyên khoa &bull; Check-in QR không chờ đợi</p>
                </div>

                <div class="content row gy-4">
                    <div class="col-lg-4 d-flex align-items-stretch">
                        <div class="why-box" data-aos="zoom-out" data-aos-delay="200">
                            <h3>Vì sao chọn {{ $clinicName }}?</h3>
                            <p>
                                Hệ thống chuẩn hóa toàn diện hành trình khám bệnh: mô tả triệu chứng tự nhiên để nhận gợi ý chuyên khoa từ AI, giữ chỗ minh bạch chống trùng lịch và xuất phiếu hẹn điện tử kèm mã QR ngay trên điện thoại.
                            </p>
                            <div class="d-flex flex-wrap gap-2 justify-content-center">
                                <a href="{{ $bookingUrl }}" class="more-btn">
                                    <span>Đặt lịch khám ngay</span> <i class="bi bi-chevron-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8 d-flex align-items-stretch">
                        <div class="d-flex flex-column justify-content-center w-100">
                            <div class="row gy-4">
                                <div class="col-xl-4 d-flex align-items-stretch">
                                    <div class="icon-box" data-aos="zoom-out" data-aos-delay="300">
                                        <i class="bi bi-robot"></i>
                                        <h4>AI Phân Tích Triệu Chứng</h4>
                                        <p>Nhập mô tả triệu chứng bằng ngôn ngữ tự nhiên, trợ lý thông minh tự động trích xuất và đề xuất chuyên khoa phù hợp nhất.</p>
                                    </div>
                                </div>

                                <div class="col-xl-4 d-flex align-items-stretch">
                                    <div class="icon-box" data-aos="zoom-out" data-aos-delay="400">
                                        <i class="bi bi-shield-check"></i>
                                        <h4>Đặt Lịch Chống Trùng Chỗ</h4>
                                        <p>Cơ chế khóa giao dịch thời gian thực đảm bảo mỗi khung giờ chỉ nhận đúng một lượt đặt hợp lệ, chủ động hủy/đổi trước 2 giờ.</p>
                                    </div>
                                </div>

                                <div class="col-xl-4 d-flex align-items-stretch">
                                    <div class="icon-box" data-aos="zoom-out" data-aos-delay="500">
                                        <i class="bi bi-qr-code-scan"></i>
                                        <h4>Phiếu Hẹn QR &amp; Check-in 1 Chạm</h4>
                                        <p>Nhận mã phiếu hẹn điện tử và QR Code ngay sau khi đặt, xuất trình tại quầy Lễ tân để cấp số thứ tự tức thì.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- About / Workflow Section -->
        <section id="about" class="about section">
            <div class="container">
                <div class="row gy-4 gx-5 align-items-center">
                    <div class="col-lg-6 position-relative align-self-start" data-aos="fade-up" data-aos-delay="200">
                        <img src="{{ asset('medilab/img/about.jpg') }}" class="img-fluid rounded-4 shadow-sm" alt="Quy trình khám bệnh Smart Clinic">
                        <a href="#appointment" class="pulsating-play-btn" title="Đặt lịch khám ngay"></a>
                    </div>

                    <div class="col-lg-6 content" data-aos="fade-up" data-aos-delay="100">
                        <h3>Quy trình khám chữa bệnh khép kín 4 bước</h3>
                        <p>
                            Smart Clinic loại bỏ hoàn toàn tình trạng xếp hàng lấy số sớm và chọn nhầm phòng khám nhờ luồng nghiệp vụ một chiều minh bạch giữa Bệnh nhân — Lễ tân — Bác sĩ.
                        </p>
                        <ul>
                            <li>
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <div>
                                    <h5>1. Khai báo triệu chứng &amp; Chọn khung giờ trống</h5>
                                    <p>Bệnh nhân hoàn tất hồ sơ CCCD một lần duy nhất, tham khảo gợi ý chuyên khoa từ AI hoặc tự chọn bác sĩ và khung giờ mong muốn.</p>
                                </div>
                            </li>
                            <li>
                                <i class="fa-solid fa-qrcode"></i>
                                <div>
                                    <h5>2. Tiếp đón nhanh bằng Mã QR tại quầy Lễ tân</h5>
                                    <p>Đến cơ sở đúng giờ hẹn, quét mã QR trên phiếu hẹn điện tử để chuyển trạng thái <strong>Checked-in</strong> và nhận số thứ tự vào phòng.</p>
                                </div>
                            </li>
                            <li>
                                <i class="fa-solid fa-user-doctor"></i>
                                <div>
                                    <h5>3. Thăm khám chuyên sâu &amp; Lưu kết quả điện tử</h5>
                                    <p>Bác sĩ nắm trước triệu chứng bệnh nhân đã khai báo, tiến hành khám và lưu kết luận tóm tắt trực tiếp vào lịch sử khám cá nhân.</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- Stats Section -->
        <section id="stats" class="stats section light-background">
            <div class="container" data-aos="fade-up" data-aos-delay="100">
                <div class="row gy-4">
                    <div class="col-lg-3 col-md-6 d-flex flex-column align-items-center">
                        <i class="fa-solid fa-user-doctor"></i>
                        <div class="stats-item">
                            <span data-purecounter-start="0" data-purecounter-end="{{ $statsData['doctors'] }}" data-purecounter-duration="1" class="purecounter"></span>
                            <p>Bác sĩ Chuyên khoa</p>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6 d-flex flex-column align-items-center">
                        <i class="fa-regular fa-hospital"></i>
                        <div class="stats-item">
                            <span data-purecounter-start="0" data-purecounter-end="{{ $statsData['specialties'] }}" data-purecounter-duration="1" class="purecounter"></span>
                            <p>Chuyên khoa Mũi nhọn</p>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6 d-flex flex-column align-items-center">
                        <i class="fa-solid fa-microchip"></i>
                        <div class="stats-item">
                            <span data-purecounter-start="0" data-purecounter-end="{{ $statsData['symptoms'] }}" data-purecounter-duration="1" class="purecounter"></span>
                            <p>Triệu chứng AI Chuẩn hóa</p>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6 d-flex flex-column align-items-center">
                        <i class="fa-regular fa-calendar-check"></i>
                        <div class="stats-item">
                            <span data-purecounter-start="0" data-purecounter-end="{{ $statsData['slots'] }}" data-purecounter-duration="1" class="purecounter"></span>
                            <p>Khung giờ Khám Sẵn sàng</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Services Section -->
        <section id="services" class="services section">
            <div class="container section-title" data-aos="fade-up">
                <h2>Tiện Ích Y Tế Số</h2>
                <p>Trải nghiệm dịch vụ đặt lịch và chăm sóc sức khỏe hiện đại, an toàn dữ liệu và tiết kiệm thời gian tối đa</p>
            </div>

            <div class="container">
                <div class="row gy-4">
                    <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                        <div class="service-item position-relative">
                            <div class="icon"><i class="fas fa-brain"></i></div>
                            <a href="{{ $bookingUrl }}" class="stretched-link">
                                <h3>Định Hướng Chuyên Khoa AI</h3>
                            </a>
                            <p>Phân tích mô tả triệu chứng tự do kết hợp bộ quy tắc y khoa chuẩn hóa để gợi ý đúng chuyên khoa ngay từ đầu.</p>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="200">
                        <div class="service-item position-relative">
                            <div class="icon"><i class="fas fa-calendar-check"></i></div>
                            <a href="{{ $bookingUrl }}" class="stretched-link">
                                <h3>Đặt Khám Theo Khung 30 Phút</h3>
                            </a>
                            <p>Chủ động lựa chọn bác sĩ, ngày khám và khung giờ trống cụ thể, giảm thiểu tối đa thời gian chờ đợi tại sảnh.</p>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="300">
                        <div class="service-item position-relative">
                            <div class="icon"><i class="fas fa-qrcode"></i></div>
                            <a href="{{ $bookingUrl }}" class="stretched-link">
                                <h3>Phiếu Hẹn Điện Tử &amp; In Ấn</h3>
                            </a>
                            <p>Hỗ trợ tải mã QR định dạng PNG sắc nét hoặc in phiếu hẹn trực tiếp để sử dụng thuận tiện cho người cao tuổi.</p>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="400">
                        <div class="service-item position-relative">
                            <div class="icon"><i class="fas fa-arrows-rotate"></i></div>
                            <a href="{{ $bookingUrl }}" class="stretched-link">
                                <h3>Đổi &amp; Hủy Lịch Linh Hoạt</h3>
                            </a>
                            <p>Tự thao tác đổi sang khung giờ mới cùng chuyên khoa hoặc hủy lịch trực tuyến miễn phí trước giờ khám tối thiểu 2 giờ.</p>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="500">
                        <div class="service-item position-relative">
                            <div class="icon"><i class="fas fa-bell"></i></div>
                            <a href="{{ $bookingUrl }}" class="stretched-link">
                                <h3>Bảo Vệ Ngoại Lệ Nghỉ Đột Xuất</h3>
                            </a>
                            <p>Khi bác sĩ có lịch công tác đột xuất, hệ thống tự động đánh dấu ưu tiên hỗ trợ và miễn điều kiện 2 giờ để bệnh nhân đổi lịch.</p>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="600">
                        <div class="service-item position-relative">
                            <div class="icon"><i class="fas fa-file-medical"></i></div>
                            <a href="{{ $bookingUrl }}" class="stretched-link">
                                <h3>Tra Cứu Kết Quả Sau Khám</h3>
                            </a>
                            <p>Theo dõi trọn vẹn lịch sử các lần khám và ghi chú chuyên môn của bác sĩ ngay trong cổng thông tin cá nhân bảo mật.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Departments Section -->
        <section id="departments" class="departments section light-background">
            <div class="container section-title" data-aos="fade-up">
                <h2>Chuyên Khoa Khám Chữa Bệnh</h2>
                <p>Hệ thống chuyên khoa trọng điểm tại {{ $clinicName }} sẵn sàng tiếp nhận đặt lịch trực tuyến mỗi ngày</p>
            </div>

            <div class="container" data-aos="fade-up" data-aos-delay="100">
                <div class="row">
                    <div class="col-lg-3">
                        <ul class="nav nav-tabs flex-column">
                            @foreach ($specialties as $index => $spec)
                                <li class="nav-item">
                                    <a class="nav-link {{ $index === 0 ? 'active show' : '' }}" data-bs-toggle="tab" href="#departments-tab-{{ $index }}">
                                        {{ $spec->specialty_name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="col-lg-9 mt-4 mt-lg-0">
                        <div class="tab-content bg-white p-4 rounded-4 shadow-sm border border-success-subtle">
                            @foreach ($specialties as $index => $spec)
                                <div class="tab-pane {{ $index === 0 ? 'active show' : '' }}" id="departments-tab-{{ $index }}">
                                    <div class="row align-items-center gy-4">
                                        <div class="col-lg-8 details order-2 order-lg-1">
                                            <h3>Chuyên khoa {{ $spec->specialty_name }}</h3>
                                            <p class="fst-italic text-secondary">
                                                {{ $spec->description ?: 'Thăm khám, chẩn đoán và tư vấn điều trị chuyên sâu với đội ngũ bác sĩ giàu kinh nghiệm.' }}
                                            </p>
                                            @if (isset($spec->symptoms) && count($spec->symptoms) > 0)
                                                <div class="mb-3">
                                                    <span class="d-block small fw-bold text-uppercase text-muted mb-2">Triệu chứng thường gặp (AI nhận diện):</span>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        @foreach ($spec->symptoms->take(6) as $sym)
                                                            <span class="symptom-chip">
                                                                <i class="bi bi-check2-circle"></i> {{ $sym->symptom_name }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                            <a href="{{ $bookingUrl }}" class="btn btn-success rounded-pill px-4 py-2 fw-semibold mt-2" style="background-color: #059669; border-color: #059669;">
                                                <i class="bi bi-calendar2-plus me-1"></i> Đặt khám khoa {{ $spec->specialty_name }}
                                            </a>
                                        </div>
                                        <div class="col-lg-4 text-center order-1 order-lg-2">
                                            <img src="{{ $departmentImages[$index % count($departmentImages)] }}" alt="{{ $spec->specialty_name }}" class="img-fluid rounded-3">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Doctors Section -->
        <section id="doctors" class="doctors section">
            <div class="container section-title" data-aos="fade-up">
                <h2>Đội Ngũ Bác Sĩ Phụ Trách</h2>
                <p>Đội ngũ y bác sĩ tận tâm, giàu chuyên môn đang trực tiếp thăm khám tại {{ $clinicName }}</p>
            </div>

            <div class="container">
                <div class="row gy-4">
                    @foreach ($doctors as $index => $doc)
                        @php
                            $docName = isset($doc->user) ? $doc->user->name : ($doc->name ?? 'Bác sĩ chuyên khoa');
                            $docSpec = isset($doc->specialty) && is_object($doc->specialty)
                                ? $doc->specialty->specialty_name
                                : ($doc->specialty ?? 'Đa khoa');
                            $docClinic = isset($doc->clinic) && is_object($doc->clinic)
                                ? $doc->clinic->clinic_name
                                : ($doc->clinic ?? $clinicName);
                            $docBio = $doc->bio ?? ('Phụ trách thăm khám chuyên sâu chuyên khoa ' . $docSpec . ' tại ' . $docClinic . '.');
                        @endphp
                        <div class="col-lg-6" data-aos="fade-up" data-aos-delay="{{ ($index % 4 + 1) * 100 }}">
                            <div class="team-member d-flex align-items-start">
                                <div class="pic">
                                    <img src="{{ $doctorImages[$index % count($doctorImages)] }}" class="img-fluid" alt="{{ $docName }}">
                                </div>
                                <div class="member-info w-100">
                                    <h4>{{ $docName }}</h4>
                                    <span>Chuyên khoa {{ $docSpec }} &bull; {{ $docClinic }}</span>
                                    <p>{{ $docBio }}</p>
                                    <div class="mt-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle px-3 py-2">
                                            <i class="bi bi-circle-fill me-1" style="font-size: 7px;"></i> Đang nhận lịch trực tuyến
                                        </span>
                                         <a href="{{ ($doc->doctor_id ?? 0) > 0 ? '#public-schedules' : $bookingUrl }}"
                                            @if (($doc->doctor_id ?? 0) > 0)
                                                onclick="window.scFilterPublicByDoctor && window.scFilterPublicByDoctor({{ (int) $doc->doctor_id }}, {{ (int) ($doc->specialty_id ?? 0) }})"
                                            @endif
                                            class="fw-semibold small" style="color: #059669;">
                                            Xem lịch trống <i class="bi bi-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Public Available Schedules Finder Section (Task 14 / SC22) -->
        <section id="public-schedules" class="section light-background">
            <div class="container section-title" data-aos="fade-up">
                <h2>Tra Cứu Lịch Trống Công Khai</h2>
                <p>Xem ngay các khung giờ khám còn trống theo chuyên khoa, bác sĩ và ngày khám trước khi đăng nhập đặt lịch</p>
            </div>

            <div class="container" data-aos="fade-up" data-aos-delay="100">
                <div class="bg-white rounded-4 shadow-sm border border-success-subtle p-4 mb-4">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="publicSpecialtyFilter" class="form-label small fw-bold text-uppercase text-secondary mb-1">Chuyên khoa</label>
                            <select id="publicSpecialtyFilter" class="form-select rounded-3">
                                <option value="">Tất cả chuyên khoa</option>
                                @foreach ($specialties as $spec)
                                    <option value="{{ $spec->specialty_id }}">{{ $spec->specialty_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="publicDoctorFilter" class="form-label small fw-bold text-uppercase text-secondary mb-1">Bác sĩ phụ trách</label>
                            <select id="publicDoctorFilter" class="form-select rounded-3">
                                <option value="">Tất cả bác sĩ</option>
                                @foreach ($doctors as $doc)
                                    @if (($doc->doctor_id ?? 0) > 0)
                                        @php
                                            $optDocName = isset($doc->user) ? $doc->user->name : ($doc->name ?? 'Bác sĩ');
                                            $optDocSpec = isset($doc->specialty) && is_object($doc->specialty) ? $doc->specialty->specialty_name : '';
                                        @endphp
                                        <option value="{{ $doc->doctor_id }}" data-specialty="{{ $doc->specialty_id }}">
                                            {{ $doc->degree ? $doc->degree.' ' : '' }}{{ $optDocName }}{{ $optDocSpec ? ' ('.$optDocSpec.')' : '' }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label for="publicDateFilter" class="form-label small fw-bold text-uppercase text-secondary mb-1">Ngày khám</label>
                            <select id="publicDateFilter" class="form-select rounded-3">
                                <option value="">Tất cả ngày tới</option>
                                @foreach ($availableDates as $d)
                                    <option value="{{ $d['value'] }}" @selected($defaultDate === $d['value'])>{{ $d['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2 d-grid">
                            <button type="button" id="publicScheduleSearchBtn" class="btn btn-success rounded-3 fw-semibold py-2" style="background-color: #059669; border-color: #059669;">
                                <i class="bi bi-search me-1"></i> Tra cứu
                            </button>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <span id="publicScheduleCount" class="small fw-semibold text-secondary">
                        Hiển thị {{ $initialSlots->count() }} khung giờ còn trống
                    </span>
                    <a href="{{ $bookingUrl }}" class="small fw-bold" style="color: #059669;">
                        @auth
                            Đi tới trang Đặt lịch ngay &rarr;
                        @else
                            Đăng nhập để giữ chỗ ngay &rarr;
                        @endauth
                    </a>
                </div>

                <div id="publicSchedulesGrid" class="row g-3">
                    @forelse ($initialSlots as $slot)
                        <div class="col-lg-4 col-md-6">
                            <div class="bg-white rounded-4 p-3 border border-success-subtle shadow-sm h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                        <span class="badge rounded-pill px-3 py-2 fw-bold" style="background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">
                                            <i class="bi bi-clock me-1"></i>{{ $slot['start_time'] }} – {{ $slot['end_time'] }}
                                        </span>
                                        <span class="small fw-semibold text-muted">
                                            <i class="bi bi-calendar3 me-1"></i>{{ $slot['work_date_label'] }}
                                        </span>
                                    </div>
                                    <h6 class="fw-bold mb-1" style="color: #064e3b;">
                                        {{ $slot['doctor_degree'] ? $slot['doctor_degree'].' ' : '' }}{{ $slot['doctor_name'] }}
                                    </h6>
                                    <p class="small text-secondary mb-2">
                                        Chuyên khoa <strong>{{ $slot['specialty_name'] }}</strong> &bull; {{ $slot['clinic_name'] }}
                                    </p>
                                </div>
                                <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                    <span class="small fw-semibold text-success">
                                        Còn {{ $slot['remaining_slots'] }}/{{ $slot['max_patients'] }} chỗ
                                    </span>
                                    <a href="{{ $bookingUrl }}" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold">
                                        Đặt lịch ngay &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="bg-white rounded-4 p-4 text-center border border-dashed text-secondary">
                                Hiện chưa có khung giờ trống nào trong khoảng thời gian đã chọn. Vui lòng chọn ngày hoặc chuyên khoa khác.
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <!-- Smart Appointment Callout Section -->
        <section id="appointment" class="appointment section">
            <div class="container" data-aos="zoom-in">
                <div class="ai-banner-card">
                    <div class="row align-items-center gy-4">
                        <div class="col-lg-8">
                            <span class="badge rounded-pill px-3 py-2 mb-3" style="background: rgba(255,255,255,0.18); color: #ecfdf5; font-weight: 600;">
                                <i class="bi bi-stars me-1"></i> TRỢ LÝ AI TRIAGE &amp; ĐẶT LỊCH TRỰC TUYẾN
                            </span>
                            <h2 class="text-white fw-bold mb-3" style="font-size: clamp(1.6rem, 3vw, 2.25rem);">
                                Bạn chưa chắc triệu chứng của mình nên khám chuyên khoa nào?
                            </h2>
                            <p class="mb-0" style="color: rgba(236, 253, 245, 0.92); font-size: 1.02rem;">
                                Chỉ cần mô tả triệu chứng tự nhiên như <em>"Tôi bị đau họng, ho khan và nghẹt mũi 2 ngày nay"</em> — hệ thống AI của Smart Clinic sẽ gợi ý ngay chuyên khoa phù hợp cùng danh sách bác sĩ và khung giờ còn trống.
                            </p>
                        </div>
                        <div class="col-lg-4 text-lg-end">
                            <a href="{{ $bookingUrl }}" class="btn btn-light btn-lg rounded-pill px-4 py-3 fw-bold shadow" style="color: #064e3b;">
                                <i class="bi bi-calendar2-check-fill me-2 text-success"></i>
                                @auth
                                    Vào Đặt Lịch Ngay
                                @else
                                    Đăng Nhập Để Đặt Lịch
                                @endauth
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ Section -->
        <section id="faq" class="faq section light-background">
            <div class="container section-title" data-aos="fade-up">
                <h2>Câu Hỏi Thường Gặp</h2>
                <p>Các quy định đặt, hủy, đổi lịch và tiếp nhận bệnh nhân tại {{ $clinicName }}</p>
            </div>

            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10" data-aos="fade-up" data-aos-delay="100">
                        <div class="faq-container">
                            <div class="faq-item faq-active">
                                <h3>Tôi cần chuẩn bị thông tin gì trước khi đặt lịch khám trực tuyến?</h3>
                                <div class="faq-content">
                                    <p>Để đảm bảo tính xác thực và chống đặt lịch ảo, hồ sơ bệnh nhân cần cập nhật đầy đủ 4 thông tin bắt buộc: Họ và tên, Ngày sinh, Số điện thoại liên hệ và Số Căn cước công dân (CCCD 12 số) trước khi xác nhận đặt lịch.</p>
                                </div>
                                <i class="faq-toggle bi bi-chevron-right"></i>
                            </div>

                            <div class="faq-item">
                                <h3>Tôi có thể hủy hoặc đổi lịch khám trực tuyến trước bao lâu?</h3>
                                <div class="faq-content">
                                    <p>Bệnh nhân được chủ động hủy hoặc đổi sang khung giờ trống khác (thuộc cùng chuyên khoa) khi thời điểm hiện tại còn cách giờ bắt đầu khám tối thiểu <strong>02 giờ</strong>. Hệ thống giữ nguyên lịch cũ nếu khung giờ mới vừa hết chỗ.</p>
                                </div>
                                <i class="faq-toggle bi bi-chevron-right"></i>
                            </div>

                            <div class="faq-item">
                                <h3>Nếu tôi đến trễ so với khung giờ hẹn thì xử lý như thế nào?</h3>
                                <div class="faq-content">
                                    <p>Vui lòng có mặt tại quầy Lễ tân trước giờ hẹn 10–15 phút để quét mã QR Check-in. Nếu quá <strong>15 phút</strong> kể từ giờ bắt đầu khung khám mà chưa tiếp nhận, lịch hẹn có thể được đánh dấu Vắng mặt (No-show) để nhường chỗ cho bệnh nhân khác.</p>
                                </div>
                                <i class="faq-toggle bi bi-chevron-right"></i>
                            </div>

                            <div class="faq-item">
                                <h3>Trường hợp bác sĩ báo nghỉ đột xuất thì lịch hẹn của tôi có bị mất không?</h3>
                                <div class="faq-content">
                                    <p>Tuyệt đối không tự ý xóa lịch. Hệ thống sẽ gắn cờ ưu tiên trên lịch hẹn của bạn để bộ phận Lễ tân chủ động liên hệ hỗ trợ, đồng thời cho phép bạn đổi hoặc hủy lịch ngay lập tức mà không bị giới hạn mốc 2 giờ.</p>
                                </div>
                                <i class="faq-toggle bi bi-chevron-right"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Gallery Section -->
        <section id="gallery" class="gallery section">
            <div class="container section-title" data-aos="fade-up">
                <h2>Không Gian Phòng Khám</h2>
                <p>Cơ sở vật chất hiện đại, sạch sẽ và thân thiện tại {{ $clinicName }}</p>
            </div>

            <div class="container-fluid" data-aos="fade-up" data-aos-delay="100">
                <div class="row g-0">
                    @for ($i = 1; $i <= 8; $i++)
                        <div class="col-lg-3 col-md-4 col-6">
                            <div class="gallery-item">
                                <a href="{{ asset("medilab/img/gallery/gallery-{$i}.jpg") }}" class="glightbox" data-gallery="images-gallery">
                                    <img src="{{ asset("medilab/img/gallery/gallery-{$i}.jpg") }}" alt="Không gian phòng khám {{ $i }}" class="img-fluid">
                                </a>
                            </div>
                        </div>
                    @endfor
                </div>
            </div>
        </section>

        <!-- Contact Section -->
        <section id="contact" class="contact section light-background">
            <div class="container section-title" data-aos="fade-up">
                <h2>Thông Tin Liên Hệ</h2>
                <p>Đội ngũ Lễ tân và Chăm sóc khách hàng {{ $clinicName }} luôn sẵn sàng hỗ trợ bạn</p>
            </div>

            <div class="container" data-aos="fade-up" data-aos-delay="100">
                <div class="row gy-4">
                    <div class="col-lg-4">
                        <div class="info-item d-flex bg-white p-4 rounded-4 shadow-sm h-100">
                            <i class="bi bi-geo-alt flex-shrink-0"></i>
                            <div>
                                <h3>Địa chỉ cơ sở</h3>
                                <p>{{ $clinicAddress }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="info-item d-flex bg-white p-4 rounded-4 shadow-sm h-100">
                            <i class="bi bi-telephone flex-shrink-0"></i>
                            <div>
                                <h3>Tổng đài tư vấn &amp; đặt khám</h3>
                                <p>1900 6868 &bull; 0238 388 6868</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="info-item d-flex bg-white p-4 rounded-4 shadow-sm h-100">
                            <i class="bi bi-envelope flex-shrink-0"></i>
                            <div>
                                <h3>Hộp thư hỗ trợ</h3>
                                <p>cskh@smartclinic.vn</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- Footer Medilab -->
    <footer id="footer" class="footer">
        <div class="container footer-top">
            <div class="row gy-4">
                <div class="col-lg-5 col-md-6 footer-about">
                    <a href="{{ url('/') }}" class="logo d-flex align-items-center gap-2">
                        <span class="brand-mark"><i class="fa-solid fa-staff-snake"></i></span>
                        <span class="sitename">{{ $clinicName }}</span>
                    </a>
                    <div class="footer-contact pt-3">
                        <p>{{ $clinicAddress }}</p>
                        <p class="mt-2"><strong>Hotline:</strong> <span>1900 6868</span></p>
                        <p><strong>Email:</strong> <span>cskh@smartclinic.vn</span></p>
                    </div>
                </div>

                <div class="col-lg-3 col-md-3 footer-links">
                    <h4>Điều hướng nhanh</h4>
                    <ul>
                        <li><a href="#hero">Trang chủ</a></li>
                        <li><a href="#about">Quy trình khám</a></li>
                        <li><a href="#departments">Chuyên khoa</a></li>
                        <li><a href="#doctors">Đội ngũ bác sĩ</a></li>
                        <li><a href="#faq">Quy định đặt lịch</a></li>
                    </ul>
                </div>

                <div class="col-lg-4 col-md-3 footer-links">
                    <h4>Cổng dịch vụ trực tuyến</h4>
                    <ul>
                        @auth
                            <li><a href="{{ route('dashboard') }}">Bảng điều khiển cá nhân</a></li>
                            @if (auth()->user()->isPatient())
                                <li><a href="{{ route('patient.booking') }}">Đặt lịch khám mới</a></li>
                                <li><a href="{{ route('patient.appointments.index') }}">Lịch hẹn của tôi</a></li>
                            @endif
                            <li><a href="{{ route('profile.edit') }}">Hồ sơ tài khoản</a></li>
                        @else
                            <li><a href="{{ route('login') }}">Đăng nhập hệ thống</a></li>
                            @if (Route::has('register'))
                                <li><a href="{{ route('register') }}">Đăng ký tài khoản bệnh nhân</a></li>
                            @endif
                        @endauth
                    </ul>
                </div>
            </div>
        </div>

        <div class="container copyright text-center mt-4">
            <p>© <span>{{ date('Y') }}</span> <strong class="px-1 sitename">{{ $clinicName }}</strong> — Hệ thống Quản lý &amp; Đặt lịch Khám bệnh Thông minh.</p>
        </div>
    </footer>

    <!-- Scroll Top -->
    <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

    <div id="preloader"></div>

    <!-- Medilab Vendor JS Files -->
    <script src="{{ asset('medilab/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('medilab/vendor/aos/aos.js') }}"></script>
    <script src="{{ asset('medilab/vendor/glightbox/js/glightbox.min.js') }}"></script>
    <script src="{{ asset('medilab/vendor/purecounter/purecounter_vanilla.js') }}"></script>
    <script src="{{ asset('medilab/vendor/swiper/swiper-bundle.min.js') }}"></script>
    <script src="{{ asset('medilab/js/main.js') }}"></script>

    <script>
        (function () {
            const endpoint = @json(route('public.schedules'));
            const bookingUrl = @json($bookingUrl);
            const specialtyEl = document.getElementById('publicSpecialtyFilter');
            const doctorEl = document.getElementById('publicDoctorFilter');
            const dateEl = document.getElementById('publicDateFilter');
            const searchBtn = document.getElementById('publicScheduleSearchBtn');
            const gridEl = document.getElementById('publicSchedulesGrid');
            const countEl = document.getElementById('publicScheduleCount');

            if (!specialtyEl || !doctorEl || !dateEl || !gridEl) return;

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function syncDoctorOptions() {
                const selectedSpec = specialtyEl.value;
                Array.from(doctorEl.options).forEach((opt) => {
                    if (!opt.value) return;
                    const match = !selectedSpec || opt.dataset.specialty === selectedSpec;
                    opt.hidden = !match;
                    if (!match && opt.selected) {
                        doctorEl.value = '';
                    }
                });
            }

            async function loadPublicSchedules() {
                const params = new URLSearchParams();
                if (specialtyEl.value) params.set('specialty_id', specialtyEl.value);
                if (doctorEl.value) params.set('doctor_id', doctorEl.value);
                if (dateEl.value) params.set('work_date', dateEl.value);

                countEl.textContent = 'Đang tải danh sách khung giờ trống...';

                try {
                    const response = await fetch(`${endpoint}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || !payload.success) {
                        countEl.textContent = 'Không thể tải lịch trống lúc này. Vui lòng thử lại.';
                        return;
                    }

                    const items = payload.data || [];
                    countEl.textContent = `Hiển thị ${items.length} khung giờ còn trống`;

                    if (items.length === 0) {
                        gridEl.innerHTML = '<div class="col-12"><div class="bg-white rounded-4 p-4 text-center border text-secondary">Không có khung giờ trống phù hợp với bộ lọc hiện tại. Vui lòng thử chọn ngày hoặc chuyên khoa khác.</div></div>';
                        return;
                    }

                    gridEl.innerHTML = items.map((slot) => {
                        const doctorTitle = `${slot.doctor_degree ? slot.doctor_degree + ' ' : ''}${slot.doctor_name}`;
                        return `
                            <div class="col-lg-4 col-md-6">
                                <div class="bg-white rounded-4 p-3 border border-success-subtle shadow-sm h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                            <span class="badge rounded-pill px-3 py-2 fw-bold" style="background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">
                                                <i class="bi bi-clock me-1"></i>${escapeHtml(slot.start_time)} – ${escapeHtml(slot.end_time)}
                                            </span>
                                            <span class="small fw-semibold text-muted">
                                                <i class="bi bi-calendar3 me-1"></i>${escapeHtml(slot.work_date_label)}
                                            </span>
                                        </div>
                                        <h6 class="fw-bold mb-1" style="color: #064e3b;">${escapeHtml(doctorTitle)}</h6>
                                        <p class="small text-secondary mb-2">
                                            Chuyên khoa <strong>${escapeHtml(slot.specialty_name)}</strong> &bull; ${escapeHtml(slot.clinic_name)}
                                        </p>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                        <span class="small fw-semibold text-success">Còn ${escapeHtml(slot.remaining_slots)}/${escapeHtml(slot.max_patients)} chỗ</span>
                                        <a href="${escapeHtml(bookingUrl)}" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold">
                                            Đặt lịch ngay &rarr;
                                        </a>
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('');
                } catch (e) {
                    countEl.textContent = 'Lỗi kết nối khi tra cứu lịch trống. Vui lòng thử lại.';
                }
            }

            specialtyEl.addEventListener('change', () => {
                syncDoctorOptions();
                loadPublicSchedules();
            });
            doctorEl.addEventListener('change', loadPublicSchedules);
            dateEl.addEventListener('change', loadPublicSchedules);
            searchBtn?.addEventListener('click', loadPublicSchedules);

            window.scFilterPublicByDoctor = function (doctorId, specialtyId) {
                if (specialtyId) {
                    specialtyEl.value = String(specialtyId);
                    syncDoctorOptions();
                }
                doctorEl.value = String(doctorId);
                dateEl.value = '';
                loadPublicSchedules();
            };
        })();
    </script>

</body>
</html>
