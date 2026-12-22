# Dashboard thống kê cho salon và nền tảng

- **Nhánh**: `feature/dashboard-stats`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/23
- **Trạng thái**: đang làm

## Mục tiêu

Dashboard cũ gần như trống với chủ tiệm (chỉ có câu chào) và chỉ có 4 con số tài khoản với quản trị nền tảng. Làm lại thành trang thống kê: số liệu tổng quan, biểu đồ, việc cần làm, hoạt động gần đây, có lọc theo khoảng thời gian và chi nhánh. Phong cách gọn, hiện đại, sáng, màu nhấn xanh lá thảo mộc.

## Quyết định

- Chủ dự án chốt (hỏi trước khi làm): mỗi loại tài khoản có dashboard riêng; dùng số thật, chừa chỗ cho lịch hẹn và doanh thu; phong cách "gọn, hiện đại, sáng"; có đủ số tổng quan, biểu đồ, việc cần làm, hoạt động gần đây; biểu đồ bằng shadcn Chart (Recharts); lọc theo 7/30/90 ngày và chi nhánh; màu nhấn xanh lá; làm trên nhánh, chưa commit.
- Dashboard là điểm mở rộng của lõi (`app/Support/Dashboard`): module khai báo `$dashboard` trong provider, trả widget qua `DashboardWidgets`. Lý do: lõi không được phụ thuộc module (AGENTS.md), và module tắt thì widget tự biến mất.
- Widget là dữ liệu có kiểu (`Widget::stat`, `breakdown`, `timeseries`, `task`, `alert`, `list`, `action`, `placeholder`), chữ dịch sẵn ở server. Trang React chỉ vẽ theo loại, không biết module nào. Thêm số liệu mới không cần sửa trang.
- `DashboardScope` (lõi) cho tên salon và danh sách chi nhánh của bộ lọc; module Salons bind nó qua `CurrentSalon`. Controller bỏ chi nhánh không thuộc salon hiện tại.
- Mỗi widget tự kiểm tra quyền và salon (`can('services.view')`, `CurrentSalon::id()`); repository nhận `salonId` như luật tenancy. Test mỗi module có ca "salon khác không bị đếm".
- Widget có `scope`: `branch` nếu theo bộ lọc chi nhánh (hiện chỉ số nhân viên), `salon` nếu luôn là toàn salon; khi đang lọc chi nhánh, thẻ toàn salon có nhãn "Toàn salon" để khỏi hiểu nhầm.
- "Lịch hẹn hôm nay", "Doanh thu hôm nay" là `placeholder` do module Salons đưa ra cho tài khoản thuộc salon, đến khi có module Lịch hẹn (phase 3) và Thanh toán (phase 4) thì thay bằng `stat` thật trong module đó.
- Biểu đồ theo skill dataviz: một màu cho mọi biểu đồ (không có nhiều chuỗi), cột tối đa 24px, góc 4px, lưới mảnh; phân bổ dùng danh sách thanh ngang thay cho biểu đồ tròn; biểu đồ có bảng ẩn cho trình đọc màn hình. Màu xanh `oklch(0.47 0.1 155)` (sáng) và `oklch(0.7 0.12 155)` (tối) đã qua `validate_palette.js`.
- Đổi `--brand` toàn admin từ teal sang xanh lá (người dùng chọn màu nhấn này cho admin).
- Đếm thay đổi theo ngày bằng PHP (lấy `created_at` trong kỳ rồi gom theo ngày ở múi giờ hiển thị) thay vì `DATE(CONVERT_TZ())`: chạy được cả MySQL lẫn SQLite của test. Đủ nhanh với lượng log của một salon trong 90 ngày; nếu log lớn thì chuyển sang bảng tổng hợp theo ngày.
- Controller gửi `now` và `timezone`: trang có SSR, lời chào, ngày hôm nay và "x phút trước" phải tính giống nhau ở server và trình duyệt (trước đó bị lỗi hydration).
- Số liệu tài khoản (cũ nằm trong `DashboardController`) chuyển sang module Users.
- Sau code review (2026-12-22):
    - Bước thiết lập (`task`) chỉ hiện cho người có quyền tạo tương ứng (`services.create`, `staff.create`, `branches.create`, `team.create`), giống nút tắt; người chỉ có quyền xem không thấy bước mình không làm được (trước đó bấm vào bị 403).
    - Bước thiết lập, cảnh báo nhân viên và phân bổ theo chi nhánh luôn tính trên toàn salon, không theo bộ lọc chi nhánh; chỉ widget có `scope: 'branch'` mới đổi theo bộ lọc.
    - Chi nhánh tạm dừng không bị báo "chưa có ai làm"; trong "Nhân viên theo chi nhánh" chỉ hiện khi còn người làm ở đó. `CurrentSalon::branchOptions(activeOnly: true)` và `BranchRepository::optionsForSalon($salonId, $activeOnly)` có thêm tham số này (mặc định giữ hành vi cũ). Bộ lọc chi nhánh vẫn liệt kê cả chi nhánh tạm dừng.
    - Danh mục rỗng `''` và `NULL` gộp thành một dòng "Chưa có danh mục".
    - Thanh trong `BreakdownCard` dùng vị trí làm key, vì nhãn có thể trùng (hai salon cùng tên) và server gửi thứ tự cố định; thanh không giữ state riêng nên key theo vị trí là đủ. Đã loại phương án thêm `id` vào từng mục: phải sửa mọi widget breakdown mà không được thêm gì.

