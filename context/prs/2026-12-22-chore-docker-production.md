# Chạy bản giống production bằng Docker

- **Nhánh**: `chore/docker-production`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/22
- **Trạng thái**: chờ review

## Mục tiêu

Bee đổi kế hoạch (22/12/2026): trước mắt chạy bằng Docker, chưa thuê VPS, tên miền, dịch vụ email. Cần một cách chạy giống production bằng Docker để thay cho staging trên VPS ở output 4 phase 1, và sửa tài liệu, lộ trình theo đó. Máy chủ thật dời đến trước phase 8.

## Quyết định

- Giữ Sail (`compose.yaml` gốc, PR #5) cho dev. Thêm `docker/compose.yaml` riêng cho bản chạy thật: image build sẵn code và giao diện, không mount mã nguồn, không cài gói dev. Đặt tên project `salon-app-docker` và cổng 8080, 8026 để chạy cùng lúc với Sail không đụng nhau.
- Image dựa trên `php:8.4-apache` chính chủ (Apache + mod_php): một container lo cả web lẫn PHP, không phải ghép nginx với php-fpm. Đủ cho tiệm nhỏ.
- Build nhiều tầng: Composer không gói dev; tầng giao diện có cả PHP và Node vì Wayfinder đọc schema database lúc Vite build, nên tầng này migrate một SQLite tạm; tầng chạy chỉ giữ `public/build`.
- Cùng một image cho ba container: `app` (web, tự migrate khi khởi động), `queue` (`queue:work`), `scheduler` (`schedule:work`). `queue` và `scheduler` chạy bằng `www-data`.
- Mailpit thay cho dịch vụ email: email hiện ở http://localhost:8026. Sau này chỉ đổi `MAIL_*` trong `docker/.env`.
- Log ra stderr (`LOG_CHANNEL=stderr`) để xem bằng `docker compose logs`, tránh lỗi quyền ghi file log giữa root và `www-data`.
- Cấu hình trong `docker/.env` (không commit, mẫu ở `docker/.env.example`); Compose tự đọc file này vì nằm cạnh `docker/compose.yaml`.
- Sao lưu bằng `docker/backup.sh` (mysqldump trong container mysql, mật khẩu không ra dòng lệnh của máy chủ), giữ 14 ngày ở `backups/`.
- CI thêm job `Docker image`: build image, chạy cả stack, gọi `/up` và `/login`, seed role và dữ liệu mẫu, thử script sao lưu.

## Đã cân nhắc và loại

- Dùng Sail làm staging: Sail mount mã nguồn, chạy `APP_ENV=local`, có công cụ dev và Xdebug; không giống production.
- FrankenPHP hoặc image `serversideup/php`: gọn nhưng là image bên thứ ba; image PHP chính chủ đủ dùng.
- nginx + php-fpm hai container: thêm một container và file cấu hình, chưa cần.

## Thay đổi chính

- `docker/Dockerfile`, `docker/apache.conf`, `docker/php.ini`, `docker/entrypoint.sh`: image.
- `docker/compose.yaml`, `docker/.env.example`, `.dockerignore`: stack app, queue, scheduler, mysql, mailpit.
- `docker/backup.sh`, `.gitignore` (`backups/`): sao lưu.
- `docs/deploy.md`: phần A (Docker, đang dùng), phần B (máy chủ thật, để sau) là nội dung cũ.
- `docs/roadmap.md`: output 4 và tiêu chí xong phase 1 theo Docker; phase 8 output 1 nhận phần máy chủ thật. `docs/qa.md`: cập nhật Q4, kịch bản kiểm thử phase 1. `README.md`: mục chạy bằng Docker.
- `.github/workflows/ci.yml`: job `Docker image`.

## Kiểm tra

- Job `Docker image` trên CI.
- Máy của agent build được tầng đầu nhưng mạng sandbox chặn tải gói Composer từ GitHub và gói Debian, nên không build trọn image tại chỗ; CI là nơi kiểm tra.

## Còn dở / việc tiếp theo

- Chưa có HTTPS: passkey chỉ chạy trên `localhost`. HTTPS và tên miền ở phase 8.
- Bản sao lưu nằm cùng máy với database cho tới khi có lưu trữ ngoài.
