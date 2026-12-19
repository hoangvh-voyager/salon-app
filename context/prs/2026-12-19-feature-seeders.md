# Dữ liệu mẫu cho toàn bộ project: 3 tiệm và factory

- **Nhánh**: `feature/seeders`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/7
- **Trạng thái**: chờ review

## Mục tiêu

Có dữ liệu mẫu đủ cho mọi module, đủ nhiều tiệm để thử việc tiệm này không thấy dữ liệu tiệm kia, và có factory cho mọi model nghiệp vụ để viết test.

## Quyết định

- Chủ dự án chọn phương án "nhiều tiệm + factory" (thay vì chỉ nối DemoSeeder có sẵn, hay sinh dữ liệu lớn để thử tải).
- 3 tiệm khác loại và khác thành phố: Salon Mây (tóc + nail, TP.HCM, giữ nguyên như trước), Mai Nails (nail, Hà Nội, không có quản lý), Lotus Spa (spa + tóc, Đà Nẵng). Khác loại để danh sách dịch vụ và kỹ thuật viên khác nhau thật.
- Danh sách tiệm (`SALONS`: khóa, tên, trades) để ở `Database\Seeders\DemoSeeder` trong lõi; chi tiết của từng phần ở seeder của module sở hữu, theo cùng khóa. Lõi vẫn không biết module nào; module không gọi class của module khác.
- Tài khoản Salon Mây giữ email cũ (`chu@demo.salon.test`...) để tài liệu và thói quen cũ vẫn đúng; tiệm khác thêm hậu tố (`chu.mai@`).
- Seeder giữ không dùng Faker: `docs/deploy.md` chạy DemoSeeder trên staging (cài `--no-dev`). Factory dùng Faker, chỉ cho test và máy dev.
- Factory nằm trong `modules/{Name}/Factories/` (namespace `Modules\{Name}\Factories`), gắn bằng `#[UseFactory]`. Không dùng `modules/{Name}/Database/Factories` vì sẽ có cả `database/` và `Database/` cùng chỗ, hỏng trên ổ không phân biệt hoa thường (Windows, macOS).
- Factory của Catalog, Staff, Audit nhận tiệm qua `forSalon($id)`, không gọi `Salon::factory()` của module Salons.
- Nhật ký mẫu ghi thẳng bằng `AuditLog::create` (seeder chạy khi chưa ai đăng nhập nên recorder không ghi). Audit chỉ `requires` Salons nên đọc dịch vụ, nhân viên bằng `DB::table` và bỏ qua khi bảng không có.
- `DatabaseSeeder` ở `local` gọi DemoSeeder, để `migrate --seed` ra app có dữ liệu ngay.
- Thêm tài khoản `admin@demo.salon.test` (role `admin`, không thuộc tiệm) để thử góc nhìn tài khoản nền tảng.

## Đã cân nhắc và loại

- Sinh tiệm ngẫu nhiên bằng factory trong DemoSeeder: không chạy được trên staging (không có Faker), và dữ liệu thay đổi mỗi lần làm khó viết hướng dẫn thử tay.
- Seeder Audit dò chủ tiệm qua bảng role của spatie: dài hơn; email theo mẫu `Demo::email('chu', $key)` đủ dùng cho dữ liệu mẫu.

## Thay đổi chính

- `database/seeders/DemoSeeder.php`: `SALONS`, `email()`, `salonId()`, tài khoản admin nền tảng.
- `database/seeders/DatabaseSeeder.php`: gọi DemoSeeder ở `local`.
- `modules/{Salons,Catalog,Staff}/Seeders/DemoSeeder.php`: dữ liệu cho 3 tiệm; Catalog thêm 8 dịch vụ spa.
- `modules/Audit/Seeders/DemoSeeder.php` (mới): nhật ký mẫu cho mỗi tiệm.
- `modules/{Salons,Catalog,Staff,Audit}/Factories/*` (mới) và `#[UseFactory]` trên các model.
- `tests/Feature/DemoSeederTest.php`, `modules/*/Tests/Feature/FactoryTest.php`.
- `README.md`, `AGENTS.md`, `docs/deploy.md`: bảng tiệm và tài khoản demo, cách dùng factory.
- `docs/permissions.md` (mới): ma trận phân quyền để đối chiếu, kèm luật ngoài permission và cách super admin chọn tiệm.

## Kiểm tra

- Xem phần "Kiểm tra" trong mô tả PR.

## Còn dở / việc tiếp theo

- Test cũ của các module vẫn tạo tiệm bằng `DB::table('salons')->insertGetId`; có thể chuyển dần sang factory khi sửa tới.
