# POLYMEE (WEB212) - MASTER KNOWLEDGE BASE & SYSTEM DOCUMENTATION FOR AI AGENTS

> **DÀNH CHO AI TIẾP QUẢN DỰ ÁN (AI-TO-AI CONTEXT HANDOVER DOCUMENT)**  
> *Tài liệu này được biên soạn toàn diện, chi tiết và có cấu trúc logic cao nhất để bất kỳ AI Agent nào khi đọc đều có thể nắm bắt 100% ngữ cảnh nghiệp vụ, kiến trúc mã nguồn, quy ước thiết kế UI/UX, cơ sở dữ liệu, phân quyền RBAC và hệ thống kiểm thử tự động của dự án PolyMee mà không cần hỏi lại người dùng.*

---

## 1. TỔNG QUAN DỰ ÁN & BỐI CẢNH HỌC PHẦN

- **Tên dự án:** **PolyMee** – Nền tảng số hóa quản lý sự kiện, phân rã ca trực, điều phối Cộng tác viên (CTV) thông minh tích hợp Trí tuệ nhân tạo (AI Assistant) & Nghiệm thu hợp đồng điện tử.
- **Học phần:** WEB212 – *Phát triển dự án Website với AI*
- **Đơn vị đào tạo:** Trường Cao đẳng FPT Polytechnic (Cơ sở TP. Đồng Nai)
- **Giảng viên hướng dẫn:** Thầy Phan Hoàng Khải
- **Nhóm tác giả (Nhóm 1):**
  1. **Đinh Nguyễn Phương Anh (MSSV: PI03084)** – Trưởng nhóm: Kiến trúc sư hệ thống, UI/UX Designer, Backend & AI Function Calling Lead.
  2. **Dương Ngọc Hân (MSSV: PI02895)** – CSDL 3NF, Data Dictionary, Test Scenarios.
  3. **Lê Đức Mạnh (MSSV: PI03067)** – Backend API, Nghiệm thu hợp đồng & Quyết toán thù lao.
  4. **Hoàng Minh Luận (MSSV: PI03015)** – Báo cáo kỹ thuật & QA Testing.

---

## 2. BỐI CẢNH NGHIỆP VỤ & 4 BÀI TOÁN CỐT LÕI POLYMEE GIẢI QUYẾT

Tại FPT Polytechnic Đồng Nai, mỗi kỳ diễn ra hàng chục sự kiện lớn nhỏ (*FPoly TechDay, Lễ Khai giảng/Tốt nghiệp, Workshop AI, Giải đấu Poly Champion, Triển lãm Creative...*). Quy trình thủ công trước đây gặp 4 điểm nghẽn nghiêm trọng mà PolyMee giải quyết triệt để:

1. **Mất thời gian tìm kiếm và liên hệ CTV:** Trước đây đăng bài Zalo/Facebook phân tán, thiếu danh bạ kỹ năng (MC, Media tele, Mixer âm thanh, Setup). PolyMee cung cấp kho hồ sơ CTV số hóa, lọc tức thì CTV đang rảnh và có kỹ năng tương thích.
2. **Khó khăn thu thập CCCD, VNeID, STK để tạo Hợp đồng nghiệm thu (`HDNT`):** Sinh viên thường gửi nhầm số tài khoản hoặc ảnh CCCD mờ. PolyMee số hóa quy trình: sinh viên lưu sẵn STK, CCCD, VNeID Mức 2 trong hồ sơ; khi hoàn thành ca trực, hệ thống tự động sinh Hợp đồng điện tử kèm mã định danh và hỗ trợ in ấn A4 chuẩn mẫu kế toán.
3. **Trùng lịch học / trùng ca trực (Collision):** Sinh viên đăng ký chồng chéo ca trực. PolyMee áp dụng thuật toán **Interval Collision Detection** ngăn chặn đăng ký giao thoa thời gian thực tại tầng Backend.
4. **Gian lận minh chứng chấm công (Zero-Fraud Proof Verification):** Chống nộp ảnh cũ hoặc báo cáo khống qua luồng minh chứng kép: ảnh chụp hiện trường thực tế kết hợp trích xuất link Google Drive sản phẩm truyền thông.

---

## 3. CÔNG NGHỆ & KIẾN TRÚC MÃ NGUỒN (SYSTEM ARCHITECTURE)

