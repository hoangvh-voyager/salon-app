---
name: sync-base
description: Kéo cập nhật từ repo gốc hoangvh-voyager/laravel-admin-base (phần lõi, module Users, Roles, cấu hình CI) về Salon App qua một nhánh riêng. Chỉ chạy khi người dùng gõ /sync-base.
disable-model-invocation: true
---

# Kéo cập nhật từ admin base

Salon App được tách từ `laravel-admin-base`. Phần lõi được sửa ở repo gốc rồi kéo về đây, để hai repo không lệch nhau.

1. Kiểm tra cây làm việc sạch (`git status`). Không sạch thì dừng và hỏi.
2. Thêm remote nếu chưa có: `git remote add base https://github.com/hoangvh-voyager/laravel-admin-base`, rồi `git fetch base main`.
3. Xem có gì mới: `git log --oneline main..base/main`. Không có gì thì báo và dừng.
4. Tạo nhánh `chore/sync-base-YYYY-MM-DD` từ `main`, rồi `git merge base/main`.
5. Xung đột thường gặp và cách giữ:
    - `modules/statuses.json`, `tests/Feature/Modules/ModuleSystemTest.php`, `README.md`, `AGENTS.md`, `CLAUDE.md`, `.claude/`: giữ phần của Salon App, thêm phần mới của base nếu hợp.
    - `resources/js/components/app-sidebar.tsx`: giữ cả icon của hai bên trong `moduleIcons`.
    - `app/`, `modules/Users`, `modules/Roles`: lấy bản của base, trừ khi Salon App đã cố ý sửa (tìm trong `context/prs/`).
6. Chạy skill `pre-push-check`, ghi context bằng skill `pr-context` (commit nào được kéo về, xung đột đã xử lý thế nào), rồi đẩy nhánh. Không đẩy thẳng vào `main`.
