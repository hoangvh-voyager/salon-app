# Sắp xếp thư mục làm việc với AI cho Salon App

- **Nhánh**: `chore/ai-workspace`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/1
- **Trạng thái**: chờ review

## Mục tiêu

Repo `salon-app` được tách từ `laravel-admin-base` kèm 3 module Salons, Catalog, Staff. Cập nhật các file cho AI agent để agent hiểu đây là sản phẩm nhiều tiệm, lưu được context và làm việc hiệu quả, theo tài liệu Claude Code chính thức.

## Quyết định

- Giữ `AGENTS.md` là nguồn chính, `CLAUDE.md` import nó: tài liệu Anthropic nói `CLAUDE.md` có `@AGENTS.md` dùng được cho mọi phiên, kể cả phiên không đọc thẳng `AGENTS.md`; agent khác (Codex, Cursor) vẫn đọc `AGENTS.md`.
- Giữ `AGENTS.md` dưới 200 dòng (khuyến nghị của tài liệu memory): thêm phần "Nhiều tiệm" ngắn, chi tiết để trong `.claude/rules/tenancy.md` với `paths: modules/**/*.php` để chỉ nạp khi cần.
- Thêm `docs/product.md` cho phần mà code không nói được: khách hàng, vai trò, trạng thái module, lộ trình (best practices: "tell Claude what it can't see").
- Chuyển các luật không có ngoại lệ (không đọc `.env`, không sửa file Wayfinder sinh ra, `vendor/`, `node_modules/`, `public/build/`) thành deny rule trong `.claude/settings.json`; `git push` chuyển sang `ask`. Tài liệu: CLAUDE.md là hướng dẫn, deny rule mới được thực thi chắc chắn.
- Skill `sync-base` có `disable-model-invocation: true` vì nó merge và đẩy nhánh; chỉ chạy khi người dùng gõ `/sync-base`.
- Thêm `.worktreeinclude` với `.env` để worktree mới chạy được ngay.
- Reviewer ưu tiên rò dữ liệu giữa các tiệm, vì đây là lỗi nặng nhất của sản phẩm nhiều tenant.

## Đã cân nhắc và loại

- Hook PostToolUse chạy Pint/oxfmt sau mỗi lần sửa: cần `jq` và vendor trên máy, dễ làm chậm; CI và skill `pre-push-check` đã lo.
- Hook Stop chạy toàn bộ test: chậm với 110 test và cần database; để CI kiểm tra.
- Chặn sửa `modules/statuses.json` bằng deny rule: có lúc sửa tay là hợp lý, nên để làm hướng dẫn.
- `.mcp.json`: chưa có máy chủ MCP nào cả nhóm cần.
- Đổi tên package trong `composer.json`, `package.json`: không cần cho việc chạy, để lúc khác.

## Thay đổi chính

- `AGENTS.md`: mô tả Salon App, nguồn gốc từ admin base, phần "Nhiều tiệm (tenant)", từ vựng.
- `CLAUDE.md`: liệt kê rules, skills, subagent, các chặn cứng.
- `docs/product.md`: sản phẩm, vai trò, trạng thái module, lộ trình, nguyên tắc thiết kế.
- `.claude/rules/tenancy.md`, `tests.md`, `frontend.md`: luật theo đường dẫn.
- `.claude/settings.json`: thêm deny và ask.
- `.claude/skills/new-module`: theo mẫu Catalog, thêm bước tenant và cập nhật `docs/product.md`.
- `.claude/skills/sync-base`: mới.
- `.claude/agents/reviewer.md`: thêm mục rò dữ liệu giữa các tiệm.
- `.worktreeinclude`, `README.md`.

## Kiểm tra

- Prettier (cùng cấu hình với oxfmt: 80 cột, tab 4, nháy đơn) cho các file Markdown và JSON.
- CI chạy tay trên nhánh (run 50255935073): cả 4 job xanh (lint, PHPStan, Pint, test trên PHP 8.3, 8.4, 8.5).

## Nguồn

- https://code.claude.com/docs/en/claude-directory
- https://code.claude.com/docs/en/memory
- https://code.claude.com/docs/en/best-practices

## Còn dở / việc tiếp theo

- Dịch giao diện sang tiếng Việt.
- Role mẫu theo tiệm và audit log (tháng 1 của lộ trình).
