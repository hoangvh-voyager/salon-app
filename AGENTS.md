# AGENTS.md

Hướng dẫn cho AI agent (Claude Code, Codex, Cursor...) làm việc trong repo này. Người đọc README để cài đặt; agent đọc file này để biết làm việc thế nào. Giữ file ngắn (dưới 200 dòng): quy trình nhiều bước để trong skill, luật chỉ cho một phần code để trong `.claude/rules/`.

## Dự án

Salon App: phần mềm đặt lịch và quản lý nhân viên cho tiệm spa, salon, nail ở Việt Nam (tiệm 1 đến 3 chi nhánh, 3 đến 20 nhân viên). Mục tiêu sản phẩm và trạng thái module ở `docs/product.md`, kế hoạch theo phase ở `docs/roadmap.md`, câu hỏi còn mở ở `docs/qa.md`; đọc cả ba trước khi thêm module nghiệp vụ mới. Câu hỏi nào của phase đang làm chưa có trả lời thì làm theo gợi ý mặc định trong `qa.md` và ghi rõ trong PR.

Stack: Laravel 13 (PHP 8.3+), React 19 + Inertia 3 + TypeScript, Tailwind 4, shadcn/ui, Fortify, spatie/laravel-permission, Wayfinder. Mỗi tính năng là một module bật/tắt được trong `modules/`. Repo được tách từ `hoangvh-voyager/laravel-admin-base`; phần lõi (`app/`, module Users, Roles) nên giữ gần bản gốc để kéo cập nhật về được (skill `sync-base`).

## Lệnh

| Việc                          | Lệnh                                         |
| ----------------------------- | -------------------------------------------- |
| Chạy dev                      | `composer dev`                               |
| Test PHP                      | `php artisan test --compact`                 |
| Test một file / một module    | `php artisan test --compact modules/Users`   |
| Format PHP                    | `vendor/bin/pint`                            |
| PHPStan (level 7)             | `vendor/bin/phpstan analyse`                 |
| Lint + format frontend        | `npm run check:fix`                          |
| Kiểm tra TypeScript           | `npm run types:check`                        |
| Build frontend                | `npm run build`                              |
| Sinh lại route/action cho TS  | `php artisan wayfinder:generate --with-form` |
| Xem module                    | `php artisan module:list`                    |
| Nạp dữ liệu mẫu (3 tiệm demo) | `php artisan db:seed --class=DemoSeeder`     |
| Tạo module                    | `php artisan module:make Blog`               |

Wayfinder đọc schema database để sinh kiểu, nên chạy `php artisan migrate` trước khi build hoặc `types:check`.

## Kiến trúc

```
app/Core/Repositories/      Repository dùng chung (interface + EloquentRepository)
app/Modules/                Hệ thống module: ModuleManager, lệnh module:*, stub cho module:make
app/Support/Authorization   Role hệ thống, gom permission từ các module đang bật
modules/{Name}/             Một module (xem bên dưới)
modules/statuses.json       Module nào đang bật, do module:enable/disable ghi
resources/js/pages/         Trang React của phần lõi (auth, settings, dashboard)
resources/js/lib/resolve-page.ts  Tìm trang trong lõi và trong module
context/                    Ghi chép cho từng PR (xem "Context cho mỗi PR")
docs/product.md             Mục tiêu sản phẩm, vai trò, trạng thái từng module
docs/permissions.md         Ma trận phân quyền: role nào được làm gì
docs/roadmap.md             Kế hoạch theo phase: output, tiêu chí xong, ước lượng
docs/qa.md                  Câu hỏi cần chủ dự án chốt, kịch bản kiểm thử tay theo phase
```

Một module:

```
modules/Blog/
├── module.json                         # khai báo: providers, permissions, role_permissions, navigation, requires
├── Providers/BlogServiceProvider.php   # kế thừa App\Modules\ModuleServiceProvider
├── Models/  Policies/  Exceptions/
├── Repositories/Contracts/PostRepository.php
├── Repositories/EloquentPostRepository.php
├── Services/PostService.php
├── Http/Controllers/  Http/Requests/
├── database/migrations/
├── routes/web.php
├── resources/js/pages/blog/            # trang React
└── Tests/Feature/
```

Luật của hệ thống module:

