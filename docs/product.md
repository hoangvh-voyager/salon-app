# Salon App: sản phẩm và lộ trình

Tài liệu cho người và AI agent: sản phẩm này làm gì, cho ai, đang ở đâu. Cập nhật mục "Trạng thái module" mỗi khi một module được gộp vào `main`.

## Sản phẩm

Phần mềm đặt lịch và quản lý nhân viên cho tiệm spa, salon tóc, tiệm nail ở Việt Nam, bán thuê bao theo chi nhánh.

- **Khách hàng:** tiệm 1 đến 3 chi nhánh, 3 đến 20 nhân viên, đang nhận lịch qua Zalo, sổ tay hoặc Excel và tính lương cuối tháng bằng tay.
- **Một sản phẩm gộp:** lịch hẹn và nhân sự đi cùng nhau, vì ca làm quyết định giờ trống để khách đặt, và lương phần lớn là hoa hồng từ dịch vụ đã làm.
- **Phần nhân sự chỉ cho nhân viên tiệm:** xếp ca, chấm công, hoa hồng, lương theo dịch vụ. Không làm thuế TNCN, BHXH hay phần mềm nhân sự chung.
- **Còn mở:** nhắm loại tiệm nào trước (spa, salon tóc hay nail). Các module nền dùng chung cho cả ba.

## Vai trò người dùng

| Vai trò               | Trong hệ thống                                                |
| --------------------- | ------------------------------------------------------------- |
| Chủ nền tảng          | `super-admin`: tạo tiệm, chọn tiệm để hỗ trợ                  |
| Chủ tiệm, quản lý     | `admin` gắn với một tiệm qua `salon_user`                     |
| Lễ tân, kỹ thuật viên | Hồ sơ `StaffMember`; tài khoản đăng nhập riêng sẽ làm sau     |
| Khách của tiệm        | Chưa có; sẽ đặt lịch qua trang công khai, không cần tài khoản |

Role mẫu theo tiệm (chủ, quản lý, lễ tân, kỹ thuật viên) nằm trong lộ trình tháng 1.

## Trạng thái module

| Module                               | Làm gì                                                  | Trạng thái |
| ------------------------------------ | ------------------------------------------------------- | ---------- |
| `Salons`                             | Tiệm (tenant), chi nhánh, tài khoản thuộc tiệm          | Có         |
| `Catalog`                            | Dịch vụ: nhóm, thời lượng, giá (VND)                    | Có         |
| `Staff`                              | Hồ sơ nhân viên, chức vụ, chi nhánh, dịch vụ làm được   | Có         |
| Role mẫu theo tiệm, audit log        | Quyền chi tiết trong tiệm, nhật ký thao tác             | Tháng 1    |
| Ca làm                               | Xếp ca theo tuần, ngày nghỉ; ca quyết định giờ trống    | Tháng 2    |
| Lịch hẹn                             | Lịch theo nhân viên, chống trùng giờ, trạng thái hẹn    | Tháng 2    |
| Khách hàng                           | Hồ sơ, lịch sử dịch vụ, ghi chú                         | Tháng 2    |
| Thanh toán tại quầy                  | Chốt dịch vụ, phiếu thu, VietQR, in hóa đơn khổ nhỏ     | Tháng 3    |
| Hoa hồng và lương                    | Hoa hồng % hoặc cố định, lương cứng, thưởng, bảng lương | Tháng 3    |
| Chấm công                            | Vào ca, ra ca bằng QR tại tiệm                          | Tháng 3    |
| Trang đặt lịch công khai             | Link cho khách tự đặt, gắn lên Facebook, Zalo           | Tháng 4    |
| Nhắc lịch, liệu trình, kho, thuê bao | Email/Zalo, gói nhiều buổi, mỹ phẩm, gói tháng cho tiệm | Sau MVP    |

Thời gian là ước lượng cho một người làm 15 đến 20 giờ mỗi tuần.

## Nguyên tắc thiết kế

- Giao diện điện thoại phải dùng tốt từ đầu: lễ tân và kỹ thuật viên dùng điện thoại nhiều hơn máy tính.
- Tiền lưu bằng số nguyên VND (cột `unsignedInteger` hoặc `unsignedBigInteger`), không dùng số thực.
- Mỗi tiệm tính hoa hồng một kiểu: hỏi kỹ trước khi thiết kế bảng hoa hồng và lương.
- Giao diện đang tiếng Anh; sẽ chuyển sang tiếng Việt trước khi cho tiệm dùng thử.

## Điểm khác biệt muốn thử

- Nhân viên tự xem hoa hồng trong ngày trên điện thoại.
- Đặt lịch qua link Zalo (Zalo Mini App sau này).
- Gói giá thấp, dễ bắt đầu cho tiệm 3 đến 5 người.
