# HỆ THỐNG QUẢN LÝ BÁN VÉ SỰ KIỆN (EVENT TICKET MANAGEMENT SYSTEM)

> **Đồ án môn học**: Phần mềm Nguồn mở Nâng cao — Hệ thống Quản lý Bán vé Sự kiện trực tuyến  
> **Nhóm thực hiện**: **Nhóm 8 — Lớp 68PM2** (Hồ Đăng Quang - `0021568`, Tống Xuân Định - `0008268`, Nguyễn Hữu Quý - `0022968`)  
> **Framework**: Laravel 13 (PHP 8.3+)  
> **Frontend**: Laravel Blade + Bootstrap 5.3 CDN + Bootstrap Icons CDN. Không cần build giao diện.
> **Cơ sở dữ liệu**: **MySQL 8.0 Community Server / DBeaver** (Mặc định) — Hỗ trợ XAMPP / Laragon & SQLite dự phòng  
> **Tính năng chính** gồm giữ chỗ, thanh toán giả lập, xuất PDF, soát vé QR, duyệt địa điểm và xử lý hoàn tiền.

---

## MỤC LỤC
1. [Giới thiệu tổng quan](#1-giới-thiệu-tổng-quan)
2. [Yêu cầu hệ thống & PHP Extensions](#2-yêu-cầu-hệ-thống--php-extensions)
3. [Hướng dẫn cài đặt và khởi chạy (MySQL 8 Mặc định)](#3-hướng-dẫn-cài-đặt-và-khởi-chạy-mysql-8-mặc-định)
4. [Tùy chọn cơ sở dữ liệu (MySQL 8 / XAMPP / SQLite)](#4-tùy-chọn-cơ-sở-dữ-liệu-mysql-8--xampp--sqlite)
5. [Cấu hình Email thông báo & Mailpit](#5-cấu-hình-email-thông-báo--mailpit)
6. [Soát vé bằng camera hoặc mã vé](#6-soát-vé-bằng-camera-hoặc-mã-vé)
7. [Danh sách tài khoản dùng thử (Demo Accounts)](#7-danh-sách-tài-khoản-dùng-thử-demo-accounts)
8. [Cấu trúc thư mục dự án](#8-cấu-trúc-thư-mục-dự-án)
9. [Kiểm thử tự động](#9-kiểm-thử-tự-động)
10. [Tác vụ định kỳ (Background Command & Scheduler)](#10-tác-vụ-định-kỳ-background-command--scheduler)
11. [Hệ thống tài liệu dự án](#11-hệ-thống-tài-liệu-dự-án)

---

## 1. GIỚI THIỆU TỔNG QUAN

Hệ thống Quản lý Bán vé Sự kiện là ứng dụng web phục vụ 4 nhóm người dùng chính:
- **Khách vãng lai (Guest)**: Xem danh sách sự kiện đang mở bán, tìm kiếm theo từ khóa (`q`), lọc theo danh mục/thành phố/khoảng ngày, sắp xếp theo thời gian hoặc giá vé, xem chi tiết sự kiện kèm khu vực (`zone`) & quyền lợi (`description`), đăng ký/đăng nhập.
- **Khách hàng** chọn vé, giữ chỗ 15 phút, thanh toán giả lập, xem đơn và tải PDF. Đơn miễn phí được xác nhận ngay. Khách có thể hủy đơn đang chờ thanh toán.
- **Ban tổ chức** tạo sự kiện, tìm địa điểm theo tên, địa chỉ hoặc tỉnh thành, hoặc đề xuất địa điểm mới trong bản nháp. Ban tổ chức quản lý loại vé, gửi duyệt, theo dõi doanh thu và soát vé bằng camera hoặc mã nhập tay.
- **Quản trị viên** quản lý tài khoản, danh mục, địa điểm, sự kiện và đơn hàng. Khi duyệt sự kiện, Admin duyệt luôn địa điểm mới để đưa vào danh sách chung. Nếu từ chối, sự kiện trở về bản nháp để Ban tổ chức sửa.

### Điểm nổi bật kỹ thuật:
- **Giữ chỗ và tồn kho**. Khi đặt vé, `OrderService` khóa dòng loại vé bằng `lockForUpdate()` trong transaction rồi kiểm tra số lượng còn lại. Khi sửa loại vé, hệ thống kiểm tra lại số đã bán hoặc đang giữ và sức chứa địa điểm.
- **Soát vé**. Hệ thống kiểm tra mã xác thực HMAC-SHA256 của QR, quyền của Ban tổ chức và trạng thái vé trước khi ghi nhận check-in.
- **Xuất vé PDF động khổ A5**: Sinh trực tiếp trong bộ nhớ RAM qua `barryvdh/laravel-dompdf`, font tiếng Việt DejaVu Sans chuẩn Unicode, bảo vệ quyền tải qua `OrderPolicy`.
- **Hủy và hoàn tiền**. Hủy vé chưa dùng sẽ vô hiệu hóa QR và trả chỗ. Với vé có phí đủ điều kiện, hệ thống tạo yêu cầu chờ Admin xử lý. Khi hoàn đủ tiền cho phần vé trả phí, vé miễn phí còn hợp lệ trong cùng đơn vẫn tải được và có thể check-in.
- **Địa điểm**. Hệ thống kiểm tra trùng lịch, cảnh báo khi có địa điểm cùng địa chỉ và dùng khóa duy nhất `venues.approved_key` cho địa điểm đã duyệt.
- **Tự động hủy đơn quá hạn**: Lệnh `php artisan orders:expire-pending` (đã đăng ký chạy mỗi phút trong `routes/console.php`) kết hợp lazy-check khi xem hoặc thanh toán đơn hàng.
- **Tích hợp liên tục (CI)**: Tích hợp GitHub Actions chạy tự động trên container `mysql:8.0`, kiểm tra định dạng code với Laravel Pint và chạy bộ test PHPUnit.

---

## 2. YÊU CẦU HỆ THỐNG & PHP EXTENSIONS

- **PHP** từ 8.3 theo `composer.json`. Nhóm kiểm thử trên PHP 8.5. Chạy `composer check-platform-reqs` sau khi cài thư viện để kiểm tra môi trường.
- **PHP Extensions bắt buộc**:
  - `pdo_mysql` (Kết nối CSDL MySQL 8).
  - `gd` (**BẮT BUỘC**: Dùng để render ảnh QR Code `endroid/qr-code` và nhúng vào vé PDF `dompdf`).
  - `pdo_sqlite` để chạy PHPUnit theo cấu hình mặc định hoặc dùng SQLite cho ứng dụng.
  - `mbstring`, `openssl`, `fileinfo`, `zip`, `xml`, `ctype`, `tokenizer`.

> [!IMPORTANT]
> **Cách bật extension `gd` và `pdo_mysql` trong `php.ini`:**
> 1. Mở file `php.ini` (ví dụ: `C:\php\php.ini` hoặc trong thư mục cài PHP của XAMPP/Laragon).
> 2. Tìm các dòng sau và bỏ dấu chấm phẩy `;` ở đầu dòng:
>    ```ini
>    extension=gd
>    extension=pdo_mysql
>    extension=fileinfo
>    extension=mbstring
>    ```
> 3. Lưu file và khởi động lại terminal hoặc web server.

- **Composer**: Phiên bản `2.x`.
- **Node.js / npm**: Cần cho `composer run dev` để chạy song song website và Scheduler. Giao diện không cần build.
- **Hệ điều hành**: Windows 10/11, macOS hoặc Linux.

---

## 3. HƯỚNG DẪN CÀI ĐẶT VÀ KHỞI CHẠY (MYSQL 8 MẶC ĐỊNH)

### Cài đặt lần đầu trên Windows bằng PowerShell

```powershell
# 1. Mở PowerShell trong thư mục gốc chứa artisan và composer.json.


# 2. Cài đặt các gói phụ thuộc qua Composer
composer install

# 3. Tạo file cấu hình môi trường từ mẫu (.env.example đã cấu hình sẵn MySQL 8)
if (!(Test-Path .env)) { Copy-Item .env.example .env }

# 4. Chỉ tạo khóa khi APP_KEY còn trống. Giữ nguyên khóa nếu đang dùng dữ liệu cũ.
php artisan key:generate
php artisan storage:link

# 5. Tạo Database trên MySQL 8 (qua DBeaver, MySQL CLI hoặc phpMyAdmin):
# CREATE DATABASE event_ticket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
# Trong .env, đặt DB_DATABASE=event_ticket và điền DB_USERNAME, DB_PASSWORD của máy bạn.
# 6. Chạy Migration và nạp dữ liệu mẫu ban đầu (Seeders)
php artisan migrate --seed

# 7. Cài công cụ chạy song song một lần, sau đó khởi động website và Scheduler
npm.cmd install
composer run dev
```

Mở trình duyệt web và truy cập: **[http://localhost:8000](http://localhost:8000)**

**Cập nhật dự án đã cài**. Giữ nguyên `.env` và `APP_KEY`, chạy `composer install` rồi `php artisan migrate`. Lệnh `migrate:fresh` xóa toàn bộ bảng trên kết nối đang dùng. Chỉ dùng lệnh đó với cơ sở dữ liệu thử nghiệm có thể xóa.

---

## 4. TÙY CHỌN CƠ SỞ DỮ LIỆU (MYSQL 8 / XAMPP / SQLITE)

Dự án hỗ trợ linh hoạt 3 phương án cơ sở dữ liệu:

### Phương án A: MySQL 8 Community Server / DBeaver (Khuyên dùng)
File `.env` mặc định đã thiết lập:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=event_ticket
DB_USERNAME=root
DB_PASSWORD=
```
*(Nếu MySQL của bạn có mật khẩu root, hãy điền vào `DB_PASSWORD`)*.

### Phương án B: XAMPP / Laragon
1. Bật **MySQL** trên XAMPP Control Panel hoặc Laragon.
2. Mở phpMyAdmin hoặc DBeaver, tạo database `event_ticket` với collation `utf8mb4_unicode_ci`.
3. Giữ nguyên cấu hình MySQL trong `.env` và chạy `php artisan migrate --seed`.

### Phương án C: SQLite dự phòng (Chạy tức thì không cần cài DB server)
Khi chấm bài ở môi trường không có sẵn MySQL, bạn chỉ cần sửa 2 dòng trong `.env`:
```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```
Sau đó tạo file rỗng và migrate:
```powershell
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File -Path database/database.sqlite }
php artisan migrate --seed
```

---

## 5. CẤU HÌNH EMAIL THÔNG BÁO & MAILPIT

Sau khi xác nhận thanh toán, hệ thống gửi `OrderPaidMail` tới email nhận vé trên đơn. Đơn có tối đa 10 vé được đính kèm PDF. Với đơn trên 10 vé, khách tải PDF tại **Vé của tôi**. Nếu SMTP bị quá thời gian chờ, hãy kiểm tra trạng thái đơn và nhật ký trước khi đặt lại.

### Chế độ xem trực quan với Mailpit (Khuyên dùng khi demo / test):
1. Tải công cụ Mailpit gọn nhẹ (chỉ 1 file `.exe` không cần cài đặt): [Mailpit Releases trên GitHub](https://github.com/axllent/mailpit/releases).
2. Chạy `mailpit.exe` trong cửa sổ lệnh riêng (lắng nghe SMTP cổng `1025` và giao diện web cổng `8025`).
3. Cấu hình trong `.env`:
   ```env
   MAIL_MAILER=smtp
   MAIL_HOST=127.0.0.1
   MAIL_PORT=1025
   MAIL_FROM_ADDRESS="no-reply@eventticket.local"
   MAIL_FROM_NAME="${APP_NAME}"
   ```
4. Truy cập giao diện xem email tại: **[http://localhost:8025](http://localhost:8025)** để xem email gửi đến, click tải file PDF vé đính kèm trực tiếp.

### Chế độ mặc định an toàn khi demo Offline:
File `.env.example` dùng `MAIL_MAILER=log`. Thư được ghi vào nhật ký Laravel và không chuyển đến hộp thư thật. Khi chia sẻ minh chứng, hãy che địa chỉ cá nhân, mã QR và liên kết đặt lại mật khẩu.

---

## 6. SOÁT VÉ BẰNG CAMERA HOẶC MÃ VÉ

Ban tổ chức truy cập chức năng soát vé tại menu **Soát vé** (`/organizer/checkin`):
1. **Quét bằng Camera:**
   - Bấm nút **"Bật camera"** $\rightarrow$ Trình duyệt sẽ yêu cầu cấp quyền webcam.
   - Nhờ chạy qua tên miền cục bộ `http://localhost:8000`, trình duyệt mặc định coi đây là *Secure Context* và cho phép mở camera mà không cần HTTPS.
   - Khi đưa mã QR của vé trước camera, thư viện `html5-qrcode.min.js` (lưu tại `public/js/`) giải mã chuỗi JSON và tự động gửi kiểm tra.
2. **Nhập mã bằng tay dự phòng:**
   - Nếu máy tính không có webcam hoặc camera bị che, nhân viên soát vé nhập trực tiếp mã `TKT-XXXXXXXXXX` vào ô nhập liệu phía trên và nhấn **"Xác Nhận Check-in"**.
3. **Cơ chế xác thực đa lớp tại Backend (`TicketCheckinService`):**
   - (1) Giải mã dữ liệu đầu vào & xác thực chữ ký số nhúng `sig` HMAC-SHA256 (chuẩn QR v2).
   - (2) Kiểm tra mã vé tồn tại với khóa dòng `lockForUpdate()`.
   - (3) Đối chiếu chữ ký `qr_signature` phát hành trong CSDL.
   - (4) Kiểm tra đơn hàng đã hoàn tất thanh toán (`PAID`) và sự kiện hợp lệ.
   - (5) Kiểm tra quyền sở hữu sự kiện của Ban tổ chức và khớp cổng sự kiện đang chọn (`event_id`).
   - (6) Mặc định mở cổng trước giờ bắt đầu 6 tiếng và đóng khi sự kiện kết thúc. Bật soát sớm vẫn ghi nhận vé đã sử dụng. Thư viện camera đọc QR cục bộ, nhưng trình duyệt cần kết nối máy chủ để xác nhận check-in.

---

## 7. DANH SÁCH TÀI KHOẢN DÙNG THỬ (DEMO ACCOUNTS)

Hệ thống đã chuẩn bị sẵn 8 tài khoản mẫu trong [`database/seeders/UserSeeder.php`](./database/seeders/UserSeeder.php).  
**Mật khẩu dùng chung cho tất cả tài khoản:** `password`

| STT | Vai trò (Role) | Email đăng nhập | Tên hiển thị | Trạng thái | Mục đích kiểm thử chính |
| :---: | :--- | :--- | :--- | :---: | :--- |
| 1 | **Admin** | `admin@example.com` | Quản Trị Viên Hệ Thống | Hoạt động | Quản lý danh mục, địa điểm, duyệt sự kiện, hủy sự kiện cascade, khóa/mở user |
| 2 | **Organizer 1** | `organizer1@example.com` | Ban Tổ Chức Sao Mai | Hoạt động | Tạo sự kiện, quản lý loại vé có zone & description, xem đơn hàng, check-in vé bằng camera |
| 3 | **Organizer 2** | `organizer2@example.com` | Công Ty Âm Nhạc Trẻ | Hoạt động | Kiểm thử phân quyền cô lập dữ liệu giữa các Ban tổ chức |
| 4 | **Customer 1** | `customer1@example.com` | Nguyễn Văn An | Hoạt động | Đặt vé, thanh toán giả lập, xem mã QR, tải vé PDF, nhận email |
| 5 | **Customer 2** | `customer2@example.com` | Trần Thị Bình | Hoạt động | Đặt vé, kiểm tra đơn đã thanh toán |
| 6 | **Customer 3** | `customer3@example.com` | Lê Hoàng Cường | Hoạt động | Thanh toán hoặc hủy đơn hàng đang `pending` |
| 7 | **Customer 4** | `customer4@example.com` | Phạm Thúy Dung | Hoạt động | Đặt vé, kiểm thử luồng người mua |
| 8 | **Customer 5** | `customer5@example.com` | Hoàng Minh Đức | Hoạt động | Đặt vé, kiểm thử khóa tài khoản từ trang Admin |

*(Lưu ý: Để kiểm thử tính năng chặn tài khoản bị khóa bởi Middleware `CheckActive`, đăng nhập bằng `admin@example.com`, vào mục **Quản Lý Người Dùng** khóa một tài khoản bất kỳ, sau đó đăng nhập lại bằng tài khoản đó.)*

> **Dữ liệu mẫu**. Trên cơ sở dữ liệu trống, `TicketboxEventSeeder` nạp 69 sự kiện có ảnh và 55 tài khoản Ban tổ chức, nâng tổng số tài khoản mẫu lên 63. Khi chạy lại, Seeder bỏ qua sự kiện có cùng slug, kể cả sự kiện đã hủy hoặc xóa mềm. Chỉ dùng mật khẩu mẫu trong môi trường thử nghiệm.

---

## 8. CẤU TRÚC THƯ MỤC DỰ ÁN

```text
DA_PMNMNC/
├── app/
│   ├── Console/Commands/              # ExpirePendingOrders (orders:expire-pending)
│   ├── Enums/                         # EventStatus, OrderStatus, TicketStatus, UserRole
│   ├── Exceptions/                    # BusinessException (HTML redirect & JSON 422)
│   ├── Http/
│   │   ├── Controllers/               # Auth, Storefront, Organizer, Admin, ProfileController
│   │   ├── Middleware/                # CheckRole, CheckActive
│   │   └── Requests/                  # 15 FormRequests chuẩn hóa validation tiếng Việt
│   ├── Mail/                          # OrderPaidMail, EventCancelledMail, PasswordResetMail
│   ├── Models/                        # 9 Eloquent Models đồng bộ Enum Casts & Relationships
│   ├── Policies/                      # EventPolicy, TicketTypePolicy, OrderPolicy, TicketPolicy
│   ├── Services/
│   │   ├── OrderService.php           # DB transaction + lockForUpdate đặt/thanh toán vé
│   │   ├── TicketCheckinService.php   # DB transaction + verify chữ ký QR v2 HMAC + ghi checked_in_by
│   │   ├── QrTicketService.php        # Sinh mã QR SVG/PNG base64 và verify chữ ký số
│   │   └── TicketPdfService.php       # Render vé PDF khổ A5 on-the-fly qua DomPDF
│   └── Support/                       # TextFormatter chuẩn hóa văn bản tiếng Việt
├── bootstrap/app.php                  # Cấu hình Routing, Middleware alias
├── database/
│   ├── data/ticketbox/                # Dữ liệu 69 sự kiện mẫu Ticketbox
│   ├── factories/                     # 8 Factories sinh dữ liệu test
│   ├── migrations/                    # 18 migration, gồm hoàn tiền và duyệt địa điểm
│   └── seeders/                       # 6 Seeders idempotent nạp tài khoản mẫu và sự kiện
├── diagrams/                          # 16 sơ đồ thiết kế hệ thống (Use Case, Activity, Sequence - PlantUML & PNG)
├── Bao_cao_BTL_Nhom08.docx            # Báo cáo tổng hợp của nhóm 8
├── public/
│   └── js/
│       └── html5-qrcode.min.js        # Thư viện quét camera QR lưu local chạy offline
├── resources/views/
│   ├── emails/                        # Template email xác nhận đơn, hủy sự kiện, đặt lại mật khẩu
│   ├── pdf/ticket.blade.php           # Template in vé PDF khổ A5 font Unicode
│   ├── layouts/ (app, panel)          # Master Layouts chuẩn Bootstrap 5.3
│   └── storefront / organizer / admin # Giao diện Blade phân hệ theo từng vai trò
├── routes/                            # auth.php, storefront.php, organizer.php, admin.php, console.php
└── tests/
    ├── Unit/                          # Unit tests (DomainModelsTest, QrTicketServiceTest)
    └── Feature/                       # Feature tests (Auth, Admin, Organizer, Checkin, TicketPdf, Order...)
```

---

## 9. KIỂM THỬ TỰ ĐỘNG

### 9.1 Kết quả PHPUnit

Bộ kiểm thử gồm 16 unit test và 114 feature test, chia thành 11 nhóm. Cấu hình mặc định trong `phpunit.xml` dùng SQLite trong bộ nhớ. Kết quả dưới đây ghi nhận trên môi trường này.

| Nhóm kiểm thử (Test Suite) | Loại | Số test | Nội dung kiểm chứng chính |
| :--- | :---: | :---: | :--- |
| `DomainModelsTest` | Unit | 3 | Logic accessor `remaining`, ánh xạ Enum và helper vai trò User. |
| `QrTicketServiceTest` | Unit | 13 | Tạo ảnh SVG/PNG QR, tạo chữ ký số HMAC-SHA256 v2, phát hiện payload giả mạo hoặc đổi `APP_KEY`. |
| `AuthTest` | Feature | 8 | Đăng ký, chuẩn hóa email, kiểm tra SĐT, đăng nhập, lọc `url.intended` theo vai trò, khóa tài khoản, quên mật khẩu. |
| `AuthorizationTest` | Feature | 6 | Phân quyền vai trò, chặn truy cập chéo IDOR (Event/Order/Organizer Order), chặn admin tự khóa/hạ quyền. |
| `StorefrontTest` | Feature | 8 | Duyệt sự kiện, tìm kiếm từ khóa, lọc danh mục/thành phố, sắp xếp giá (`active_min_price`), hiển thị `zone`/`description`. |
| `OrderAndPaymentTest` | Feature | 23 | Đặt vé giữ chỗ 15p (`lockForUpdate`), vé miễn phí 0đ xác nhận ngay, hạn mức cộng dồn tài khoản, thanh toán giả lập, hủy đơn hoàn vé, tự động hủy đơn quá hạn. |
| `OrganizerTicketTypeTest` | Feature | 13 | Tạo và sửa loại vé, kiểm tra lại tồn khi có lượt giữ chỗ, giới hạn sức chứa, đề xuất địa điểm và gửi duyệt. |
| `CheckinTest` | Feature | 23 | Soát vé bằng mã tay & JSON QR v2 ký số HMAC, chặn mã giả mạo/sai cổng sự kiện/chưa mở cổng 6h/đã kết thúc, chế độ JSON liên tục cho camera. |
| `TicketPdfTest` | Feature | 9 | Render PDF khổ A5 trong RAM không ghi đĩa, font tiếng Việt Unicode, kiểm tra quyền tải qua `OrderPolicy`. |
| `AdminManagementTest` | Feature | 17 | Duyệt sự kiện, chặn địa điểm trùng, hủy sự kiện, bảo vệ lịch sử khi dọn thùng rác và kiểm tra khi chạy lại Seeder. |
| `CancellationAndRefundBusinessLogicTest` | Feature | 7 | Hủy vé, ngừng bán, hoàn tiền toàn phần hoặc từng phần, giữ quyền tải PDF và check-in của vé miễn phí trong đơn hỗn hợp. |
| **TỔNG CỘNG** | — | **130** | **130/130 test đạt trên SQLite, 879 assertions** |

Chạy toàn bộ kiểm thử bằng lệnh:
```bash
php artisan test
```
Hoặc xem tên chi tiết từng ca kiểm thử:
```bash
php vendor/bin/phpunit --testdox
```
### Minh chứng kiểm thử chức năng

Chạy từng nhóm để xem tên và kết quả của các ca kiểm thử.

```powershell
php vendor/bin/phpunit --testdox tests/Feature/OrderAndPaymentTest.php
php vendor/bin/phpunit --testdox tests/Feature/CheckinTest.php
php vendor/bin/phpunit --testdox tests/Feature/AuthorizationTest.php
```

Khi ghi lại một ca kiểm thử, nêu điều kiện ban đầu, thao tác, kết quả mong đợi và kết quả thực tế. Để kiểm chứng hai giao dịch cùng tranh vé cuối, cần thử riêng bằng nhiều kết nối MySQL đồng thời.

Kiểm tra định dạng code chuẩn Laravel:
```bash
vendor/bin/pint --test
```

### 9.2 Tích hợp Tự động hóa CI (GitHub Actions)
File cấu hình [`.github/workflows/ci.yml`](./.github/workflows/ci.yml) được kích hoạt tự động mỗi khi có thao tác `push` hoặc `pull_request` vào các nhánh `main`, `master`, `develop`:
- Khởi tạo service container **MySQL 8.0** trên môi trường Ubuntu.
- Cài đặt môi trường PHP 8.5 cùng các extension (`pdo_mysql`, `gd`,...).
- Chạy kiểm tra chuẩn định dạng code `vendor/bin/pint --test`.
- Chạy kiểm tra thực thi `php artisan migrate:fresh --seed` trên MySQL 8 thật.
- Chạy tất cả các test bằng `php artisan test` trên cơ sở dữ liệu MySQL của CI.

---

## 10. TÁC VỤ ĐỊNH KỲ (BACKGROUND COMMAND & SCHEDULER)

### 10.1 Lệnh quét hủy đơn hàng quá hạn giữ chỗ 15 phút
```bash
php artisan orders:expire-pending
```

### 10.2 Chạy Scheduler tự động mỗi phút trên Local
Chạy `composer run dev` trong một terminal để khởi động cả website và Scheduler. Laravel kiểm tra đơn quá hạn mỗi phút theo lịch trong [`routes/console.php`](./routes/console.php). Nhấn Ctrl+C để dừng cả hai. Không cần tạo lịch Windows.

Nếu dùng `php artisan serve` riêng, hãy mở thêm một terminal và chạy lệnh sau để bật Scheduler.
```bash
php artisan schedule:work
```

---

## 11. HỆ THỐNG TÀI LIỆU DỰ ÁN

1. **[Báo cáo Tổng hợp Hệ thống Quản lý Bán vé Sự kiện (Word)](./Bao_cao_BTL_Nhom08.docx)**
2. **[Thư viện 16 Sơ đồ Thiết kế UML (PlantUML & PNG)](./diagrams/README.md)**
3. **[Tài liệu Bộ dữ liệu Sự kiện Ticketbox](./database/data/ticketbox/README.md)**