- Module tắt: provider, policy, migration, permission, menu không được nạp; URL trả 404 qua middleware `module:{Name}`. Route vẫn được khai báo để Wayfinder sinh kiểu ổn định.
- Trang Inertia của module đặt tên `Module::đường-dẫn`, ví dụ `Inertia::render('Blog::blog/index')` mở `modules/Blog/resources/js/pages/blog/index.tsx`.
- Permission và menu khai báo trong `module.json`, không thêm cứng vào `app-sidebar.tsx` hay `Authorization.php`. Icon menu mới thì thêm vào `moduleIcons` trong `resources/js/components/app-sidebar.tsx`.
- Module không gọi thẳng class của module khác. Nếu cần, khai báo `requires` và dùng interface (contract) của module kia.
- Phần lõi (`app/`, `resources/js/pages/`) không phụ thuộc vào module nào.

## Nhiều tiệm (tenant)

Mỗi tiệm (`Salon`) là một tenant. Đây là luật quan trọng nhất của sản phẩm: dữ liệu tiệm này không bao giờ lộ sang tiệm khác.

- Bảng nghiệp vụ có cột `salon_id` (khóa ngoại tới `salons`, `cascadeOnDelete`). Tên duy nhất thì unique theo cặp (`salon_id`, `name`).
- Module khác lấy tiệm hiện tại qua contract `Modules\Salons\Contracts\CurrentSalon` (`id()`, `branchOptions()`, `hasBranch()`), không dùng class trong module Salons. Khai báo `"requires": ["Salons"]` trong `module.json`.
- Repository nhận `salonId` và luôn lọc theo nó; controller truyền `$salon->id()`, trả 404 khi người dùng chưa có tiệm.
- Policy kiểm tra cả permission lẫn `$model->salon_id === $salon->id()`. FormRequest kiểm tra id liên quan (chi nhánh, dịch vụ, nhân viên) thuộc tiệm hiện tại.
- Tài khoản của tiệm mang role tiệm (`salon-owner`, `salon-manager`, `receptionist`, `technician`, xem `Modules\Salons\Support\SalonRoles`) và thuộc đúng một tiệm qua bảng `salon_user`. Module mới cấp quyền cho các role này trong `role_permissions` của `module.json`.
- `super-admin` và `admin` là tài khoản nền tảng: không thuộc tiệm nào, không được cấp quyền nghiệp vụ của tiệm. Super admin chọn tiệm ở trang Salons (lưu trong session).
- Test mỗi module có ít nhất một ca "tiệm khác không xem, sửa, xóa được".

Từ vựng: tiệm = `Salon`, chi nhánh = `Branch`, dịch vụ = `Service`, nhân viên = `StaffMember` (hồ sơ làm việc, khác với tài khoản đăng nhập `User`).

## Quy ước code

- **Controller mỏng**: nhận request, `Gate::authorize(...)`, gọi Service/Repository, trả `Inertia::render`. Không viết query hay luật nghiệp vụ trong controller.
- **Repository** chỉ truy vấn. Interface trong `Repositories/Contracts`, bản Eloquent kế thừa `App\Core\Repositories\EloquentRepository` (`protected string $model`). Gắn interface với bản Eloquent trong `$singletons` của provider module.
- **Service** giữ luật nghiệp vụ và `DB::transaction`. Vi phạm luật thì ném exception riêng của module (xem `modules/Users/Exceptions/UserActionNotAllowed.php`), controller bắt và trả toast lỗi hoặc 403.
- **Phân quyền** kiểm tra ở server bằng Policy + FormRequest. `useCan()` ở frontend chỉ để ẩn/hiện nút.
- **Validation** đặt trong FormRequest của module.
- **Frontend** gọi route qua Wayfinder (`@/actions/...`, `@/routes/...`), không gõ URL tay. Dùng component trong `resources/js/components/admin/` và `components/ui/`.
- PHP theo Pint (preset Laravel); TS theo `vp check`. Code, tên biến, comment viết tiếng Anh; README và tài liệu cho người viết tiếng Việt.
- PHPStan level 7 phải sạch. Không thêm `@phpstan-ignore` hay baseline để cho qua.

## Ngôn ngữ

Giao diện tiếng Việt là mặc định, tiếng Anh vẫn giữ. Chi tiết ở `.claude/rules/frontend.md`.

