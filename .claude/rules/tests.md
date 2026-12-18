---
paths:
    - 'modules/*/Tests/**/*.php'
    - 'tests/**/*.php'
---

# Viết test

- Dùng `Tests\Concerns\CreatesUsersWithRoles` (`seedRoles()`, `superAdmin()`, `admin()`, `member()`, `userWithRole()`). Tài khoản tiệm tạo bằng `userWithRole('salon-owner')` rồi gắn vào tiệm qua `salon_user`, như helper `staffOf()` trong `modules/Catalog/Tests/Feature/ServiceManagementTest.php`. `admin()` là tài khoản nền tảng, không thuộc tiệm.
- Mỗi module nghiệp vụ cần đủ các ca: khách chưa đăng nhập, `member` bị chặn, chủ tiệm làm được, chủ tiệm khác không xem, sửa, xóa được (403 hoặc 404), role thấp hơn chỉ làm được phần được cấp, super admin chưa chọn tiệm, và module tắt thì 404.
- Test đổi trạng thái module dùng `ModuleManager` trỏ tới file statuses tạm, không ghi vào `modules/statuses.json` thật.
- Không `markTestSkipped`, không xóa hay nới test để CI xanh.