### 3.1. Tech Stack
- **Backend:** PHP 8.2+ OOP theo mô hình kiến trúc MVC (Model - View - Controller), chuẩn PSR-4, Singleton Database Connection, PDO Prepared Statements 100% chống SQL Injection, Session Security, CSRF Tokens.
- **Database:** Hỗ trợ linh hoạt cả **SQLite** (`database/polymee.sqlite` – sẵn sàng chạy ngay không cần cài đặt MySQL Server) và **MySQL** (`database/schema_mysql.sql`).
- **Frontend:**
  - **Single Page Application (SPA) Central Hub:** `app/views/dashboard/index.php` tích hợp chuyển tab không tải lại trang (`navigateToPage(tabName)`), sử dụng Bootstrap 5.3.3, Bootstrap Icons, FontAwesome 6, Google Font Plus Jakarta Sans.
  - **Layout độc lập cho các trang ngoài:** Sử dụng `app/views/layouts/header.php` kết hợp Tailwind CSS FPoly Theme (Cam FPT `#F26F21` / `#EA580C`, Slate Navy `#0F172A`).
- **AI Engine:** Module AI Assistant (`app/controllers/AiAssistantController.php`) mô phỏng Function Calling và NLP Regex trích xuất link Google Drive, tích hợp chat widget nổi (`app/views/ai/widget.php`) và modal điều hành trong Dashboard.

### 3.2. Cấu trúc cây thư mục (Directory Tree)
```text
polymee/
├── app/
│   ├── controllers/
│   │   ├── AdminController.php         # Quản trị viên, duyệt phân quyền, Audit Trail
│   │   ├── AiAssistantController.php  # API Function Calling AI & Xử lý chatbox
│   │   ├── AuthController.php         # Đăng nhập, đăng ký, đăng xuất, đổi mật khẩu
│   │   ├── BaseController.php         # Controller cha chứa hàm render() layout chung
│   │   ├── DashboardController.php    # Điều phối SPA Dashboard 3 tầng, ca trực, nghiệm thu
│   │   ├── EventController.php        # Chi tiết sự kiện & danh sách phân rã ca trực
│   │   ├── HomeController.php         # Trang chủ giới thiệu sự kiện FPT Polytechnic
│   │   └── ShiftController.php        # Đăng ký ca, hủy ca, xem ca của tôi
│   ├── helpers/
│   │   ├── DynamicQrHelper.php        # Sinh mã QR động điểm danh
│   │   ├── RolePermissionHelper.php   # Ma trận phân quyền RBAC 5 vai trò
│   │   └── SessionHelper.php          # Quản lý phiên đăng nhập, Flash messages, CSRF
│   ├── models/
│   │   ├── BaseModel.php              # Lớp cơ sở thao tác PDO
│   │   ├── DriveSubmissionModel.php   # Lưu vết nộp link Drive nghiệm thu sản phẩm
│   │   ├── EventModel.php             # Thao tác bảng events, locations, thống kê
│   │   ├── ShiftModel.php             # Thao tác ca trực, đăng ký, duyệt CTV
│   │   └── UserModel.php              # Người dùng, vai trò, hồ sơ CCCD/STK/VNeID
│   ├── services/
│   │   └── CollisionService.php       # Thuật toán kiểm tra xung đột thời gian ca trực
│   └── views/
│       ├── admin/
│       │   ├── dashboard.php          # Bảng điều khiển admin độc lập
│       │   └── qr_projector.php       # Màn hình máy chiếu QR điểm danh sự kiện
│       ├── ai/
│       │   └── widget.php             # Floating chatbox Trợ lý AI PolyMee
│       ├── auth/
│       │   ├── login.php              # Giao diện đăng nhập
│       │   └── register.php           # Giao diện đăng ký CTV
│       ├── dashboard/
│       │   └── index.php              # TRUNG TÂM SPA: 17 panels đa chức năng cho mọi role
│       ├── events/
│       │   ├── detail.php             # Trang chi tiết sự kiện ngoài layout
│       │   └── my_shifts.php          # Trang lịch trực sinh viên ngoài layout
│       ├── home/
│       │   └── index.php              # Trang chủ cổng thông tin sự kiện
│       └── layouts/
│           ├── footer.php             # Chân trang dùng chung
│           └── header.php             # Header chuẩn hóa dùng chung cho các trang độc lập
├── config/
│   ├── config.php                     # Hằng số cấu hình hệ thống (SITE_NAME, CAMPUS, HOTLINE)
│   └── database.php                   # Cấu hình chuỗi kết nối PDO SQLite / MySQL
├── core/
│   ├── App.php                        # Bộ định tuyến Router URL (Routing Engine)
│   ├── Controller.php                 # Controller gốc
│   └── Database.php                   # Singleton Pattern quản lý kết nối CSDL
├── database/
│   ├── polymee.sqlite                 # Cơ sở dữ liệu SQLite chính đầy đủ dữ liệu thực tế
│   ├── schema_mysql.sql               # File DDL CSDL chuẩn MySQL 3NF
│   ├── schema_sqlserver.sql           # File DDL bổ trợ cho SQL Server
│   └── seed_data.php                  # Script tự động tạo bảng & nạp Mock Data mẫu
├── docs/                              # Tài liệu kỹ thuật, sơ đồ ERD, kiến trúc
├── public/
│   ├── assets/
│   │   ├── css/style.css              # Stylesheet hệ thống, chuẩn hóa layout & Topbar
│   │   └── images/
│   │       └── fpt_polytechnic_logo.png # Logo chính hãng FPT Polytechnic
│   ├── index.php                      # File khởi đầu tiếp nhận mọi Request (Entry Point)
│   └── .htaccess                      # Rewrite URL sạch (Pretty URLs)
└── tests/
    ├── test_flow.php                  # Kiểm thử toàn diện 29 luồng nghiệp vụ & DB
    ├── test_header_audit.php          # Kiểm thử tự động 37 tiêu chí Header & Breadcrumb
    ├── test_mockup_panels.php         # Kiểm tra tính toàn vẹn 8 Mockup Panels trong SPA
    └── test_viewport_compact.php      # Kiểm tra quy chuẩn không zoom/scale và Fit-to-Viewport
```

