# Tắt tiệm thì không ai làm việc trong tiệm

- **Nhánh**: `fix/switched-off-salon`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/20
- **Issue**: #16
- **Trạng thái**: chờ review

## Mục tiêu

Tắt tiệm chỉ chặn super admin chọn tiệm; người trong tiệm và super admin đã chọn trước đó vẫn làm việc (issue #16). Tìm thấy trong đợt review tổng thể ngày 22/12/2026.

## Quyết định

- `SessionCurrentSalon::id()` trả `null` khi tiệm đang tắt, cho cả thành viên và super admin.
- Không đổi giao diện: các trang hiện trạng thái "chưa làm việc ở salon nào", thao tác ghi trả 404.

## Đã cân nhắc và loại

- Middleware riêng chặn cả trang: phải biết route nào thuộc tiệm; đặt ở `CurrentSalon` thì mọi module mới tự có.

## Thay đổi chính

- `modules/Salons/Services/SessionCurrentSalon.php`
- `modules/Salons/Tests/Feature/SalonManagementTest.php`
- `docs/permissions.md`

## Kiểm tra

- Máy làm việc chưa cài gói composer, npm; Pint, PHPStan và test chạy trên CI của PR.

## Còn dở / việc tiếp theo

- Thông báo riêng "Tiệm đang tạm ngưng" thay cho trạng thái trống; thêm 1 truy vấn mỗi lần gọi `id()`, xem issue #12.
