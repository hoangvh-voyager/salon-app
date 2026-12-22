# Ma trận phân quyền

Tài liệu đối chiếu: ai được làm gì trong Salon App. Nguồn sự thật là `role_permissions` trong `modules/*/module.json`, `app/Support/Authorization.php` và các Policy. Khi đổi một trong các chỗ đó, cập nhật lại file này.

## Hai lớp kiểm tra

Mỗi thao tác phải qua cả hai lớp:

1. **Permission**: role của tài khoản có permission đó không (spatie/laravel-permission, kiểm tra trong Policy).
2. **Tiệm hiện tại**: bản ghi có thuộc tiệm đang làm việc không (`$model->salon_id === CurrentSalon::id()`). Chưa có tiệm hiện tại thì trang hiện trạng thái trống hoặc trả 404.

Có permission mà không có tiệm hiện tại thì vẫn không thấy dữ liệu tiệm. Đây là lý do super admin phải chọn tiệm trước (xem phần Super admin).

## Role

| Role            | Loại     | Thuộc tiệm                   | Ghi chú                                                             |
| --------------- | -------- | ---------------------------- | ------------------------------------------------------------------- |
| `super-admin`   | Nền tảng | Không                        | Qua mọi permission nhờ `Gate::before`. Chọn tiệm để làm việc.       |
| `admin`         | Nền tảng | Không                        | Quản lý tài khoản, xem role. Không có quyền nghiệp vụ của tiệm.     |
| `user`          | Hệ thống | Không                        | Không có permission nào. Chỉ vào được dashboard và cài đặt cá nhân. |
| `salon-owner`   | Tiệm     | Đúng một tiệm (`salon_user`) | Chủ tiệm: toàn quyền trong tiệm của mình.                           |
| `salon-manager` | Tiệm     | Đúng một tiệm                | Quản lý: dịch vụ và nhân viên; chỉ xem chi nhánh, đội ngũ.          |
| `receptionist`  | Tiệm     | Đúng một tiệm                | Lễ tân: chỉ xem dịch vụ và nhân viên.                               |
| `technician`    | Tiệm     | Đúng một tiệm                | Kỹ thuật viên: chỉ xem dịch vụ.                                     |

Role tiệm khai báo trong `Modules\Salons\Support\SalonRoles`. Role hệ thống (`super-admin`, `admin`, `user`) không xóa được; `super-admin` không sửa được.

## Ma trận

Ký hiệu: ✅ có, — không có, 👁 chỉ xem. **SA** = super admin (luôn ✅ nhờ `Gate::before`, nên không ghi cột riêng ngoài bảng tóm tắt).

### Nền tảng (nhóm menu Administration, Platform)

| Permission                                     | admin | salon-owner | salon-manager | receptionist | technician |
| ---------------------------------------------- | :---: | :---------: | :-----------: | :----------: | :--------: |
| `users.view` / `create` / `update` / `delete`  |  ✅   |      —      |       —       |      —       |     —      |
| `roles.view`                                   |  ✅   |      —      |       —       |      —       |     —      |
| `roles.create` / `update` / `delete`           |   —   |      —      |       —       |      —       |     —      |
| `salons.view` / `create` / `update` / `delete` |   —   |      —      |       —       |      —       |     —      |

### Tiệm (nhóm menu Salon)

| Permission                              | admin | salon-owner | salon-manager | receptionist | technician |
| --------------------------------------- | :---: | :---------: | :-----------: | :----------: | :--------: |
| `branches.view`                         |   —   |     ✅      |      ✅       |      —       |     —      |
| `branches.create` / `update` / `delete` |   —   |     ✅      |       —       |      —       |     —      |
| `team.view`                             |   —   |     ✅      |      ✅       |      —       |     —      |
| `team.create` / `update` / `delete`     |   —   |     ✅      |       —       |      —       |     —      |
| `services.view`                         |   —   |     ✅      |      ✅       |      ✅      |     ✅     |
| `services.create` / `update` / `delete` |   —   |     ✅      |      ✅       |      —       |     —      |
| `staff.view`                            |   —   |     ✅      |      ✅       |      ✅      |     —      |
| `staff.create` / `update` / `delete`    |   —   |     ✅      |      ✅       |      —       |     —      |
| `audit.view`                            |   —   |     ✅      |       —       |      —       |     —      |