## Đã cân nhắc và loại

- Query thẳng các bảng nghiệp vụ trong `DashboardController`: vi phạm luật lõi không phụ thuộc module.
- Trang dashboard riêng trong module Salons: dashboard là route lõi, và Catalog/Staff/Audit vẫn phải đưa số liệu qua một cơ chế chung.
- Dữ liệu mẫu giả cho lịch hẹn, doanh thu: người dùng chọn số thật + chỗ chờ.
- Biểu đồ tròn cho phân bổ: thanh ngang xếp hạng dễ so sánh hơn (dataviz).
- Chạy `npx shadcn add chart`: CLI thấy `pnpm-workspace.yaml` nên đòi pnpm (máy không có). Đã cài `recharts` bằng npm và lấy `chart.tsx` từ registry shadcn (new-york-v4), chỉ sửa import `cn`.

## Thay đổi chính

- `app/Support/Dashboard/*`: `Dashboard` (registry), `DashboardWidgets`, `DashboardScope`, `DashboardContext` (kỳ, chi nhánh, múi giờ), `Widget` (hình dạng widget).
- `app/Modules/ModuleServiceProvider.php`: thuộc tính `$dashboard`. `ModulesServiceProvider` đăng ký `Dashboard` singleton.
- `app/Http/Controllers/DashboardController.php`: đọc bộ lọc, gom widget.
- `modules/{Salons,Catalog,Staff,Audit,Users}/Dashboard/*`: widget của từng module; hàm query mới trong repository của từng module.
- `resources/js/pages/dashboard.tsx`, `resources/js/components/dashboard/*`, `resources/js/types/dashboard.ts`: trang mới.
- `resources/js/components/ui/chart.tsx`: component Chart của shadcn. `package.json`: thêm `recharts`.
- `resources/css/app.css`: màu nhấn xanh lá, `--chart-1` theo `--brand`.
- `tests/Concerns/ReadsDashboard.php`, `tests/Feature/DashboardTest.php`, `modules/*/Tests/Feature/DashboardTest.php`.

## Kiểm tra

- Chạy đủ chuỗi CI trong `AGENTS.md` (kết quả ghi trong PR).
- Xem trên trình duyệt (Playwright) với `chu@demo.salon.test` và `admin@demo.salon.test`, 1440px và 390px: không lỗi console, không tràn ngang.

## Còn dở / việc tiếp theo

- Tên app ở sidebar vẫn là "Admin Base" (`APP_NAME` trong `.env`), không đổi trong nhánh này.
- Phase 3/4: thay placeholder lịch hẹn, doanh thu bằng widget thật; khi đó bộ lọc chi nhánh có thêm ý nghĩa.
- `docs/product.md` chưa nhắc dashboard; thêm nếu chủ dự án muốn.
- Từ review trước khi mở PR (không chặn merge):
    - Thêm test "module tắt thì widget biến mất" cho Staff, Audit, Salons, Users (mới chỉ có ở Catalog); test super admin chưa chọn tiệm cho Audit, Staff; super admin đã chọn tiệm; tiệm bị tắt thì dashboard không còn số của tiệm.
    - Ô chờ lịch hẹn, doanh thu kiểm `hasAnyRole(SalonRoles::ALL)`, nên super admin đã chọn tiệm không thấy; cần chốt một cách.
    - Bộ lọc chi nhánh vẫn hiện cho người không có widget nào theo chi nhánh (kỹ thuật viên).
    - `AuditLogRepository::timesSince` tạo model cho từng dòng log; có thể dùng `toBase()->pluck('created_at')`.
