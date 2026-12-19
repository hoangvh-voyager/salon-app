# Salon App: sản phẩm và lộ trình

Tài liệu cho người và AI agent: sản phẩm này làm gì, cho ai, đang ở đâu. Cập nhật mục "Trạng thái module" mỗi khi một module được gộp vào `main`.

Kế hoạch theo phase, output và tiêu chí xong của từng phase ở [`roadmap.md`](roadmap.md). Câu hỏi còn mở và kịch bản kiểm thử tay ở [`qa.md`](qa.md).

## Sản phẩm

Phần mềm đặt lịch và quản lý nhân viên cho tiệm spa, salon tóc, tiệm nail ở Việt Nam, bán thuê bao theo chi nhánh.

- **Khách hàng:** tiệm 1 đến 3 chi nhánh, 3 đến 20 nhân viên, đang nhận lịch qua Zalo, sổ tay hoặc Excel và tính lương cuối tháng bằng tay.
- **Một sản phẩm gộp:** lịch hẹn và nhân sự đi cùng nhau, vì ca làm quyết định giờ trống để khách đặt, và lương phần lớn là hoa hồng từ dịch vụ đã làm.
- **Phần nhân sự chỉ cho nhân viên tiệm:** xếp ca, chấm công, hoa hồng, lương theo dịch vụ. Không làm thuế TNCN, BHXH hay phần mềm nhân sự chung.
- **Nhắm trước:** salon tóc và tiệm nail; spa (liệu trình nhiều buổi) để sau MVP, theo `Q1` trong `qa.md`. Các module nền dùng chung cho cả ba.

## Vai trò người dùng

| Vai trò            | Role            | Trong hệ thống                                              |
| ------------------ | --------------- | ----------------------------------------------------------- |
| Chủ nền tảng       | `super-admin`   | Tạo tiệm, chọn tiệm để hỗ trợ, làm được mọi việc            |
| Nhân viên nền tảng | `admin`         | Quản lý tài khoản toàn hệ thống; không thuộc tiệm nào       |
| Chủ tiệm           | `salon-owner`   | Mọi việc trong tiệm: chi nhánh, dịch vụ, nhân viên, đội ngũ |
| Quản lý            | `salon-manager` | Dịch vụ, nhân viên; xem chi nhánh và đội ngũ                |
| Lễ tân             | `receptionist`  | Xem dịch vụ và nhân viên (sẽ thêm lịch hẹn, khách hàng)     |
| Kỹ thuật viên      | `technician`    | Xem dịch vụ (sẽ thêm lịch của mình, hoa hồng)               |
| Khách của tiệm     | Chưa có         | Sẽ đặt lịch qua trang công khai, không cần tài khoản        |

Tài khoản có role tiệm thuộc đúng một tiệm qua `salon_user`. Chủ tiệm tạo tài khoản cho người trong tiệm ở trang Team; super admin thêm chủ tiệm đầu tiên ở đó sau khi chọn tiệm. Hồ sơ nhân viên (`StaffMember`) vẫn tách khỏi tài khoản đăng nhập.

## Trạng thái module

| Module                               | Làm gì                                                  | Phase    |
| ------------------------------------ | ------------------------------------------------------- | -------- |
| `Salons`                             | Tiệm (tenant), chi nhánh, đội ngũ và role theo tiệm     | 0 (xong) |
| `Catalog`                            | Dịch vụ: nhóm, thời lượng, giá (VND)                    | 0 (xong) |
| `Staff`                              | Hồ sơ nhân viên, chức vụ, chi nhánh, dịch vụ làm được   | 0 (xong) |
| `Audit`                              | Nhật ký ai làm gì, lúc nào trong tiệm                   | 1 (xong) |
| Ca làm                               | Xếp ca theo tuần, ngày nghỉ; ca quyết định giờ trống    | Phase 2  |
| Lịch hẹn                             | Lịch theo nhân viên, chống trùng giờ, trạng thái hẹn    | Phase 3  |
| Khách hàng                           | Hồ sơ, lịch sử dịch vụ, ghi chú                         | Phase 2  |
| Thanh toán tại quầy                  | Chốt dịch vụ, phiếu thu, VietQR, in hóa đơn khổ nhỏ     | Phase 4  |
| Hoa hồng và lương                    | Hoa hồng % hoặc cố định, lương cứng, thưởng, bảng lương | Phase 5  |
| Chấm công                            | Vào ca, ra ca bằng QR tại tiệm                          | Phase 5  |
| API                                  | `/api/v1` cho trang đặt lịch và app, đăng nhập token    | Phase 6  |
| Trang đặt lịch công khai             | Link cho khách tự đặt, gắn lên Facebook, Zalo           | Phase 7  |
| Nhắc lịch, liệu trình, kho, thuê bao | Email/Zalo, gói nhiều buổi, mỹ phẩm, gói tháng cho tiệm | Phase 9  |

Thứ tự và ước lượng thời gian của từng phase ở `roadmap.md` (một người làm 15 đến 20 giờ mỗi tuần).

## Nguyên tắc thiết kế

- Giao diện điện thoại phải dùng tốt từ đầu: lễ tân và kỹ thuật viên dùng điện thoại nhiều hơn máy tính.
- Tiền lưu bằng số nguyên VND (cột `unsignedInteger` hoặc `unsignedBigInteger`), không dùng số thực.
- Mỗi tiệm tính hoa hồng một kiểu: hỏi kỹ trước khi thiết kế bảng hoa hồng và lương.
- Giao diện tiếng Việt là mặc định, vẫn giữ tiếng Anh; mỗi người chọn ngôn ngữ trong Settings > Giao diện (`Q3`). Chữ mới trên giao diện phải có bản dịch, xem mục Ngôn ngữ trong `AGENTS.md`.

## Điểm khác biệt muốn thử

- Nhân viên tự xem hoa hồng trong ngày trên điện thoại.
- Đặt lịch qua link Zalo (Zalo Mini App sau này).
- Gói giá thấp, dễ bắt đầu cho tiệm 3 đến 5 người.
