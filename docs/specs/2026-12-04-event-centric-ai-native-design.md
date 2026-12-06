# POLYMEE — ANIMATED NATURE PROFILE CARD
## Pixel-Accurate Reference Implementation · Apple Style · Premium Motion Design

### 1. VAI TRÒ VÀ MỤC TIÊU

Bạn là Senior Creative Frontend Engineer, UI/UX Designer, Motion Designer và Visual Interaction Engineer.

Nhiệm vụ: Thiết kế và triển khai lại **toàn bộ khối hồ sơ người dùng nằm dưới cùng Sidebar PolyMee**, dựa sát vào ảnh tham chiếu tôi cung cấp.

Đây không phải yêu cầu thiết kế tự do.

Hãy coi ảnh tham chiếu là **Visual Source of Truth** về:
- Hình dáng tổng thể.
- Bố cục.
- Màu sắc.
- Tỷ lệ.
- Chi tiết đồ họa.
- Phong cách minh họa.
- Vị trí từng thành phần.

Mục tiêu là tái hiện mẫu với độ tương đồng cao nhất có thể, nhưng bổ sung motion thực tế, tinh tế và mượt mà.

**Không tự ý thay đổi phong cách sang một concept khác.**

---

# 2. PHÂN TÍCH ẢNH THAM CHIẾU

Trước khi code:

1. Mở và phân tích kỹ ảnh mẫu.
2. Xác định kích thước, tỷ lệ và hình học của khối.
3. Phân tích hệ màu, ánh sáng, bóng đổ và độ bo góc.
4. Xác định các lớp đồ họa và thứ tự chồng lớp.
5. Kiểm tra kích thước thực tế của sidebar hiện tại.
6. Xác định cách chuyển thiết kế từ ảnh mẫu sang kích thước sidebar mà không làm mất chi tiết quan trọng.

Ảnh mẫu gồm một khối hồ sơ lấy cảm hứng từ thiên nhiên:

- Phần nền là một khối organic, bo cong mềm như một mảnh đất hoặc khu vườn nhỏ.
- Màu nền trắng kem, pha cam đào rất nhẹ.
- Một nhánh hoa mọc từ cạnh trái, vươn ngang phía trên.
- Hoa trắng pha đào với nhụy vàng.
- Lá xanh non, nhiều sắc độ tự nhiên.
- Một con ong 3D dễ thương bay bên trên cành hoa.
- Đường bay nét đứt màu vàng cam.
- Phía dưới là thảm cỏ xanh uốn lượn.
- Có hoa nhỏ, cây non và một số viên đá trang trí.
- Ở giữa là avatar, tên tài khoản, vai trò, mã định danh và biểu tượng mở hồ sơ.

Giữ vẻ đẹp:
- Premium 3D clay illustration.
- Soft natural lighting.
- Apple-inspired minimalism.
- Organic shapes.
- Subtle depth.
- Cute but professional.

Tránh thiết kế hoạt hình quá trẻ con hoặc màu neon rực rỡ.

---

# 3. CẤU TRÚC COMPONENT

Tạo component độc lập, ví dụ:

`SidebarNatureProfileCard`

Component gồm 3 lớp:

### Layer A — Nature Background

Đây là khối nền chính, thay thế hoàn toàn hình chữ nhật xám của profile card cũ.

Thiết kế:
- Khối hình organic mềm mại.
- Nền trắng kem.
- Cam đào rất nhẹ ở phần viền.
- Bóng đổ khuếch tán.
- Viền tinh tế.
- Mép dưới tạo cảm giác một gò đất uốn cong.
- Thảm cỏ xanh nhỏ chạy dọc phần chân khối.

Không tạo một card chữ nhật rồi chỉ dán ảnh thiên nhiên lên trên.

Khối nền và thiên nhiên phải hòa hợp thành một tổng thể.

### Layer B — Nature Illustration

Bao gồm:

