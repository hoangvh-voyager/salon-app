# CLAUDE.md

@AGENTS.md

## Riêng cho Claude Code

- Luật theo phần code trong `.claude/rules/`, tự nạp khi đọc hoặc sửa file khớp `paths`:
    - `tenancy.md`: dữ liệu theo tiệm, cho `modules/**/*.php`.
    - `tests.md`: các ca test bắt buộc, cho file test.
    - `frontend.md`: Wayfinder, component, giao diện điện thoại, cho file TS/TSX.
- Skill trong `.claude/skills/`:
    - `new-module`: tạo và hoàn thiện một module nghiệp vụ theo tiệm.
    - `pr-context`: tạo hoặc cập nhật file context của nhánh hiện tại.
    - `pre-push-check`: chạy toàn bộ kiểm tra như CI và sửa lỗi trước khi đẩy.
    - `sync-base`: kéo cập nhật từ `laravel-admin-base`. Chỉ chạy khi người dùng gõ `/sync-base`.
- Subagent `reviewer` trong `.claude/agents/`: review diff, ưu tiên rò dữ liệu giữa các tiệm. Gọi trước khi mở PR.
- `.claude/settings.json` chặn cứng (không phụ thuộc vào việc Claude nhớ luật): đọc `.env`, sửa file Wayfinder sinh ra, `vendor/`, `node_modules/`, `public/build/`; hỏi trước khi `git push`. Thiết lập riêng của từng máy để ở `.claude/settings.local.json` (đã gitignore).
- `.worktreeinclude` chép `.env` vào worktree mới khi chạy song song nhiều phiên.
- Ghi chú riêng của từng người để ở `CLAUDE.local.md` (đã gitignore).
- Luật nào Claude quên lần thứ hai thì thêm vào đây hoặc `.claude/rules/`; luật không được có ngoại lệ thì chuyển thành deny rule hoặc hook trong `settings.json`.
