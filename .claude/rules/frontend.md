---
paths:
    - 'resources/js/**/*.{ts,tsx}'
    - 'modules/*/resources/js/**/*.{ts,tsx}'
---

# Frontend

- Gọi route qua Wayfinder (`@/routes/admin/...`, `@/actions/Modules/...`), không gõ URL tay. Thiếu file sinh ra thì chạy `php artisan wayfinder:generate --with-form`, không tự viết.
- Dùng component có sẵn trong `resources/js/components/admin/` và `components/ui/` trước khi viết mới.
- Trang của module nằm ở `modules/{Name}/resources/js/pages/...`, render bằng tên `Name::đường-dẫn`.
- Trang phải dùng được trên điện thoại (lễ tân, kỹ thuật viên dùng điện thoại nhiều): bảng có cách xem gọn trên màn hình nhỏ, nút đủ lớn để bấm.
- Hiển thị tiền bằng `Intl.NumberFormat('vi-VN')` từ số nguyên VND.
- `useCan()` chỉ để ẩn, hiện nút; server vẫn kiểm tra quyền.
