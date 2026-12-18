---
paths:
    - 'modules/**/*.php'
---

# Dữ liệu theo tiệm

Áp dụng cho mọi module nghiệp vụ (trừ `Users`, `Roles` là phần lõi dùng chung).

- Model nghiệp vụ mới có `salon_id`. Migration: `$table->foreignId('salon_id')->constrained()->cascadeOnDelete();`, unique theo (`salon_id`, cột tên).
- Lấy tiệm hiện tại bằng cách inject `Modules\Salons\Contracts\CurrentSalon`. Không `use Modules\Salons\Models\...` hay service của Salons từ module khác.
- Repository: mọi hàm đọc danh sách nhận `int $salonId` và lọc `where('salon_id', $salonId)`. Không có hàm "lấy tất cả" dùng cho trang của tiệm.
- Controller: `abort_if($salon->id() === null, 404)` trước khi tạo hoặc liệt kê; gán `salon_id` ở server, không nhận từ request.
- Policy: `view/update/delete` kiểm tra `$model->salon_id === $this->salon->id()` cùng với permission.
- FormRequest: id tham chiếu (chi nhánh, dịch vụ, nhân viên...) phải được kiểm tra là thuộc tiệm hiện tại, qua contract của module sở hữu (ví dụ `CurrentSalon::hasBranch`, `ServiceDirectory::allBelongToSalon`).
- Unique trong FormRequest phải giới hạn theo tiệm: `Rule::unique('services')->where('salon_id', $salonId)`.
- Tiền là số nguyên VND, không dùng `float` hay `decimal` có phần lẻ.

Mẫu đầy đủ: `modules/Catalog` (đơn giản) và `modules/Staff` (có chi nhánh và dịch vụ liên quan).
