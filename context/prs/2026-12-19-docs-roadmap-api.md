# Thêm phase API vào lộ trình

- **Nhánh**: `docs/roadmap-api`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/6
- **Trạng thái**: chờ review

## Mục tiêu

Bee hỏi (19/12/2026) web hiện viết vào `routes/web.php` thì sau này làm app có khó không, rồi yêu cầu thêm lớp API vào lộ trình. Chỉ sửa tài liệu, chưa viết code API.

## Quyết định

- Thêm phase 6 "API cho app và trang đặt lịch", đặt trước đặt lịch online, vì trang đặt lịch công khai và app sau này dùng chung API. Các phase sau lùi một số: đặt lịch online thành 7, thử nghiệm thành 8, thương mại hóa thành 9. MVP là hết phase 8.
- API là lớp mỏng: controller và Resource gọi lại Service, Repository, Policy đang có, để luật nghiệp vụ và việc lọc theo tiệm chỉ ở một chỗ.
- Đăng nhập token bằng Laravel Sanctum, tài liệu OpenAPI sinh từ code. Cả hai là gói mới nên cần Bee đồng ý (`Q22`).
- Thêm `Q21` (app cho ai, khi nào) để biết endpoint nào làm trước.
- Mã câu hỏi giữ nguyên; câu mới lấy số tiếp theo.

## Đã cân nhắc và loại

- Làm API ngay sau phase 1: phase 2 đến 5 còn đổi nhiều, viết API cùng lúc thì phải sửa hai chỗ. Logic đã nằm trong Service nên thêm API sau không phải viết lại.
- Đặt tên "phase 5.5" để không đổi số: khó đọc, và số phase sau vẫn cần cập nhật trong bảng.

## Thay đổi chính

- `docs/roadmap.md`: bảng tổng quan, phase 6 mới với output và tiêu chí xong, đánh số lại phase 7 đến 9, trang đặt lịch và app dùng API.
- `docs/qa.md`: `Q21`, `Q22`, kịch bản kiểm thử phase 6, đánh số lại.
- `docs/product.md`: dòng API trong bảng trạng thái module.

## Kiểm tra

- Định dạng Markdown theo `vp check` (CI).

## Còn dở / việc tiếp theo

- PR #4 (phase 1) cũng sửa `docs/roadmap.md` và `docs/qa.md`; đã thử gộp, không xung đột. Merge PR nào sau thì kiểm tra lại.
