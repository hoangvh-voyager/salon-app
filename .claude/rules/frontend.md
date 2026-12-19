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

## Dịch chữ

- Lấy `const { t, locale, intlLocale } = useTranslation();` ở đầu component. Không gọi `useTranslation()` ngoài component hay trong vòng lặp.
- Viết chữ thẳng trong `t('...')` để `TranslationsTest` thấy khóa: `t('Add service')`, `t(':count min', { count })`. Không ghép câu từ nhiều mảnh, vì thứ tự từ tiếng Việt khác tiếng Anh.
- Hằng số ngoài component (nhãn menu, cột bảng) giữ chữ tiếng Anh làm khóa, lúc hiển thị mới gọi `t(item.title)`; nhớ thêm khóa đó vào `vi.json`.
- Ngày giờ: `toLocaleString(intlLocale, ...)`, `Intl.RelativeTimeFormat(intlLocale)`. Tiền vẫn định dạng `vi-VN` vì luôn là VND.
- Đổi ngôn ngữ: cookie `locale` (không mã hóa), đọc bởi middleware `HandleLocale`; nút chọn ở `components/language-tabs.tsx`.
