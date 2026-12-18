# Kế hoạch theo phase và file hỏi đáp

- **Nhánh**: `docs/roadmap-phases`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/3
- **Trạng thái**: đã merge (7262d71)

## Mục tiêu

Bee muốn có kế hoạch cho cả dự án chia theo phase, mỗi phase có output cụ thể, và một file ghi câu hỏi cần chốt. Trước đây lộ trình chỉ là cột "Tháng 1 đến 4" trong `docs/product.md`, không nói rõ thế nào là xong.

## Quyết định

- `docs/roadmap.md`: 9 phase (0 đến 8). Mỗi phase có mục tiêu, output đánh số, tiêu chí xong đo được, ước lượng tuần. Thêm một bộ tiêu chí chung (CI, test tenancy, quyền theo role, điện thoại, context, kiểm thử tay trên staging).
- Thêm phase 1 "Sẵn sàng cho người dùng thật" (tiếng Việt, audit log, dữ liệu mẫu, staging) trước các module nghiệp vụ, vì không cho tiệm xem thử được nếu chưa có bản chạy trên mạng và giao diện tiếng Việt.
- Ca làm và Khách hàng đi trước Lịch hẹn (phase 2), vì lịch hẹn cần giờ làm để tính giờ trống. Ca làm đưa giờ trống ra qua contract `Availability`, giống cách `CurrentSalon` đang làm.
- Phase 7 là thử nghiệm với tiệm thật; MVP tính đến hết phase 7. Phase 8 gom các việc sau MVP, chọn theo phản hồi.
- `docs/qa.md` có hai phần: 20 câu hỏi (mã `Q1` đến `Q20`, mỗi câu ghi phase cần và gợi ý mặc định) và kịch bản kiểm thử tay theo phase. Agent gặp câu chưa trả lời thì làm theo gợi ý mặc định và ghi trong PR, để không dừng việc.
- `docs/product.md`: cột trạng thái đổi thành phase, trỏ sang `roadmap.md` và `qa.md`. `AGENTS.md` và `README.md` nhắc hai file mới.

## Đã cân nhắc và loại

- Ước lượng theo ngày tháng cụ thể: phụ thuộc thời gian Bee trả lời câu hỏi và có tiệm thử, nên chỉ ghi số tuần.
- Đặt câu hỏi ở GitHub issues: Bee muốn một file `qa.md`; một file dễ đọc và dễ cho agent tra hơn.

## Thay đổi chính

- Thêm `docs/roadmap.md`, `docs/qa.md`.
- Sửa `docs/product.md`, `AGENTS.md`, `README.md`.
- Cập nhật trạng thái trong `context/prs/2026-12-18-feature-salon-roles.md` (đã merge).

## Việc tiếp theo

- Bee trả lời các câu `Q1` đến `Q5` để bắt đầu phase 1.