**Cành hoa**
- Mọc từ cạnh trái của card.
- Uốn cong tự nhiên.
- Có 1–2 bông hoa lớn và một số nụ nhỏ.
- Lá xanh mọc dọc cành.
- Không che nội dung tên tài khoản.

**Mặt đất**
- Đất có sắc nâu ấm và độ sâu nhẹ.
- Cỏ xanh chạy theo đường cong ở chân card.
- Một vài cụm cây nhỏ và hoa trắng, vàng, cam.
- Đá tròn nhỏ, không quá nhiều chi tiết.

**Con ong**
- Ong lớn hơn bản sidebar cũ.
- Thân vàng cam, sọc đen.
- Đầu tròn.
- Hai râu nhỏ.
- Cánh bán trong suốt.
- Ánh sáng mềm.
- Tạo hình 3D clay.
- Biểu cảm thân thiện.

Con ong là điểm nhấn chuyển động chính của component.

### Layer C — Profile Information

Giữ toàn bộ thông tin động từ hệ thống:

- Avatar hoặc chữ cái đại diện.
- Họ tên người dùng.
- Role hiện tại.
- Mã tài khoản.
- Chevron mở trang hồ sơ hoặc menu tài khoản.

Không hard-code tên, mã tài khoản hoặc role.

Không thay đổi dữ liệu và cơ chế xác thực hiện tại.

---

# 4. THIẾT KẾ MOTION CON ONG

Đây là yêu cầu trọng tâm.

Không dùng chuyển động lên xuống đơn giản.

Hãy tạo motion giống một con ong thật đang bay quanh cành hoa.

### Flight Path

Con ong bay theo đường cong organic:

- Di chuyển nhẹ từ trái sang phải.
- Lượn theo quỹ đạo cong.
- Giảm tốc khi đến gần hoa.
- Lơ lửng một chút bên trên cánh hoa.
- Đổi hướng rồi bay ngược lại.
- Tạo một vòng lượn nhỏ.
- Lặp lại tự nhiên.

Chuyển động phải:
- Mượt.
- Liên tục.
- Không giật.
- Không dịch chuyển đột ngột khi lặp.
- Không bay ra ngoài vùng sidebar.
- Không che thông tin người dùng.
- Không chặn thao tác chuột.

### Animation Parameters

Gợi ý ban đầu:

- Flight loop: 6–9 giây.
- Hover near flower: 0.8–1.5 giây.
- Vertical floating: 4–8px.
- Body rotation: khoảng ±8 độ.
- Wing flutter: 12–18Hz nếu hiệu năng cho phép.
- Natural easing: cubic-bezier hoặc animation path easing phù hợp.

Không cần tuân thủ máy móc các giá trị trên; ưu tiên kết quả thị giác tự nhiên.

### Wing Animation

Hai cánh phải có animation riêng:

- Cánh dao động nhanh.
- Có motion blur rất nhẹ.
- Mờ trong suốt.
- Không biến dạng thân ong.
- Không xuất hiện hiệu ứng nhấp nháy khó chịu.

### Flight Trail

Đường bay nét đứt màu cam vàng.

Có thể:
- Sử dụng SVG path.
- Tạo stroke-dasharray.
- Animate opacity nhẹ.
- Đặt đường bay phía sau ong.

Không để đường bay rối mắt hoặc quá đậm.

---

# 5. MICRO-ANIMATION CHO THIÊN NHIÊN

Thiết lập chuyển động thứ cấp:

### Hoa
- Đung đưa chậm khoảng ±2–3 độ.
- Tâm xoay tại gốc cành.
- Không chuyển động toàn bộ cụm hoa cùng một nhịp.

### Lá
- Dao động nhẹ với độ trễ khác nhau.
- Tránh chuyển động đồng bộ gây cảm giác giả.

### Cỏ
- Sway rất nhẹ.
- Không cần mọi ngọn cỏ đều animate.