---

## 4. MA TRẬN PHÂN QUYỀN RBAC (5 VAI TRÒ) & TÀI KHOẢN THỰC THỬ

Mọi tài khoản đều có mật khẩu mặc định là: **`123456`**

| ID | Vai Trò (Role) | Mã Người Dùng | Email Đăng Nhập | Họ Và Tên Thực Tế | Thẩm Quyền Đặc Thù |
|:---:|:---|:---:|:---|:---|:---|
| **1** | **Admin** | `ADMIN001` | `admin@fpoly.edu.vn` | Quản Trị Viên Hệ Thống | Toàn quyền cấu hình, quản lý tài khoản, cấp vai trò, xem Audit Trail, xóa tài khoản. |
| **2** | **Organizer** | `GV0102` | `khai.phan@fpt.edu.vn` | Thầy Phan Hoàng Khải | Tạo sự kiện, tạo ca trực, chỉ định/duyệt CTV, thẩm định minh chứng Drive & tạo HĐ điện tử. |
| **3** | **Staff** | `HC0201` | `tuan.ld@fpt.edu.vn` | Lê Đình Tuấn (Hành chính) | Quản lý phòng ốc/thiết bị, ký số xác nhận chi trả thù lao (`Signed_Paid`), xuất CSV kế toán. |
| **4** | **Student** | `PI03067` | `ducmanh.pi03067@fpt.edu.vn` | Lê Đức Mạnh | Khám phá ca trực, nộp hồ sơ đăng ký, điểm danh QR, nộp minh chứng ảnh, theo dõi hợp đồng. |
| **5** | **Media** | `PI03084` | `phuonganh.pi03084@fpt.edu.vn` | Đinh Nguyễn Phương Anh | Đăng ký ca truyền thông (ống kính/flycam), bàn giao link Google Drive ảnh/recap chất lượng cao. |

*Tài khoản sinh viên khác có sẵn để thử nghiệm:*
- `PI03015` – `hoangminhluan@fpt.edu.vn` (Hoàng Minh Luận)
- `PI02895` – `ngochan.pi02895@fpt.edu.vn` (Dương Ngọc Hân)
- `GV0108` – `trang.htm@fpt.edu.vn` (Cô Hoàng Thị Mai Trang - Giảng viên)

