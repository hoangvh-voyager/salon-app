# Ghi người mới vào nhật ký của tiệm

- **Nhánh**: `fix/audit-new-team-member`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/18
- **Issue**: #14
- **Trạng thái**: chờ review

## Mục tiêu

Thêm người ở trang Đội ngũ không hiện trong nhật ký của tiệm vì tài khoản được tạo trước khi vào tiệm (issue #14). Tìm thấy trong đợt review tổng thể ngày 22/12/2026.

## Quyết định

- `AuditRecorder` đọc tiệm sau khi transaction xong (`DB::afterCommit`); ngoài transaction thì chạy ngay như cũ.
- Sự kiện xóa vẫn đọc tiệm ở `deleting`, vì sau khi xóa thì dòng `salon_user` đã mất.
- Nội dung bản ghi (giá trị cũ, mới, tên, IP) vẫn lấy ngay lúc sự kiện chạy, chỉ phần tìm tiệm và lưu là chờ commit.

## Đã cân nhắc và loại

- Đổi thứ tự trong `TeamService::create()`: không được, tài khoản phải có id trước khi vào tiệm.
- Module Salons tự ghi nhật ký: Salons không được phụ thuộc Audit.

## Thay đổi chính

- `modules/Audit/Services/AuditRecorder.php`
- `modules/Audit/Tests/Feature/AuditLogTest.php`: test thêm thành viên.

## Kiểm tra

- Máy làm việc chưa cài gói composer, npm; Pint, PHPStan và test chạy trên CI của PR.

## Còn dở / việc tiếp theo

- Bản ghi `updated` đánh dấu email đã xác minh lúc tạo thành viên giờ cũng vào nhật ký tiệm; có thể bỏ qua cột `email_verified_at` sau nếu thấy thừa.