### Ong tương tác với hoa
- Khi ong đến gần, có thể làm bông hoa rung nhẹ.
- Chuyển động đồng bộ theo thời điểm ong tiếp cận.

Không thêm quá nhiều particle, sparkle hoặc hiệu ứng phát sáng không cần thiết.

---

# 6. HOVER & INTERACTION

Component vẫn là một phần của Sidebar.

### Default
- Ong bay chậm.
- Hoa đung đưa nhẹ.
- Card có shadow tinh tế.

### Hover
- Card nâng nhẹ 1–2px.
- Shadow đậm hơn một chút.
- Có thể khiến ong nghiêng đầu hoặc lượn nhẹ quanh hoa.
- Chevron phản hồi rõ ràng.

### Click
- Mở menu tài khoản hoặc trang hồ sơ theo logic hiện tại.

Không biến cả card thành một animation không thể click.

### Accessibility
- Có keyboard focus.
- Có accessible name.
- Tương phản chữ đủ rõ.
- Decorative graphics dùng aria-hidden.
- Hỗ trợ prefers-reduced-motion.
- Khi reduced motion bật, hiển thị scene tĩnh đẹp và giữ mọi thao tác hoạt động bình thường.

---

# 7. TÍCH HỢP VÀO SIDEBAR POLYMEE

Đây là yêu cầu bắt buộc.

Component phải được tích hợp trực tiếp vào Sidebar hiện tại.

Không được:
- Làm sidebar rộng hơn chỉ để chứa hình.
- Khiến sidebar xuất hiện thanh cuộn ngang.
- Đè lên menu điều hướng.
- Che nút thu gọn sidebar.
- Phá responsive.
- Che thông tin profile.
- Làm tăng chiều cao sidebar bất hợp lý.

Hãy đo kích thước sidebar và thiết kế phù hợp.

Vì ảnh tham chiếu là hình ngang lớn còn sidebar khá hẹp, hãy sử dụng **responsive art direction**:

### Expanded Sidebar

- Cành hoa ở phía trên.
- Con ong bay ở vùng trang trí.
- Profile ở vùng dưới.
- Thảm cỏ và mặt đất ôm phần chân card.
- Nếu thiếu không gian, đơn giản hóa hoa lá nhưng giữ concept.

### Collapsed Sidebar

- Thu gọn illustration.
- Chỉ giữ avatar và điểm nhấn thiên nhiên nhỏ.
- Không để animation tràn sang vùng nội dung chính.
- Có tooltip chứa tên và thông tin vai trò nếu phù hợp.

### Small Viewport

- Cho phép scene thấp hơn hoặc tắt bớt decoration.
- Giữ profile luôn nhìn thấy.
- Không gây overflow.

Ưu tiên nội dung và khả năng sử dụng trước các chi tiết trang trí.

---

# 8. CÔNG NGHỆ TRIỂN KHAI

Kiểm tra stack dự án hiện tại trước khi quyết định công nghệ.

Ưu tiên:
- HTML/CSS.
- SVG.
- CSS keyframes.
- Web Animations API nếu phù hợp.

Có thể dùng GSAP hoặc Motion Path nếu đã có trong dự án hoặc thật sự cần thiết và được phép bổ sung dependency.

Không thêm thư viện animation nặng chỉ để làm một con ong bay.

Tách riêng các lớp illustration:

- Nature background.
- Flower branch.
- Bee body.
- Bee wings.
- Grass and flowers.
- Profile overlay.

Có thể sử dụng SVG/PNG/WebP assets tối ưu dung lượng.

Nếu cần tạo hình minh họa, hãy tạo hoặc sử dụng assets được cấp phép phù hợp. Không lấy ảnh mẫu rồi kéo giãn và giả vờ đã tái dựng UI.

---

# 9. VISUAL QUALITY REQUIREMENTS

Thiết kế phải đạt:

- Apple-inspired visual polish.
- Premium clay 3D feel.
- Màu sắc hài hòa với PolyMee.
- Con ong dễ nhận diện.
- Hoa lá tự nhiên.
- Thảm cỏ mềm.
- Shadow mịn.
- Chữ sắc nét.
- Khoảng cách hợp lý.
- Không có chi tiết thừa.
- Không bị AI-slop.

Không tạo:
- Khối màu cam quá lớn.
- Border dày.
- Gradients chói.
- Nhiều icon không liên quan.
- Background quá nhiều chi tiết.
- Motion mạnh gây mất tập trung.

Thiết kế phải đáng yêu nhưng vẫn phù hợp một hệ thống quản lý sự kiện dành cho nhà trường.

---

# 10. QUY TRÌNH KIỂM THỬ

Sau khi triển khai:

1. Chạy website.
2. Kiểm tra expanded sidebar.
3. Kiểm tra collapsed sidebar.
4. Kiểm tra hover và click.
5. Kiểm tra animation loop.
6. Kiểm tra reduced motion.
7. Kiểm tra responsiveness.
8. Kiểm tra overflow.
9. Kiểm tra hiệu năng.
10. Chụp screenshot và đối chiếu với ảnh mẫu.

Kiểm thử tại:
- 1920×1080.
- 1440×900.
- 1366×768.
- 1024×768.
- 390×844.

Nếu có Playwright hoặc browser testing tools, hãy dùng để kiểm tra trực quan.

Lặp lại chỉnh sửa cho đến khi hình thức bám sát ảnh tham chiếu, trong giới hạn kích thước sidebar thực tế.

---

# 11. TIÊU CHÍ HOÀN THÀNH

Chỉ coi là hoàn thành khi:

- Toàn bộ khối hồ sơ được custom thành concept thiên nhiên như ảnh.
- Có cành hoa, lá, mặt đất và thảm cỏ.
- Con ong lớn, có chiều sâu và bay theo quỹ đạo cong.
- Hoa lá có motion nhẹ.
- Thông tin người dùng hiển thị chính xác.
- Click profile hoạt động bình thường.
- Sidebar không bị tràn hoặc vỡ layout.
- Animation mượt và không gây khó chịu.
- Hỗ trợ reduced motion.
- Giao diện giữ đúng phong cách PolyMee.

**Quan trọng nhất: Đây là yêu cầu tái tạo một component tương tác theo ảnh tham chiếu, không phải yêu cầu tạo một hình ảnh tĩnh.**

Hãy chỉnh sửa trực tiếp source code hiện có, kiểm tra kết quả bằng browser và báo cáo rõ những file đã thay đổi.# PolyMee — Đặc tả Thiết kế Kiến trúc Event-Centric & AI-Native (GĐ3+)

**Ngày lập:** 2026-12-04  
**Phạm vi:** Tái cấu trúc giao diện & luồng thao tác người dùng xoay quanh **Sự kiện (Event Workspace)**, áp dụng ràng buộc hồ sơ theo vai trò và đặt nền tảng **AI-Native** cho giai đoạn tiếp theo, **giữ nguyên toàn bộ lõi nghiệp vụ & CSDL 3NF hiện có**.

---

## 1. Bối cảnh & Vấn đề cần giải quyết
Từ góp ý thực tế của Giảng viên và quá trình kiểm thử sản phẩm:
- **Phân mảnh màn hình & popup chồng chéo:** Hệ thống hiện tại có 18 panel trong `app/views/dashboard/panels/` và 16 popup modal trong `app/views/dashboard/partials/modals.php`. Mỗi role phải điều hướng qua 7–9 mục menu rời rạc cho một vòng đời sự kiện liên tục.
- **Thiếu điểm tụ thao tác:** Người dùng bấm vào sự kiện hoặc cảnh báo thường chỉ thấy thông báo chung hoặc popup lồng popup, không dẫn thẳng đến màn hình và tab xử lý việc cần làm.
- **Thiếu cổng kiểm soát hồ sơ theo vai trò:** CTV cần bị chặn đăng ký ca / xuất hợp đồng nếu chưa điền đủ định danh CCCD & tài khoản ngân hàng, trong khi Giảng viên và Cán bộ Hành chính không bị yêu cầu các trường cá nhân không liên quan.
- **AI còn tách rời khỏi dòng công việc:** `AiService` (Gemini Function Calling + Local Engine) mới nằm trong chatbox `#aiModal`, chưa gắn ngữ cảnh sự kiện đang mở.

