# Giữ dịch vụ ngưng bán khi lưu hồ sơ nhân viên

- **Nhánh**: `fix/staff-keep-paused-services`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/21
- **Issue**: #17
- **Trạng thái**: chờ review

## Mục tiêu

Form nhân viên chỉ liệt kê dịch vụ đang bán, nên mỗi lần lưu lại gỡ các dịch vụ đang ngưng bán khỏi nhân viên (issue #17). Tìm thấy trong đợt review tổng thể ngày 22/12/2026.

## Quyết định

- Controller cộng thêm các dịch vụ nhân viên đã có mà không còn trong danh sách đang bán trước khi `syncServices()`.
- Không đổi contract `ServiceDirectory`: dùng `optionsForSalon()` có sẵn để biết dịch vụ nào đang bán.

## Đã cân nhắc và loại

- Hiện cả dịch vụ ngưng bán trong form: dễ gán nhầm dịch vụ không bán; có thể làm sau nếu cần gỡ chúng bằng tay.

## Thay đổi chính

- `modules/Staff/Http/Controllers/StaffMemberController.php`
- `modules/Staff/Tests/Feature/StaffManagementTest.php`

## Kiểm tra

- Máy làm việc chưa cài gói composer, npm; Pint, PHPStan và test chạy trên CI của PR.

## Còn dở / việc tiếp theo

- Muốn gỡ một dịch vụ ngưng bán khỏi nhân viên thì phải bán lại rồi bỏ chọn, hoặc xóa dịch vụ.
