# Phase 1: giao diện tiếng Việt, nhật ký hoạt động, dữ liệu mẫu, tài liệu triển khai

- **Nhánh**: `feature/phase-1`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/4
- **Trạng thái**: chờ review

## Mục tiêu

Làm các output của phase 1 trong `docs/roadmap.md` mà code làm được: giao diện tiếng Việt (`Q3`), module `Audit` (`Q5`), dữ liệu mẫu salon tóc và nail (`Q1`), `docs/deploy.md`. Bản staging (output 4) cần VPS, tên miền, SMTP do Bee thuê (`Q4`), nên PR này chỉ chuẩn bị hướng dẫn.

## Quyết định

- Ngôn ngữ lưu trong cookie `locale` không mã hóa, đọc bởi middleware `HandleLocale`: đổi được khi chưa đăng nhập (trang login), không cần cột mới trong `users`.
- Frontend tự dịch bằng `t()` đọc chung các file `vi.json` của Laravel (gom bằng `import.meta.glob`): một nguồn bản dịch cho cả PHP và React, không cài thư viện i18n.
- Khóa dịch là câu tiếng Anh: tiếng Anh không cần file riêng, thiếu bản dịch thì hiện tiếng Anh thay vì khóa lạ.
- `TranslationsTest` quét `t('...')` và `__('...')` trong code để báo khóa thiếu; khóa động (tên role, nhãn trường nhật ký) giữ tay trong `vi.json`.
- `Audit` tự viết (`Q5`): interface `App\Contracts\Auditable` ở lõi, model nào cài thì được ghi; một listener `eloquent.*` chỉ chạy khi module bật và có người đăng nhập (seeder, lệnh console không sinh nhật ký). Lưu tên người và tên đối tượng tại thời điểm ghi, không khóa ngoại, để xóa tài khoản hay đối tượng vẫn giữ nhật ký.
- Không ghi giá trị của cột ẩn (mật khẩu, mã hai lớp, `remember_token`) và các cột thời gian; đổi mật khẩu chỉ ghi là đã đổi, không ghi giá trị.
- Dữ liệu mẫu: mỗi module có `Seeders\DemoSeeder` riêng, `Database\Seeders\DemoSeeder` gọi theo `priority` của module đang bật, để lõi không biết module nào. Không dùng Faker (Faker chỉ cài ở dev), tên và số điện thoại cố định để dễ thử, số điện thoại dạng `0900 000 xxx`.
- Thêm job CI chạy test trên MySQL 8.4, vì production theo `Q4` dùng MySQL mà trước đây test chỉ chạy SQLite.
- Nhật ký của tài khoản (`User::auditSalonId()` là null): chỉ ghi vào tiệm hiện tại khi tài khoản là thành viên tiệm đó (`CurrentSalon::hasMember`). Bản đầu ghi vào tiệm của người thao tác, nên super admin đang chọn tiệm A mà sửa tài khoản tiệm B hoặc tài khoản admin nền tảng thì tên, email lộ vào nhật ký tiệm A (phát hiện khi review). Khi xóa tài khoản, tiệm được đọc ở `eloquent.deleting` vì dòng `salon_user` bị cascade xóa trước `deleted`; giữ trong `WeakMap` static vì listener được tạo mới mỗi sự kiện (singleton giữ `ModuleManager` cũ).

## Đã cân nhắc và loại

- `spatie/laravel-activitylog`: Bee chọn tự viết (`Q5`).
- `react-i18next` hoặc `laravel-react-i18n`: thêm gói, hai nguồn bản dịch.
- Lưu ngôn ngữ trong cột `users.locale`: trang đăng nhập vẫn cần cookie, thêm migration cho lõi.
- `AuditRecorder` để module Audit tự query `salon_user`: phụ thuộc vào schema của Salons, trái luật chỉ dùng contract.
- Đăng ký `AuditRecorder` là singleton để giữ tiệm giữa `deleting` và `deleted`: object giữ `ModuleManager` lúc tạo, tắt module sau đó không có tác dụng.

## Thay đổi chính

- `app/Http/Middleware/HandleLocale.php`, `config/app.php`, `bootstrap/app.php`: chọn ngôn ngữ từ cookie, mặc định `vi`, múi giờ hiển thị `APP_DISPLAY_TIMEZONE`.
- `resources/js/lib/i18n.ts`, `components/language-tabs.tsx`: hàm `t()`, nút chọn ngôn ngữ ở Settings > Giao diện.
- `lang/vi.json`, `lang/vi/*.php`, `modules/*/lang/vi.json`: bản dịch; validation tiếng Việt.
- Mọi trang và component hiện có: chữ qua `t()`.
- `modules/Audit`: bảng `audit_logs`, `AuditRecorder`, trang Nhật ký hoạt động lọc theo người và ngày, quyền `audit.view` mặc định cho chủ tiệm.
- `database/seeders/DemoSeeder.php`, `modules/{Salons,Catalog,Staff}/Seeders/DemoSeeder.php`: dữ liệu mẫu.
- `docs/deploy.md`: thuê máy chủ, cài mới, cập nhật, chạy lại seeder role, sao lưu, khôi phục.
- `.github/workflows/ci.yml`: job `Tests (MySQL)`.
- `docs/qa.md`: câu trả lời Q1 đến Q5. `AGENTS.md`, `.claude/rules/frontend.md`: luật dịch chữ và dữ liệu mẫu.

## Kiểm tra

- CI: test trên PHP 8.3, 8.4, 8.5 và MySQL; Pint, `vp check`, `types:check`, PHPStan level 7.
- `tests/Feature/LocaleTest.php`, `TranslationsTest.php`, `DemoSeederTest.php`, `modules/Audit/Tests/Feature`.
- Chưa kiểm tra bằng mắt trên trình duyệt: môi trường của agent không cài được gói npm và composer mà không hỏi.
- Review: thêm test tài khoản tiệm khác và admin nền tảng không vào nhật ký tiệm đang chọn, đổi tên và xóa thành viên đội vẫn vào đúng tiệm. Sau khi merge `main` (Docker): toàn bộ bước CI chạy trong Sail đều qua, 151 test passed, 2 skipped.

## Còn dở / việc tiếp theo

- Output 4 của phase 1 (staging có tên miền, HTTPS, sao lưu, email): chờ Bee thuê VPS, tên miền, SMTP theo `docs/deploy.md` phần 1.
- Chạy kịch bản kiểm thử phase 1 trong `qa.md` trên staging, ghi lần thử khôi phục vào bảng ở `docs/deploy.md` phần 9.
- Nhật ký chưa ghi thay đổi ở bảng nối (dịch vụ của nhân viên, thành viên tiệm), chỉ ghi trên model chính.
- Layout chưa dùng (`app-header-layout`, `auth-card-layout`, `auth-simple-layout`) còn vài chữ tiếng Anh.