---

## 2. Nguyên tắc Thiết kế Bắt buộc (`Operate Mode` & `App Screens`)
1. **Modal là lựa chọn cuối cùng:** Loại bỏ popup cho các tác vụ tạo/sửa/xem chi tiết/duyệt thông thường; chuyển sang thao tác **inline ngay trong Event Workspace** hoặc **mở rộng ngay trên dòng**.
2. **Dẫn đúng đích (Zero Dead-End Navigation):** Mọi thông báo, KPI cần xử lý, nút nhắc hồ sơ hoặc dòng sự kiện phải deep-link thẳng đến đúng panel + đúng tab + đúng bản ghi đích.
3. **Màu chỉ dùng cho dữ liệu & quyết định:** Nền bề mặt phẳng (`#F3F2EE` / `#FFFFFF`, viền mảnh `1px solid #E5E7EB`); màu nhấn `#EA580C` chỉ xuất hiện ở hành động chính và trạng thái cần quyết định (*Thiếu CTV*, *Chờ duyệt*, *Thiếu hồ sơ*).
4. **Fit-to-Viewport & Progressive Disclosure:** Thông tin chính hiển thị gọn trong 1 màn hình desktop (`1366×768`, `1440×900`, `1920×1080`), chi tiết phụ mở theo nhu cầu.

---

## 3. Cổng kiểm soát Hồ sơ theo Vai trò (Role-Based Profile Gate)

| Vai trò | Trường bắt buộc cập nhật trong Tài khoản | Hành vi hệ thống khi thiếu dữ liệu |
|---|---|---|
| **CTV (`Student` / `Media`)** | Họ tên, SĐT, Kỹ năng (Media/Hậu cần), Số CCCD (12 số), Link VNeID, Ngân hàng, Số tài khoản, Tên chủ tài khoản. | Hiển thị banner nhắc ở đầu workspace + nút **"Hoàn thiện hồ sơ ngay →"** dẫn thẳng Tab `Định danh & Thanh toán`. **Chặn đăng ký ca mới** và **chặn xuất hợp đồng thanh toán** cho tới khi đủ 100%. (CCCD/STK luôn che mặc định bằng ký tự `•`, chỉ hiện khi bấm toggle và có ghi nhận kiểm soát). |
| **Giảng viên (`Organizer`)** | Họ tên, Bộ môn công tác (`department`), SĐT, Thông tin giới thiệu/Chức danh giảng viên. *(Miễn CCCD & Ngân hàng).* | Nhắc nhẹ 1 dòng dẫn tới Tab `Thông tin giảng viên` nếu thiếu Bộ môn/SĐT; không ảnh hưởng quyền tổ chức sự kiện. |
| **Hành chính (`Staff`)** | Chỉ giữ thông tin tài khoản đăng nhập & đổi mật khẩu/bảo mật. *(Không yêu cầu khai báo hồ sơ cá nhân hay bộ môn).* | Bỏ qua cổng kiểm tra hồ sơ. |
| **Admin (`Admin`)** | Tài khoản đăng nhập, Bảo mật & Ma trận phân quyền hệ thống. | Bỏ qua cổng kiểm tra hồ sơ. |

---

## 4. Bản đồ Điều hướng & Menu Sidebar tinh gọn theo Role

Giữ cơ chế tương thích ngược (route/tab alias trong `dashboard.js`) để mọi liên kết cũ và kiểm thử tự động tiếp tục hoạt động.