### Tóm tắt theo menu

| Menu (module)        | SA  | admin | salon-owner | salon-manager | receptionist | technician |
| -------------------- | :-: | :---: | :---------: | :-----------: | :----------: | :--------: |
| Users (Users)        | ✅  |  ✅   |      —      |       —       |      —       |     —      |
| Roles (Roles)        | ✅  |   👁   |      —      |       —       |      —       |     —      |
| Salons (Salons)      | ✅  |   —   |      —      |       —       |      —       |     —      |
| Branches (Salons)    | ✅* |   —   |     ✅      |       👁       |      —       |     —      |
| Team (Salons)        | ✅* |   —   |     ✅      |       👁       |      —       |     —      |
| Services (Catalog)   | ✅* |   —   |     ✅      |      ✅       |      👁       |     👁      |
| Staff (Staff)        | ✅* |   —   |     ✅      |      ✅       |      👁       |     —      |
| Activity log (Audit) | ✅* |   —   |      👁      |       —       |      —       |     —      |

\* Chỉ có dữ liệu sau khi super admin chọn tiệm để làm việc.

Menu chỉ hiện khi module đang bật và tài khoản có permission `*.view` của menu đó (`navigation` trong `module.json`).

## Luật thêm ngoài permission

Những luật này nằm trong Policy hoặc Service, không đổi được qua trang Roles:

- **Users** (`UserPolicy`): chỉ super admin sửa hoặc xóa được tài khoản super admin. Không ai tự xóa tài khoản của mình.
- **Roles** (`RolePolicy`): role `super-admin` không sửa được. Ba role hệ thống không xóa được.
- **Salons** (`SalonPolicy::select`): chỉ super admin được "Làm việc ở salon này", và chỉ với tiệm đang bật. Tài khoản tiệm luôn ở tiệm của mình.
- **Branches, Services, Staff** (`BranchPolicy`, `ServicePolicy`, `StaffMemberPolicy`): sửa, xóa chỉ khi bản ghi thuộc tiệm hiện tại. FormRequest kiểm tra chi nhánh, dịch vụ được chọn cũng thuộc tiệm hiện tại.
- **Team** (`TeamService::canManage`): chỉ quản lý được thành viên của tiệm hiện tại, và không đụng được tài khoản `super-admin` hay `admin`. Role gán cho thành viên phải là một role tiệm (`SalonRoles::ALL`).
- **Activity log**: chỉ hiện nhật ký của tiệm hiện tại.

## Super admin và tiệm hiện tại

Tiệm hiện tại (`SessionCurrentSalon::id()`) được xác định như sau:

1. Tài khoản thuộc một tiệm: tiệm đó.
2. Super admin: tiệm đã chọn ở trang Salons, lưu trong session `salons.current`.
3. Không có cả hai: `null`, các trang tiệm hiện "Bạn chưa làm việc ở salon nào".

Tiệm đang tắt (`is_active = false`) không bao giờ là tiệm hiện tại, kể cả với người của tiệm và super admin đã chọn nó trước khi tắt. Bật lại tiệm thì mọi người làm việc tiếp như cũ.

Muốn xem dữ liệu một tiệm: vào **Salon**, chọn **Làm việc ở salon này** ở tiệm đó. Tiệm đó có nhãn **Đang làm việc ở đây**. Lựa chọn mất khi đăng xuất hoặc hết session.

`admin` không chọn tiệm được và không có quyền nghiệp vụ tiệm, nên không xem được dữ liệu tiệm.

## Đổi quyền

- **Mặc định** nằm trong `role_permissions` của từng `module.json`. Module mới cấp quyền cho role tiệm ở đó, không sửa `Authorization.php`.
- **Trang Roles** (super admin) đổi được permission của role trong database. Lưu ý: chạy lại `RolesAndPermissionsSeeder` (kể cả qua `db:seed`, `migrate --seed`) sẽ đưa các role về mặc định trong `module.json`, xóa thay đổi làm trên trang Roles.
- Tắt một module thì permission và menu của module đó biến mất khỏi mọi role.
