# Chặn dữ liệu mẫu và mật khẩu mặc định trên production

- **Nhánh**: `fix/seeders-production-guard`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/19
- **Issue**: #15
- **Trạng thái**: chờ review

## Mục tiêu

DemoSeeder tạo tài khoản với mật khẩu công khai và chạy được trên production; DatabaseSeeder tạo super admin với mật khẩu `password` nếu quên đặt `ADMIN_PASSWORD` (issue #15). Tìm thấy trong đợt review tổng thể ngày 22/12/2026.

## Quyết định

- Không chặn theo `--force`, vì staging cũng dùng `APP_ENV=production` và `--force`.
- Thêm cấu hình `admin.demo_data` (`ADMIN_DEMO_DATA`, mặc định `false`); chỉ staging đặt `true`.
- DatabaseSeeder ném lỗi trên production khi mật khẩu còn là `password`.

## Đã cân nhắc và loại

- Chặn hẳn DemoSeeder trên production: làm hỏng bước dữ liệu mẫu trên staging trong `docs/deploy.md`.

## Thay đổi chính

- `config/admin.php`, `database/seeders/DemoSeeder.php`, `database/seeders/DatabaseSeeder.php`
- `tests/Feature/DemoSeederTest.php`: 2 test, gọi seeder trực tiếp vì `db:seed` trên production hỏi xác nhận.
- `README.md`, `docs/deploy.md`

## Kiểm tra

- Máy làm việc chưa cài gói composer, npm; Pint, PHPStan và test chạy trên CI của PR.

## Còn dở / việc tiếp theo

- Staging hiện có (nếu đã dựng) cần thêm `ADMIN_DEMO_DATA=true` trước khi chạy lại DemoSeeder.