### 4.1. CTV (`Student` / `Media`) — 4 mục
1. **`Lịch hoạt động`**: Xem lịch sự kiện & ca trực; click sự kiện mở thẳng `Event Workspace`.
2. **`Sự kiện & Việc mới`**: Tìm sự kiện đang mở tuyển, xem trạng thái `Khớp kỹ năng` / `⚠ Trùng giờ` / `Cần đủ hồ sơ` ngay trên từng ca.
3. **`Việc của tôi`**: Quản lý ca đã nhận theo tiến trình (`Sắp tới` → `Cần nộp minh chứng` → `Đã nghiệm thu & Thù lao`), nộp ảnh/link Google Drive **trực tiếp trên thẻ ca**, xem tiến độ ký chi & in A4.
4. **`Hồ sơ & Thanh toán`**: Quản lý thông tin cá nhân, kỹ năng Media/Hậu cần, CCCD & Ngân hàng (bắt buộc đầy đủ), Bảo mật.

### 4.2. Giảng viên (`Organizer`) — 6 mục
1. **`Tổng quan`**: Việc cần xử lý hôm nay (*Ca thiếu CTV*, *Minh chứng chờ duyệt*) — bấm từng mục nhảy thẳng tới đúng Event Workspace & Tab tương ứng.
2. **`Lịch hoạt động`**: Xem lịch bộ môn/toàn trường và tạo nhanh sự kiện.
3. **`Sự kiện`**: Danh sách sự kiện + CRUD đầy đủ trực tiếp (*Tạo sự kiện mới*, *Sửa thông tin/phòng/trạng thái*, *Xóa sự kiện do mình tạo*, *Thêm/Sửa/Xóa ca trực* & điều phối CTV) bên trong **Event Workspace 4 Tab**.
4. **`Chờ tôi duyệt`**: Inbox gom toàn bộ minh chứng chưa nghiệm thu của các sự kiện do giảng viên phụ trách; đối soát 2 cột & duyệt thành hợp đồng nghiệm thu ngay tại chỗ (hoặc nhảy thẳng tới Tab 3 của sự kiện).
5. **`Danh sách CTV`**: Xem năng lực, kỹ năng, trạng thái hồ sơ đã đạt chuẩn nhận hợp đồng hay chưa, lịch sử tham gia ca và mời/gán nhanh vào sự kiện.
6. **`Báo cáo Sự kiện`**: Giữ nguyên `panel_reports.php` với bộ lọc Tháng & Học kỳ (`Spring` / `Summer` / `Fall`), KPI và bảng sticky theo dõi hiệu quả từng sự kiện.

### 4.3. Cán bộ Hành chính (`Staff`) — 5 mục
1. **`Tổng quan & Báo cáo`**: KPI vận hành, hợp đồng chờ ký duyệt chi, báo cáo theo tháng/học kỳ.
2. **`Lịch & Đặt phòng`**: Quản lý 5 hội trường/phòng lab & rà soát trùng lịch phòng.
3. **`Sự kiện`**: Kiểm soát toàn bộ hoạt động sự kiện toàn trường và thao tác **CRUD đầy đủ trực tiếp** trong `Event Workspace` (*Tạo/Sửa/Xóa sự kiện & ca trực*, gán/điều chỉnh CTV, khóa/mở tuyển, kiểm tra CSVC và tiến độ hợp đồng).
4. **`Nhân sự (CTV & Giảng viên)`**: 2 sub-tabs trong 1 màn hình:
   - *Tab 1 — Cộng tác viên:* Quản lý danh sách CTV hiện tại, kiểm tra trạng thái CCCD/VNeID/STK (ẩn mặc định) để đảm bảo đủ điều kiện chi trả.
   - *Tab 2 — Giảng viên theo Bộ môn:* Danh bạ giảng viên phân nhóm theo bộ môn công tác, phục vụ đối soát chủ trì sự kiện & phòng học (không chỉnh quyền hệ thống).
