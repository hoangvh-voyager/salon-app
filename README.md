# Salon App

Phần mềm đặt lịch và quản lý nhân viên cho tiệm spa, salon, nail. Mục tiêu và phạm vi MVP ở [`docs/product.md`](docs/product.md), kế hoạch theo phase ở [`docs/roadmap.md`](docs/roadmap.md).

Repo được tách từ [laravel-admin-base](https://github.com/hoangvh-voyager/laravel-admin-base): đăng nhập, phân quyền theo role và permission, quản lý users, giao diện sáng/tối, kiến trúc module. Phần dưới mô tả cả phần khung đó.

## Stack

| Phần             | Dùng gì                                                                 |
| ---------------- | ----------------------------------------------------------------------- |
| Backend          | Laravel 13 (PHP 8.3+)                                                   |
| Frontend         | React 19 + Inertia 3 + TypeScript, Tailwind CSS 4, shadcn/ui            |
| Đăng nhập        | Laravel Fortify: đăng nhập, quên mật khẩu, xác thực email, 2FA, passkey |
| Phân quyền       | spatie/laravel-permission 8 + Policy của Laravel                        |
| Route ở frontend | Laravel Wayfinder (gọi route/controller có kiểu, không gõ URL tay)      |
| Font             | Be Vietnam Pro (tự host qua npm, hiển thị tiếng Việt chuẩn)             |

Khung gốc là starter kit React chính thức của Laravel 13, đã thêm phần admin bên dưới.

## Có gì sẵn

- **Đăng nhập** với form 2 cột: form bên trái, bản xem trước giao diện admin bên phải. Có “ghi nhớ đăng nhập”, quên mật khẩu, passkey, 2FA.
- **Đăng ký công khai tắt mặc định** (admin tạo tài khoản ở trang Users). Bật lại bằng `ADMIN_REGISTRATION=true`.
- **3 role hệ thống**:
    - `super-admin`: qua mọi kiểm tra (`Gate::before`), quản lý cả role và các admin khác.
    - `admin`: xem, tạo, sửa, xóa users; xem role nhưng không sửa.
    - `user`: chỉ đăng nhập và dùng app, không vào trang admin.
- **Users CRUD**: tìm theo tên/email, lọc theo role, sắp xếp, phân trang, thêm/sửa/xóa, gán nhiều role, đánh dấu email đã xác thực.
- **Roles & permissions**: tạo role mới, tick permission theo module, xóa role tự tạo.
- **Nền tảng cho tiệm spa, salon** (3 module đầu của sản phẩm đặt lịch):
    - `Salons`: mỗi tiệm là một tenant, có chi nhánh và danh sách tài khoản làm trong tiệm. Super admin tạo tiệm và chọn tiệm để làm việc. Tài khoản của tiệm mang role tiệm (`salon-owner`, `salon-manager`, `receptionist`, `technician`), chỉ thấy dữ liệu tiệm mình; chủ tiệm thêm người và đổi role ở trang Team.
    - `Catalog`: dịch vụ của tiệm, có nhóm, thời gian làm và giá (VND).
    - `Staff`: hồ sơ nhân viên, chức vụ, chi nhánh và những dịch vụ mỗi người làm được.
- **Dashboard**: số users, users mới 7 ngày, email chưa xác thực, users mới nhất.
- **Settings** cho từng người: hồ sơ, mật khẩu, 2FA, passkey, giao diện sáng/tối.
- **Kiến trúc module bật/tắt được**: Users và Roles là 2 module mẫu trong `modules/`, cùng 3 module tiệm ở trên. Mỗi module tự mang route, migration, permission, menu và trang React của nó.
- **Service + Repository**: controller mỏng, luật nghiệp vụ nằm ở Service, truy vấn nằm ở Repository.
- **112 test** (PHPUnit) cho đăng nhập, phân quyền, users, roles, tiệm, dịch vụ, nhân viên và hệ thống module (2 test đăng ký tự bỏ qua khi đăng ký đang tắt).

### Các luật bảo vệ

- Chỉ super admin mới gán được role `super-admin`, và chỉ super admin sửa/xóa được super admin.
- Không ai tự đổi role của chính mình hay tự xóa mình ở trang Users, nên không tự khóa mình được.
- Không xóa được super admin cuối cùng.
- Role hệ thống không xóa được và giữ nguyên tên; role `super-admin` không sửa được.
- Frontend chỉ ẩn/hiện nút theo quyền. Mọi request vẫn được kiểm tra lại ở server (Policy + FormRequest).

## Cài đặt

Cần PHP 8.3+, Composer 2, Node 22+.

```bash
git clone <repo-của-bạn> my-project && cd my-project
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite     # hoặc đổi DB_* trong .env sang MySQL/PostgreSQL
php artisan migrate --seed
npm install
composer dev                        # chạy server, queue, log và Vite cùng lúc
```

Mở http://localhost:8000 và đăng nhập:

- Email: `admin@example.com`
- Mật khẩu: `password`

Đổi tài khoản này trong `.env` (`ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`) trước khi seed, và đổi mật khẩu ngay sau lần đăng nhập đầu trên môi trường thật. Ở môi trường `local`, seeder tạo thêm 24 user mẫu.

### Chạy bằng Docker (Laravel Sail)

Không cần cài PHP, MySQL trên máy, chỉ cần Docker (trên Windows: Docker Desktop, bật WSL integration cho distro đang dùng). `compose.yaml` dựng ba container: app (PHP 8.4), MySQL 8.4, Mailpit.

```bash
cp .env.example .env
```

Trong `.env`, đổi database và mail sang container:

```dotenv
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

Lần đầu chưa có `vendor/` thì cài Composer qua một container tạm:

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs
```

Rồi:

```bash
./vendor/bin/sail up -d                    # build image lần đầu mất vài phút
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev              # Vite, giữ cửa sổ này mở
./vendor/bin/sail artisan queue:work       # cửa sổ khác, nếu cần chạy job
```

- App: http://localhost:8000 (đổi bằng `APP_PORT` trong `.env`, nhớ đổi cả `APP_URL`).
- Mailpit (xem email gửi đi): http://localhost:8025.
- MySQL từ máy ngoài: `127.0.0.1:3306`, user `sail`, mật khẩu `password` (đổi cổng bằng `FORWARD_DB_PORT`).
- Mọi lệnh trong bảng "Lệnh hay dùng" chạy qua Sail: `sail artisan test --compact`, `sail composer ...`, `sail npm run check`. Đặt alias `alias sail='./vendor/bin/sail'` cho gọn.
- Dừng: `sail down`. Xóa cả dữ liệu MySQL: `sail down -v`.

Test vẫn chạy trên SQLite in-memory (cấu hình trong `phpunit.xml`), không đụng tới database MySQL của container. CI chạy test trên cả SQLite và MySQL.

### Dữ liệu mẫu và ngôn ngữ

Ở máy local, `php artisan migrate --seed` đã nạp sẵn 3 tiệm demo. Ở môi trường khác, hoặc muốn nạp lại sau khi xóa dữ liệu:

```bash
php artisan db:seed --class=DemoSeeder
```

| Tiệm                      | Loại      | Chi nhánh | Dịch vụ | Nhân viên | Tài khoản (mật khẩu `demo12345`)                                               |
| ------------------------- | --------- | --------- | ------- | --------- | ------------------------------------------------------------------------------ |
| Salon Mây (demo), TP.HCM  | Tóc, nail | 2         | 21      | 8         | `chu@`, `quanly@`, `letan@`, `kythuat@demo.salon.test`                         |
| Mai Nails (demo), Hà Nội  | Nail      | 1         | 11      | 4         | `chu.mai@`, `letan.mai@`, `kythuat.mai@demo.salon.test`                        |
| Lotus Spa (demo), Đà Nẵng | Spa, tóc  | 2         | 18      | 7         | `chu.lotus@`, `quanly.lotus@`, `letan.lotus@`, `kythuat.lotus@demo.salon.test` |

Mỗi tiệm có vài dòng nhật ký hoạt động mẫu. Có thêm `admin@demo.salon.test`, tài khoản admin nền tảng không thuộc tiệm nào. Đăng nhập lần lượt chủ hai tiệm để thấy tiệm này không xem được dữ liệu tiệm kia.

Viết test thì dùng factory: `Salon::factory()`, `Branch::factory()`, `Service::factory()->forSalon($id)`, `StaffMember::factory()->forSalon($id)->atBranch($branchId)`, `AuditLog::factory()->forSalon($id)->by($user)`.

Giao diện mặc định là tiếng Việt; mỗi người đổi sang tiếng Anh ở Settings > Giao diện.

### Chạy như bản thật bằng Docker

Sail ở trên là để code. Muốn chạy bản giống production (image build sẵn, hàng đợi, lịch chạy, MySQL, Mailpit) trên một máy có Docker, dùng `docker/compose.yaml`:

```bash
cp docker/.env.example docker/.env      # điền APP_KEY, mật khẩu
docker compose -f docker/compose.yaml up -d --build --wait
docker compose -f docker/compose.yaml exec app php artisan db:seed --force
```

App ở http://localhost:8080, email ở http://localhost:8026. Cách lấy `APP_KEY`, cập nhật, sao lưu và khôi phục: phần A của [`docs/deploy.md`](docs/deploy.md). Phần B của file đó là cách lên máy chủ thật có tên miền, để sau.

## Biến môi trường

| Biến                                          | Mặc định                                   | Ý nghĩa                                                                  |
| --------------------------------------------- | ------------------------------------------ | ------------------------------------------------------------------------ |
| `ADMIN_REGISTRATION`                          | `false`                                    | Bật trang đăng ký công khai                                              |
| `ADMIN_DEFAULT_ROLE`                          | `user`                                     | Role gán cho người tự đăng ký                                            |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Super Admin / admin@example.com / password | Super admin đầu tiên do seeder tạo. Production từ chối mật khẩu mặc định |
| `ADMIN_DEMO_DATA`                             | `false`                                    | Cho phép DemoSeeder chạy khi `APP_ENV=production` (chỉ staging)          |
| `MODULES_DISABLED`                            | (trống)                                    | Tắt cứng module cho server này, ví dụ `Roles,Blog`                       |
| `APP_LOCALE`                                  | `vi`                                       | Ngôn ngữ mặc định (`vi` hoặc `en`)                                       |
| `APP_DISPLAY_TIMEZONE`                        | `Asia/Ho_Chi_Minh`                         | Múi giờ hiển thị; database luôn lưu UTC                                  |

## Kiến trúc module

Mỗi tính năng lớn là một module trong thư mục `modules/`. Module có thể bật/tắt mà không phải sửa code ở chỗ khác.

```
modules/
├── statuses.json                 # module nào đang bật (lệnh artisan ghi file này)
└── Users/
    ├── module.json               # khai báo module
    ├── Providers/UsersServiceProvider.php
    ├── Policies/  Exceptions/      # module mới có thêm Models/
    ├── Repositories/
    │   ├── Contracts/UserRepository.php
    │   └── EloquentUserRepository.php
    ├── Services/UserService.php
    ├── Http/Controllers/  Http/Requests/
    ├── database/migrations/
    ├── routes/web.php
    ├── resources/js/pages/users/ # trang React của module
    └── Tests/Feature/
```

### Vì sao tự viết thay vì dùng nwidart/laravel-modules

- Gọn: khoảng 10 file trong `app/Modules`, đọc hết trong 15 phút, sửa được khi cần.
- Không phụ thuộc package bên ngoài phải chờ cập nhật mỗi lần lên Laravel mới.
- Khớp sẵn với Inertia, Wayfinder và spatie/permission (menu, permission, trang React đều lấy từ module đang bật).

Nếu sau này cần marketplace module hoặc cài module qua Composer, có thể chuyển sang nwidart vì cấu trúc thư mục gần giống.

### Khi một module tắt

- Provider, policy, migration, permission và menu của module không được nạp.
- URL của module trả về 404. Route vẫn được khai báo để Wayfinder sinh kiểu ổn định, nên frontend không lỗi build khi bật/tắt.
- Trang Roles không hiện nhóm permission của module đó.

### module.json

```json
{
    "name": "Users",
    "description": "Quản lý tài khoản",
    "priority": 10,
    "enabled": true,
    "requires": [],
    "providers": ["Modules\\Users\\Providers\\UsersServiceProvider"],
    "permissions": {
        "users": ["users.view", "users.create", "users.update", "users.delete"]
    },
    "role_permissions": {
        "admin": ["users.view", "users.create", "users.update", "users.delete"]
    },
    "navigation": [
        {
            "title": "Users",
            "route": "admin.users.index",
            "icon": "users",
            "permission": "users.view",
            "group": "Administration"
        }
    ]
}
```

| Trường             | Ý nghĩa                                                                  |
| ------------------ | ------------------------------------------------------------------------ |
| `priority`         | Thứ tự nạp và thứ tự trong menu (nhỏ trước)                              |
| `enabled`          | Trạng thái mặc định khi `statuses.json` chưa ghi gì về module            |
| `requires`         | Module cần bật trước; module này còn bật thì không tắt được module kia   |
| `providers`        | Service provider của module, chỉ nạp khi module bật                      |
| `permissions`      | Nhóm permission hiện ở trang Roles                                       |
| `role_permissions` | Permission gán sẵn cho role khi bật module hoặc khi seed                 |
| `navigation`       | Mục menu bên trái. `icon` là tên trong `moduleIcons` ở `app-sidebar.tsx` |

### Bật, tắt, xem module

```bash
php artisan module:list               # danh sách và trạng thái
php artisan module:disable Roles      # tắt, ghi vào modules/statuses.json
php artisan module:enable Roles       # bật, tạo permission của module nếu chưa có
```

`modules/statuses.json` được commit theo code, nên bật/tắt đi cùng lần deploy. Muốn tắt riêng một server mà không sửa file, đặt `MODULES_DISABLED=Roles,Blog` trong `.env`. Nếu cache config hoặc route, chạy `php artisan optimize:clear` sau khi đổi.

### Service và Repository

- **Repository** chỉ lo truy vấn dữ liệu. Mỗi module có một interface trong `Repositories/Contracts` và một bản Eloquent. Bản Eloquent kế thừa `App\Core\Repositories\EloquentRepository`, có sẵn `query`, `find`, `findOrFail`, `create`, `update`, `delete`.
- **Service** giữ luật nghiệp vụ và transaction, ví dụ `UserService` chặn tự xóa mình hay xóa super admin cuối cùng bằng `UserActionNotAllowed`.
- **Controller** chỉ nhận request, gọi Service/Repository và trả trang Inertia.
- Interface được gắn với bản Eloquent trong provider của module (`$singletons`), nên khi test hoặc đổi nguồn dữ liệu chỉ cần gắn bản khác.

```php
// modules/Users/Providers/UsersServiceProvider.php
public array $singletons = [
    UserRepository::class => EloquentUserRepository::class,
];
```

## Thêm một module mới (ví dụ Blog)

```bash
php artisan module:make Blog            # model mặc định là Blog; dùng --model=Post để đổi
php artisan module:enable Blog
php artisan migrate
npm run dev                             # rồi mở /admin/blog
```

Lệnh `module:make` tạo sẵn: `module.json`, provider, model, migration, repository (interface + Eloquent), service, controller, route, trang React danh sách và một test. Module mới tắt sẵn cho tới khi bạn bật.

Sau đó thường làm thêm:

1. Thêm cột vào migration và `#[Fillable]` của model.
2. Viết query trong repository, luật nghiệp vụ trong service.
3. Thêm route `create/store/edit/update/destroy` và trang form. Copy từ `modules/Users` là nhanh nhất.
4. Nếu cần policy, tạo trong `Policies/` và khai báo ở `$policies` của provider.
5. Thêm permission vào `module.json`, rồi chạy lại `php artisan module:enable Blog` để tạo permission mới.

Trang React của module được gọi theo dạng `Module::đường-dẫn`, ví dụ `Inertia::render('Blog::blog/index')` sẽ mở `modules/Blog/resources/js/pages/blog/index.tsx`.

Ở frontend, dùng hook `useCan()` để ẩn/hiện nút:

```tsx
const { can, hasRole } = useCan();
{
    can('blog.create') && <Button>Add post</Button>;
}
```

## Đổi giao diện cho từng dự án

- **Màu thương hiệu**: sửa 4 biến `--brand*` ở đầu `resources/css/app.css` (cả khối `:root` và `.dark`). Nút chính, link và viền focus đổi theo.
- **Logo**: thay `resources/js/components/app-logo-icon.tsx`.
- **Tên app**: `APP_NAME` trong `.env`.
- **Hình bên phải trang đăng nhập**: hàm `AdminPreview` trong `resources/js/layouts/auth/auth-split-layout.tsx`. Có thể thay bằng ảnh hoặc nội dung của dự án.

Nguyên tắc thiết kế đang dùng: giao diện gần như trung tính (xám ấm, chữ gần đen), chỉ một màu nhấn; một kiểu nút, một thang bo góc; nhãn luôn hiện phía trên ô nhập, lỗi hiện ngay dưới ô; hover có phản hồi nhỏ (nút nhích 1px, nhấn thu nhỏ nhẹ); hiệu ứng vào trang chạy một lần khi tải, không có hiệu ứng khi cuộn; tắt chuyển động khi hệ điều hành bật “giảm chuyển động”.

## Làm việc với AI agent

Cách tổ chức theo tài liệu Claude Code của Anthropic ([thư mục `.claude`](https://code.claude.com/docs/en/claude-directory), [bộ nhớ dự án](https://code.claude.com/docs/en/memory), [best practices](https://code.claude.com/docs/en/best-practices)): file luôn nạp thì ngắn, quy trình để trong skill, luật theo phần code để trong rules, luật bắt buộc thì cấu hình để công cụ tự chặn.

- `AGENTS.md`: kiến trúc, luật nhiều tiệm, quy ước, lệnh kiểm tra, cho mọi agent (Claude Code, Codex, Cursor...).
- `CLAUDE.md`: import `AGENTS.md` và thêm phần riêng của Claude Code.
- `docs/product.md`: sản phẩm, vai trò, trạng thái module.
- `docs/roadmap.md`: kế hoạch theo phase, output và tiêu chí xong.
- `docs/qa.md`: câu hỏi cần chốt và kịch bản kiểm thử tay.
- `.claude/rules/`: luật chỉ nạp khi làm với file khớp (`tenancy.md`, `tests.md`, `frontend.md`).
- `.claude/skills/`: `new-module`, `pr-context`, `pre-push-check`, `sync-base` (kéo cập nhật từ admin base, chỉ chạy bằng `/sync-base`).
- `.claude/agents/reviewer.md`: subagent review diff, ưu tiên rò dữ liệu giữa các tiệm.
- `.claude/settings.json`: lệnh được chạy không cần hỏi; chặn đọc `.env` và sửa file sinh ra; hỏi trước khi `git push`. Thiết lập riêng mỗi máy để ở `.claude/settings.local.json`.
- `.worktreeinclude`: chép `.env` vào worktree mới.
- `context/prs/`: mỗi PR một file ghi mục tiêu, quyết định và lý do, phương án đã loại. Mẫu ở `context/_template.md`.

## Lệnh hay dùng

```bash
composer dev          # server + queue + log + Vite
php artisan test      # chạy test
composer lint         # Pint (PHP)
npm run check:fix     # lint + format frontend
npm run types:check   # kiểm tra TypeScript
composer types:check  # PHPStan / Larastan
```

## Cấu trúc thêm vào so với starter kit

```
app/Core/Repositories/                  # Repository dùng chung (interface + Eloquent)
app/Modules/                            # hệ thống module: ModuleManager, lệnh artisan, stub
app/Support/Authorization.php           # role hệ thống, gom permission từ các module
app/Http/Controllers/DashboardController.php
config/admin.php                        # cấu hình admin base
config/modules.php                      # đường dẫn module, MODULES_DISABLED
database/seeders/RolesAndPermissionsSeeder.php
modules/Users/                          # module mẫu: users CRUD
modules/Roles/                          # module mẫu: roles & permissions
modules/statuses.json                   # module nào đang bật
resources/js/lib/resolve-page.ts        # tìm trang React trong core và trong module
resources/js/components/admin/          # page-header, pagination, role-badge, confirm-delete
resources/js/hooks/use-can.ts
resources/js/layouts/auth/auth-split-layout.tsx
tests/Feature/Modules/                  # test bật/tắt module, lệnh artisan
```

## Giấy phép

MIT, giống starter kit gốc của Laravel.
