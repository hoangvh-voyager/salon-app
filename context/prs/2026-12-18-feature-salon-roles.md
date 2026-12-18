# Role theo tiệm và trang Team

- **Nhánh**: `feature/salon-roles`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/2
- **Trạng thái**: chờ review, Bee chọn chỉ mở PR

## Mục tiêu

Bước đầu của tháng 1 trong lộ trình (`docs/product.md`): quyền chi tiết trong tiệm. Trước đây tài khoản của tiệm dùng role `admin`, mà `admin` có quyền `users.*` toàn hệ thống từ module Users, nên chủ tiệm xem và sửa được tài khoản của mọi tiệm. Nhánh này tách tài khoản tiệm khỏi tài khoản nền tảng và cho chủ tiệm tự quản lý người trong tiệm.

## Quyết định

- Bốn role tiệm: `salon-owner`, `salon-manager`, `receptionist`, `technician` (hằng số trong `Modules\Salons\Support\SalonRoles`). Mỗi module tự cấp quyền cho các role này trong `role_permissions` của `module.json`, nên module sau (Lịch hẹn, Khách hàng) chỉ cần thêm dòng của mình.
- `admin` không còn quyền nghiệp vụ của tiệm (`branches.*`, `services.*`, `staff.*`); nó là nhân viên nền tảng. Danh sách thêm người vào tiệm ở trang Salons bỏ qua `super-admin` và `admin`, và FormRequest chặn nếu gửi lên.
- Quyền mới `team.*` trong module Salons. Chủ tiệm có đủ; quản lý chỉ xem. Lễ tân và kỹ thuật viên không vào trang Team.
- Trang Team (`admin.team.*`) nằm trong module Salons vì nó dựa trên `salon_user`; dùng `App\Models\User` của core, không đụng module Users.
- Chủ tiệm tạo tài khoản kèm mật khẩu và role; email coi như đã xác minh để người mới đăng nhập được ngay.
- Xóa khỏi đội ngũ là xóa tài khoản: một tài khoản chỉ thuộc một tiệm, rời tiệm thì không còn việc gì để làm. Hồ sơ `StaffMember` không gắn với tài khoản nên không bị ảnh hưởng.
- Chặn: không đổi role của chính mình, không tự xóa mình, không hạ hoặc xóa chủ tiệm cuối cùng, không sửa hay xóa người của tiệm khác hoặc tài khoản nền tảng lỡ được gắn vào tiệm (403).
- Chỉ role tiệm được cấp từ trang Team (`Rule::in(SalonRoles::ALL)`), không cấp được `admin`, `super-admin`, `user`.

## Đã cân nhắc và loại

- Policy cho `User` trong module Salons: `User` đã có `UserPolicy` của module Users, một model chỉ có một policy. Dùng `TeamService::canManage()` thay thế.
- Role tiệm riêng cho từng tiệm (spatie teams): phức tạp hơn nhiều so với nhu cầu hiện tại; dùng role chung, phạm vi tiệm đã do `salon_user` và `CurrentSalon` lo.
- Audit log trong cùng PR: tách PR riêng để dễ review. Làm trong nhà thay vì thêm package `spatie/laravel-activitylog`, trừ khi Bee muốn dùng package.

## Thay đổi chính

- `modules/Salons`: `Support/SalonRoles.php`, `TeamController`, `TeamService`, hai FormRequest, hàm mới trong `SalonRepository`, trang `team/index.tsx`, `team/form.tsx`, `lib/salon-roles.ts`, route, permission `team.*`, mục menu Team.
- `module.json` của Salons, Catalog, Staff: `role_permissions` chuyển từ `admin` sang các role tiệm.
- `StoreSalonRequest`: chặn tài khoản nền tảng. `memberOptions()` bỏ `admin`.
- `app-sidebar.tsx`: icon `users-round`.
- Test: `TeamManagementTest` mới; test của Salons, Catalog, Staff dùng `salon-owner` thay cho `admin`.
- `AGENTS.md`, `.claude/rules/tests.md`, skill `new-module`, `docs/product.md`: cập nhật theo role mới.

## Triển khai

Sau khi merge, chạy lại `php artisan db:seed --class=RolesAndPermissionsSeeder` để tạo role tiệm và gỡ quyền tiệm khỏi `admin`. Tài khoản tiệm đang mang `admin` cần đổi sang `salon-owner` (ở trang Users) rồi bỏ `admin`.

## Kiểm tra

- Prettier (cấu hình như oxfmt) cho TSX, JSON, Markdown.
- CI chạy tay trên nhánh: lần đầu đỏ 2 test cũ đếm 3 role và menu thiếu mục Team (đúng như thay đổi), đã sửa kỳ vọng; lần hai (run 50260040597) cả 4 job xanh, 130 test.

## Còn dở / việc tiếp theo

- Audit log (PR sau).
- Lễ tân và kỹ thuật viên chưa có trang riêng; quyền của họ sẽ rộng hơn khi có Lịch hẹn và Khách hàng.
- Dịch giao diện sang tiếng Việt.