5. **`Hợp đồng & Quyết toán`** *(kèm sub-tab `Nhật ký kiểm toán`)*: Tiếp nhận hợp đồng nghiệm thu (`HD-...`) do Giảng viên gửi lên, kiểm tra cờ đủ CCCD/STK, phê duyệt thanh toán & in bản A4.

### 4.4. Quản trị viên (`Admin`) — 5 mục
1. **`Tổng quan & Báo cáo`**
2. **`Lịch hoạt động`**
3. **`Sự kiện`** (toàn quyền Event Workspace)
4. **`Nhân sự (CTV & Giảng viên)`** (quản lý hồ sơ CTV & Giảng viên theo bộ môn)
5. **`Phân quyền & Hệ thống`** (2 sub-tabs: *Quản lý tài khoản & cấp Role* • *Nhật ký Audit Trail*)

---

## 5. Kiến trúc Trung tâm `Event Workspace` (4 Tabs theo trình tự)

Khi click bất kỳ sự kiện nào, dashboard mở `#panelEventWorkspace` (`event_id` được đồng bộ vào state & URL hash) với thanh tiêu đề cố định (Tên sự kiện, ngày giờ, phòng, người phụ trách, thanh tiến độ 4 chặng, nút quay lại và nút hành động AI theo ngữ cảnh):

1. **Tab 1 — `Thông tin & Địa điểm` (CRUD Sự kiện inline):**
   - Tạo mới / Xem / Chỉnh sửa / Cập nhật trạng thái (`Published` / `Completed` / `Cancelled`) hoặc Xóa sự kiện (Giảng viên xóa sự kiện của mình; Hành chính & Admin kiểm soát và xóa bất kỳ sự kiện nào), chọn phòng từ `locations` kèm kiểm tra trùng phòng trực tiếp trên form.
2. **Tab 2 — `Ca trực & CTV` (CRUD Ca trực inline + Điều phối CTV):**
   - Nút `+ Thêm ca trực` mở form **inline** ngay đầu tab (không mở popup); mỗi thẻ ca hỗ trợ **Sửa / Xóa ca trực** tại chỗ cho Giảng viên, Hành chính và Admin.
   - Danh sách ca trực hiển thị dạng thẻ mở rộng (accordion): giờ trực, chỉ tiêu (`đã nhận / cần tuyển`), mức thù lao, điểm tích cực, danh sách CTV đã gắn.
   - Hành động ngay trên thẻ ca:
     - *CTV:* Bấm `Đăng ký ca` / `Hủy ca` (kiểm tra `CollisionService` + CTV Profile Gate).
     - *Giảng viên/Staff/Admin:* Gán CTV thủ công hoặc bấm **`✨ AI Gợi ý CTV rảnh`** để lọc đúng CTV hợp kỹ năng và không trùng lịch.
3. **Tab 3 — `Minh chứng & Nghiệm thu`**:
   - Hiển thị danh sách phân công theo ca của sự kiện:
     - *CTV:* Nộp ảnh hiện trường / link Google Drive ngay dưới ca của mình.
     - *Giảng viên:* Bố cục đối soát 2 cột trực quan (bên trái ảnh/Drive & mốc giờ nộp; bên phải nút **`Duyệt & Xuất hợp đồng nghiệm thu`** hoặc **`Từ chối`** kèm lý do), tự động tạo mã `HD-YYYYMMDD-XXX` và chuyển sang trạng thái chờ Hành chính ký chi.
4. **Tab 4 — `Hợp đồng & Thù lao`**:
   - Tổng hợp toàn bộ hợp đồng nghiệm thu của sự kiện, trạng thái (`Pending` / `Signed_Paid`), cờ đủ thông tin ngân hàng CTV, nút Hành chính duyệt chi và nút **Xem & In A4**.

---

## 6. Kế hoạch Thu hồi Popup Modal (16 → 3 Overlay)

