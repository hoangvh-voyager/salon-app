---
paths:
    - 'modules/*/Tests/**/*.php'
    - 'tests/**/*.php'
---

# Viết test

- Dùng `Tests\Concerns\CreatesUsersWithRoles` (`seedRoles()`, `superAdmin()`, `admin()`, `member()`). Tài khoản `admin()` chưa thuộc tiệm nào; gắn vào tiệm qua `salon_user` như helper `staffOf()` trong `modules/Catalog/Tests/Feature/ServiceManagementTest.php`.
- Mỗi module nghiệp vụ cần đủ các ca: khách chưa đăng nhập, `member` bị chặn, `admin` của tiệm làm được, `admin` của tiệm khác không xem, sửa, xóa được (403 hoặc 404), super admin chưa chọn tiệm, và module tắt thì 404.
- Test đổi trạng thái module dùng `ModuleManager` trỏ tới file statuses tạm, không ghi vào `modules/statuses.json` thật.
- Không `markTestSkipped`, không xóa hay nới test để CI xanh.
