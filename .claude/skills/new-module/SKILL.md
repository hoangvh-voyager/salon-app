---
name: new-module
description: Tạo một module mới trong modules/ (model, migration, repository, service, controller, route, trang React, test) và hoàn thiện nó theo kiến trúc của repo. Dùng khi được yêu cầu thêm một tính năng hoặc module mới.
---

# Tạo module mới

0. Đọc `docs/product.md` (module này nằm ở đâu trong lộ trình) và `.claude/rules/tenancy.md`. Module nghiệp vụ nào cũng thuộc về một tiệm.
1. Hỏi hoặc suy ra tên module (StudlyCase, số nhiều nếu là danh sách, ví dụ `Invoices`) và model chính (số ít, ví dụ `Invoice`).
2. Tạo khung:

    ```bash
    php artisan module:make Invoices --model=Invoice
    php artisan module:enable Invoices
    ```

3. Hoàn thiện theo thứ tự, mỗi bước theo mẫu ở `modules/Catalog` (module nghiệp vụ theo tiệm):
    - `module.json`: `"requires": ["Salons"]` (thêm module khác nếu dùng contract của nó).
    - Migration: cột `salon_id` + các cột nghiệp vụ, unique theo tiệm. Model: `#[Fillable([...])]`, casts, quan hệ.
    - `module.json`: permissions (`invoices.view/create/update/delete`), `role_permissions` cho các role tiệm (`salon-owner`, `salon-manager`, và `receptionist`, `technician` nếu họ cần xem), không cấp cho `admin`, mục `navigation` (icon có trong `moduleIcons` của `app-sidebar.tsx`, thiếu thì thêm).
    - Repository contract + bản Eloquent: chỉ query (tìm kiếm, lọc, sắp xếp, phân trang).
    - Service: luật nghiệp vụ, transaction, exception riêng trong `Exceptions/`.
    - Policy trong `Policies/`, khai báo ở `$policies` của provider.
    - FormRequest cho store/update.
    - Controller mỏng: `Gate::authorize`, gọi service/repository, `Inertia::render('Invoices::invoices/index')`.
    - Route resource trong `routes/web.php` của module.
    - Trang React `index.tsx` và `form.tsx` trong `resources/js/pages/invoices/`, copy cấu trúc từ `modules/Catalog/resources/js/pages/services/`.
    - Test feature: quyền (super admin, admin, member, khách), CRUD, luật nghiệp vụ, tiệm khác không chạm được, và module tắt thì 404.
4. Chạy `php artisan migrate`, `php artisan module:enable Invoices` (để tạo permission mới), rồi skill `pre-push-check`.
5. Ghi quyết định chính vào file context của nhánh (skill `pr-context`) và cập nhật bảng "Trạng thái module" trong `docs/product.md`.

Không sửa `app-sidebar.tsx` hay `Authorization.php` để thêm menu/permission cứng; mọi thứ đi qua `module.json`.