- Mọi chữ người dùng thấy đều qua hàm dịch: `t('Save')` ở frontend (`useTranslation()` từ `@/lib/i18n`), `__('Service created.')` ở PHP. Khóa là câu tiếng Anh, tham số viết `:name`.
- Thêm khóa mới thì thêm bản dịch vào `lang/vi.json` (phần lõi) hoặc `modules/{Name}/lang/vi.json` (module). `tests/Feature/TranslationsTest.php` báo khóa thiếu.
- Chữ đến từ biến (tên role, nhãn trường trong nhật ký) thì test không tự thấy: tự thêm khóa đó vào `vi.json`. Nhãn menu trong `module.json` thì test có kiểm tra.
- Giờ lưu UTC, hiển thị theo `APP_DISPLAY_TIMEZONE`; ngày giờ và số ở frontend định dạng bằng `intlLocale` của `useTranslation()`.

## Dữ liệu mẫu

`php artisan db:seed --class=DemoSeeder` tạo 3 tiệm demo (`DemoSeeder::SALONS`) rồi gọi `Modules\{Name}\Seeders\DemoSeeder` của từng module đang bật, theo `priority`. Ở môi trường `local`, `php artisan migrate --seed` gọi luôn DemoSeeder.

- Module mới muốn có dữ liệu mẫu thì thêm class đó: duyệt `DemoSeeder::SALONS`, lấy id bằng `DemoSeeder::salonId($key)`, để dữ liệu của mình theo cùng khóa (`may`, `mai`, `lotus`). Chạy lại không được tạo trùng (`firstOrCreate`).
- Seeder không dùng Faker: `docs/deploy.md` chạy DemoSeeder trên staging, nơi không cài gói dev.
- Model nghiệp vụ mới có factory trong `modules/{Name}/Factories/`, gắn bằng `#[UseFactory]` và `HasFactory`. Factory của module khác Salons nhận tiệm qua `forSalon($salonId)`, không gọi `Salon::factory()`.

## File không được sửa tay

- `resources/js/actions/`, `resources/js/routes/`, `resources/js/wayfinder/`: Wayfinder sinh ra, đã gitignore.
- `resources/js/components/ui/`: component shadcn; chỉ sửa khi thật sự cần đổi giao diện gốc.
- `vendor/`, `node_modules/`, `public/build/`.
- `.env`: không đọc, không in, không commit. Cấu hình mẫu để ở `.env.example`.

## Test

- Mỗi module có test trong `modules/{Name}/Tests/Feature` (namespace `Modules\{Name}\Tests\Feature`), chạy cùng `php artisan test`.
- Dùng trait `Tests\Concerns\CreatesUsersWithRoles` (`seedRoles()`, `superAdmin()`, `admin()`, `member()`).
- Test thay đổi trạng thái module thì dùng `ModuleManager` trỏ tới file statuses tạm, không ghi vào `modules/statuses.json` thật (xem `tests/Feature/Modules/ModuleSystemTest.php`).
- Không bỏ qua, tắt hay xóa test để CI xanh.

## Trước khi đẩy code

Chạy đúng thứ tự như CI:

```bash
php artisan migrate
npm run build
vendor/bin/pint --test
npm run check
npm run types:check
vendor/bin/phpstan analyse
php artisan test --compact
```

CI (`.github/workflows/ci.yml`) chạy trên push vào `main` và mọi pull request; test chạy trên PHP 8.3, 8.4, 8.5.

## Context cho mỗi PR

Mỗi PR có một file ghi chép trong `context/prs/`, để agent sau (hoặc người review) biết vì sao code như vậy mà không phải đọc lại cả lịch sử chat.

1. Khi bắt đầu một nhánh, tạo `context/prs/YYYY-MM-DD-<tên-nhánh>.md` từ `context/_template.md` (thay `/` trong tên nhánh bằng `-`).
2. Trong lúc làm, ghi: mục tiêu, quyết định và lý do, phương án đã loại, việc còn dở.
3. Khi mở PR, điền link PR vào file và để file đi cùng PR.
4. Trước khi sửa một phần code, tìm trong `context/prs/` xem phần đó từng được quyết định thế nào (`grep -ril "<từ khóa>" context/`).

Không ghi mật khẩu, token, dữ liệu khách hàng hay nội dung `.env` vào context.

## Git

- Nhánh: `feature/...`, `fix/...`, `chore/...`. Không đẩy thẳng vào `main`.
- Commit message tiếng Anh, câu mệnh lệnh, dòng đầu dưới 72 ký tự.
- Mô tả PR mở đầu bằng "Before:" và "After:", rồi phần "How", và link tới file context của PR.