| Nhóm modal cũ | Phương án xử lý mới |
|---|---|
| `#eventShiftsModal`, `#shiftModal`, `#createShiftModal` | Thay bằng `#panelEventWorkspace` (Tab 1 & Tab 2 inline form). |
| `#submitProofModal`, `#modalVerifyFacilityProof`, `#previewProofModal` | Thay bằng thao tác nộp & đối soát 2 cột inline trong Tab 3 và panel `Việc của tôi` / `Chờ tôi duyệt`. |
| `#accountingDetailModal`, `#ctvEyeDetailModal`, `#previewVneidModal` | Đưa vào panel `Nhân sự` / `Hợp đồng & Quyết toán` dạng detail pane hoặc dòng mở rộng + xem VNeID nội dòng có che bảo mật. |
| `#addNoteModal`, `#modalConfirmRoleChange`, `#modalConfirmToggleUser`, `#modalConfirmCancelAssignment` | Chuyển thành inline form / inline confirmation strip trên chính dòng thao tác. |
| **3 Overlay giữ lại có chủ đích** | 1) `#deleteAccountModal` (xác nhận thao tác xóa tài khoản không thể hoàn tác); 2) `#contractModal` (khung chuẩn in giấy A4 tách biệt khỏi UI web); 3) **AI Copilot Drawer** (nâng cấp từ `#aiModal`). |

---

## 7. Lộ trình Tích hợp AI-Native (2 Pha trên nền `AiService.php`)

### Pha 1 — Contextual AI (Triển khai cùng đợt tái cấu trúc Event Workspace)
- Mọi request tới `/aiAssistant/ask` nhận thêm `context: { event_id, active_panel }` để AI hiểu sự kiện đang mở.
- Bổ sung tool calls trong `AiService` / `AiAssistantController`:
  - **`suggestCtvForShift(shift_id)`**: Tìm CTV còn trống lịch qua `CollisionService`, khớp `skill_required`, ưu tiên CTV đã hoàn thiện đủ CCCD/STK.
  - **`summarizeEventProgress(event_id)`**: Tóm tắt ngắn số ca còn thiếu người, số minh chứng chờ duyệt, số hợp đồng chưa chi trả của sự kiện hiện tại.

### Pha 2 — AI-Native Chủ động (Giai đoạn tiếp theo)
- **Prompt-to-Event Draft (Human-in-the-loop):** Nhập câu mô tả tự nhiên tại trang Tạo sự kiện để Gemini/Engine sinh bản nháp có cấu trúc (`event`, `shifts[]`, `recommended_ctvs[]`, `location_check`) cho Giảng viên xem trước và bấm **Xác nhận lưu 1 lần** qua PDO transaction.
- **AI Pre-Audit Minh chứng:** Đối chiếu chéo thời gian nộp bài với khung giờ ca trực và kiểm tra cấu trúc link Drive trước khi Giảng viên bấm duyệt.

---

## 8. Kiểm thử & Đảm bảo Chất lượng
- Cập nhật `tests/test_flow.php` bổ sung test:
  1. **CTV Profile Gate:** CTV thiếu CCCD/STK bị từ chối đăng ký ca / xuất hợp đồng; CTV đủ thông tin được phép bình thường.
  2. **Giảng viên nghiệm thu → Hợp đồng:** Sinh mã `HD-...` hợp lệ và xuất hiện trong hàng chờ của Hành chính.
  3. **Hành chính xem Giảng viên theo Bộ môn & Quản lý CTV:** Truy vấn đúng dữ liệu và không vượt quyền đổi Role của Admin.
  4. **AI Context `event_id`:** Trả đúng danh sách CTV rảnh không trùng lịch cho ca của sự kiện đang mở.
- Toàn bộ 4 bộ test (`test_header_audit.php`, `test_flow.php`, `test_mockup_panels.php`, `test_viewport_compact.php`) phải đạt **100% PASS**.