---

## 5. THIẾT KẾ CƠ SỞ DỮ LIỆU (DATABASE SCHEMA 3NF)

Cơ sở dữ liệu gồm 9 bảng quan hệ chặt chẽ tuân thủ chuẩn hóa 3NF:
1. `roles`: Danh mục 5 vai trò hệ thống (Admin, Organizer, Staff, Student, Media).
2. `users`: Thông tin định danh người dùng, CCCD, link ảnh VNeID Mức 2, thông tin tài khoản ngân hàng (STK, Tên ngân hàng, Chủ thẻ), phòng ban/bộ môn.
3. `locations`: Danh mục địa điểm tổ chức (Hội trường Trịnh Văn Bô, Sân bóng, Phòng Lab AI, Hội trường Tòa F...).
4. `events`: Thông tin sự kiện (Tiêu đề, mô tả, banner, thời gian bắt đầu/kết thúc, người tạo, bộ môn).
5. `shifts`: Phân rã ca trực thuộc sự kiện (Tên ca, loại ca `FACILITY`/`RECEPTION`/`MEDIA`/`LOGISTICS`, target_qty, approved_qty, điểm rèn luyện, thù lao VNĐ, kỹ năng yêu cầu).
6. `shift_assignments`: Bảng kết nối CTV với ca trực, trạng thái duyệt (`Pending`, `Approved`, `Rejected`), trạng thái nghiệm thu (`Submitted`, `Accepted`), mã hợp đồng điện tử (`contract_code`), ảnh minh chứng hiện trường.
7. `check_ins`: Lưu vết điểm danh quét QR code (vị trí GPS, thời điểm check-in/out).
8. `drive_submissions`: Lưu vết nghiệm thu link Google Drive (link folder, số lượng file bàn giao, trạng thái kiểm duyệt).
9. `activity_logs`: Nhật ký kiểm toán hệ thống không thể chỉnh sửa (**Audit Trail**) ghi nhận `USER_ID`, `ACTION`, `DESCRIPTION`, `IP_ADDRESS`, `CREATED_AT`.

---

## 6. QUY CHUẨN THIẾT KẾ UI/UX & HEADER CHUẨN HÓA TOÀN BỘ WEBSITE

Sau đợt Global UI/UX Audit & Standardization, toàn bộ giao diện đã đạt tiêu chuẩn:

### 6.1. Quy chuẩn Header duy nhất (Đồng nhất 100% các trang)
Cấu trúc Header bắt buộc trên mọi trang và mọi role:
$$\mathbf{[Logo\ FPT\ Polytechnic]\ |\ [T\hat{e}n\ trang]}$$
- **Chiều cao Header:** Cố định **72px** (chuẩn dải 68–76px) trên Desktop/Tablet, co giãn 64px trên Mobile.
- **Bên trái:** Logo FPT Polytechnic (`h-8`, 32px) + Vạch đứng phân cách (`.header-divider`, 1px × 28px, màu `rgba(0,0,0,0.15)`) + Tên trang duy nhất (`.header-screen-title`, 22px, font-weight 700, màu `#0F172A` trên nền sáng / `#FFFFFF` trên nền tối).
- **Tuyệt đối không có:**
  - Không có Breadcrumb dạng `PolyMee / ...` hay `Không gian làm việc / ...`.
  - Không có dòng mô tả phụ / subtitle chiếm diện tích bên dưới tiêu đề.
  - Không lặp lại tiêu đề 2 lần (tiêu đề đã xuất hiện ở Header thì bên dưới nội dung panel không lặp lại `<h1>` trùng tên).
  - Không dùng thanh Top Announcement Bar gây tăng độ dày header.
- **Bên phải:** Giữ các nút chức năng đúng quyền:
  - Nút **Tạo lịch** (`#btnCreateCalendarSchedule`, nền xanh dương `#2563EB`, cao 38px).
  - Nút **Tài khoản / Avatar** (hình đại diện cá nhân, nhấp chuyển đến Hồ sơ cá nhân).
  - Nút **Thông báo** (Bell icon kèm số đếm thông báo thực tế và dropdown nhật ký).
  - Nút **Trợ lý AI** (`.btn-topbar-ai`, cao 38px, mở modal AI tự động hóa).
  - Nút hành động theo role: **Đặt lịch ca** (nếu có quyền `canCreateShift`), **Ghi chú** (nếu có quyền `canCreateNote`).

### 6.2. Danh sách tên trang chuẩn hóa trong SPA Dashboard (`pageMap`)
Mỗi module hiển thị duy nhất một tên trang cô đọng, thanh lịch:
- `calendar` $\rightarrow$ **"Lịch hoạt động"**
- `my-shifts` $\rightarrow$ **"Công việc của tôi"**
- `my-proof-submission` / `my-verification-status` / `proof-detail` $\rightarrow$ **"Nghiệm thu"**
- `my-contracts` / `contract-dossier` $\rightarrow$ **"Hợp đồng & Thù lao"**
- `events` $\rightarrow$ **"Quản lý sự kiện"**
- `profile-settings` $\rightarrow$ **"Hồ sơ cá nhân"**
- `shifts-sessions` $\rightarrow$ **"Buổi hoạt động"**
- `ctv-assignments` $\rightarrow$ **"Phân công CTV"**
- `rooms-booking` / `room-calendar` $\rightarrow$ **"Lịch đặt phòng"**
- `submissions` $\rightarrow$ **"Duyệt minh chứng"**
- `accounting` $\rightarrow$ **"Nghiệm thu & Quyết toán"**
- `event-reports` $\rightarrow$ **"Báo cáo sự kiện"**
- `staff-reports` $\rightarrow$ **"Báo cáo vận hành"**
- `explore-jobs` $\rightarrow$ **"Khám phá công việc"**
- `user-roles` $\rightarrow$ **"Tài khoản & Phân quyền"**
- `audit-trail` $\rightarrow$ **"Nhật ký kiểm toán"**
- `student-payroll-profile` $\rightarrow$ **"Hồ sơ CTV"**
- `overview-report` $\rightarrow$ **"Dashboard của tôi"**

### 6.3. Nguyên tắc Fit-to-Viewport & Responsive
- Không sử dụng CSS `zoom` hoặc `transform: scale()` để ép nhỏ màn hình.
- Dùng cấu trúc Flexbox/Grid hiện đại, `min-width: 0`, `min-height: 0` để chống tràn ngang.
- Bảng nhiều dữ liệu tự cuộn nội bộ trong container bảng (`overflow-y: auto`, `table-responsive`).
- Tất cả các nút bấm (`btn`) đều có chiều cao $\ge$ 36px (mặc định 38px) trên desktop để thao tác dễ dàng.

### 6.4. Chuẩn Hóa Unslopping (Loại bỏ AI-Slop & Crafting Pass)
- **Surfaces & Color:** Loại bỏ hoàn toàn hiệu ứng mờ nhòe màu (blur blobs), gradient text trên tiêu đề, viền phát sáng và icon cầu vồng (rainbow stat boxes). Sử dụng bề mặt trung tính điềm đạm (`#FAFAFC` / `#FFFFFF` / `#1C1C1E`) với 1 sắc cam FPT signature (`#EA580C`) làm điểm nhấn có chủ đích.
- **Type & Copy:** Không dùng ALL CAPS với tracking rộng trên sidebar labels (chuyển sang sentence case `font-weight: 600`, ví dụ: `Tổng quan`, `Vận hành`, `Tài chính`). Loại bỏ từ ngữ phóng đại buzzwords (`4.0`, `thông minh`, `sparkles ✨`).
- **Icons & Motion:** Loại bỏ icon lấp lánh (sparkles) trang trí vô nghĩa; loại bỏ `hover:scale` phóng to co giật và hiệu ứng xoay giật trên thẻ; sử dụng `transition-colors duration-150` mượt mà và số liệu `tabular-nums` chống rung lắc.

---

## 7. CÁC LUỒNG NGHIỆP VỤ ĐẶC TẢ CHI TIẾT (WORKFLOWS)

```mermaid
sequenceDiagram
    autonumber
    actor SV as Sinh Viên CTV
    actor GV as Giảng Viên / BTC
    actor HC as Cán Bộ Hành Chính
    participant SYS as Hệ Thống PolyMee
    participant AI as Trợ Lý AI

    GV->>SYS: Tạo sự kiện & Phân rã ca trực (Địa điểm, giờ, số lượng, thù lao)
    SV->>SYS: Khám phá ca trực & Nhấp Đăng ký ca
    SYS->>SYS: Kiểm tra Interval Collision (Thuật toán chống trùng giờ)
    SYS-->>SV: Thông báo đăng ký thành công (Trạng thái Pending/Approved)
    
    Note over SV,GV: Diễn ra sự kiện thực tế tại FPT Polytechnic
    SV->>SYS: Quét QR điểm danh tại hiện trường
    SV->>SYS: Nộp ảnh hiện trường & Dán link Google Drive sản phẩm
    
    GV->>SYS: Thẩm định minh chứng (Ảnh + Check link Drive)
    GV->>SYS: Nhấp "Chấp nhận nghiệm thu & Lập Hợp đồng điện tử"
    SYS->>SYS: Tự động tổng hợp CCCD, VNeID, STK sinh mã HDNT-2026-FPLY-xxx
    
    HC->>SYS: Đối soát danh sách quyết toán thù lao
    HC->>SYS: Ký số duyệt thanh toán (Chuyển trạng thái Signed_Paid)
    SYS-->>SV: Cập nhật thù lao đã chi trả vào tài khoản ngân hàng
    SYS->>SYS: Ghi nhận vết kiểm toán vào Audit Trail
```

---

## 8. HƯỚNG DẪN CHẠY DỰ ÁN & BỘ LỆNH KIỂM THỬ (TESTING COMMANDS)

### 8.1. Khởi chạy Web Server cục bộ
PolyMee chạy độc lập hoàn toàn bằng PHP built-in server với cơ sở dữ liệu SQLite:
```bash
# Di chuyển vào thư mục gốc của dự án
cd polymee

# Khởi chạy server PHP trỏ vào thư mục public
php -S localhost:8000 -t public
```
Truy cập trình duyệt:
- **Trang chủ:** `http://localhost:8000/`
- **Dashboard Trung tâm (SPA):** `http://localhost:8000/dashboard`
- **Đăng nhập:** `http://localhost:8000/auth/login`

### 8.2. Chạy toàn bộ Test Suites tự động
Dự án có 4 bộ test tự động xác nhận 100% tính toàn vẹn của hệ thống:

```bash
# 1. Kiểm thử 37 tiêu chí Header, Breadcrumb & Spacing trên toàn bộ 5 Role
php tests/test_header_audit.php

# 2. Kiểm thử 29 luồng nghiệp vụ CSDL, Collision, Hợp đồng, AI & Audit Trail
php tests/test_flow.php

# 3. Kiểm thử 8 panels giao diện SPA
php tests/test_mockup_panels.php

# 4. Kiểm thử CSS không dùng zoom/scale và chuẩn Fit-to-Viewport
php tests/test_viewport_compact.php
```

*Lệnh chạy gộp toàn bộ kiểm thử:*
```bash
php tests/test_header_audit.php && php tests/test_flow.php && php tests/test_mockup_panels.php && php tests/test_viewport_compact.php
```

---

## 9. LƯU Ý QUAN TRỌNG KHI TIẾP QUẢN CODE (AI HANDOVER CHEAT SHEET)

1. **Khi chỉnh sửa Header:** Luôn giữ cấu trúc `[Logo FPT Polytechnic] | [Tên trang]`, chiều cao 72px, tuyệt đối không chèn lại Breadcrumb hay Subtitle.
2. **Khi thêm Tab mới trong SPA:** Cần khai báo trong `panelIds` và `pageMap` trong file `app/views/dashboard/index.php`.
3. **Khi thêm/sửa Route:** File tiếp nhận Request là `public/index.php`, cấu hình controller gọi qua `core/App.php`.
4. **Khi thao tác Cơ sở dữ liệu:** Luôn sử dụng PDO Prepared Statements thông qua `Database::getInstance()->getConnection()` để đảm bảo an toàn tuyệt đối.
5. **Cơ sở dữ liệu mặc định:** `database/polymee.sqlite` đã chứa đầy đủ dữ liệu thực tế mẫu chuẩn FPT Polytechnic Đồng Nai. Không xóa file này nếu không thực sự cần re-seed.

---
*Tài liệu được sinh tự động và chuẩn hóa bởi Senior Frontend & System Architect – PolyMee Team (2026).*
