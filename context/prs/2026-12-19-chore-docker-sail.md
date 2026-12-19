# Chạy dự án bằng Docker (Laravel Sail)

- **Nhánh**: `chore/docker-sail`
- **PR**: https://github.com/hoangvh-voyager/salon-app/pull/5
- **Trạng thái**: chờ review

## Mục tiêu

Dựng môi trường dev bằng Docker để không phải cài PHP, extension (pdo_sqlite, pdo_mysql) và database trên máy.

## Quyết định

- Dùng Laravel Sail (`php artisan sail:install --with=mysql,mailpit --php=8.4`): Sail đã có trong `require-dev`, là cách chuẩn của Laravel, image được Laravel bảo trì; không phải tự viết Dockerfile.
- MySQL 8.4 thay vì SQLite trong container: `docs/qa.md` gợi ý production dùng MySQL, dev trên MySQL bắt được lỗi khác biệt SQL sớm.
- Mailpit: xem email (reset mật khẩu, mời nhân viên) mà không gửi ra ngoài.
- Giữ nguyên `phpunit.xml` (SQLite in-memory): `sail:install` đổi test sang MySQL database `testing`, làm CI hỏng vì CI không có MySQL. Test trong container vẫn chạy được vì image Sail có pdo_sqlite.
- Cổng app 8000 thay vì 80 của Sail: khớp `APP_URL=http://localhost:8000`, tránh đụng cổng 80 trên Windows/WSL. Phải khai báo `APP_PORT=8000` trong `.env.example`, vì script `vendor/bin/sail` tự đặt `APP_PORT=80` khi `.env` không có, nên giá trị mặc định trong `compose.yaml` không có tác dụng khi chạy qua `sail`.
- Đặt tên image riêng `salon-app/sail-8.4` thay vì `sail-8.4/app` mặc định: mọi dự án Sail cùng PHP 8.4 dùng chung tên đó, máy đã có image của dự án khác (supervisord chạy reverb, queue redis) và Docker dùng lại nó thay vì build.
- `.env.example` vẫn để SQLite làm mặc định, chỉ thêm một dòng chú thích; giá trị cho Docker ghi trong README. Cách cài không dùng Docker vẫn chạy như cũ.

## Đã cân nhắc và loại

- Tự viết Dockerfile + nginx + php-fpm: nhiều file phải tự bảo trì; chưa cần cho dev. Image production để lúc làm `docs/deploy.md` (roadmap phase triển khai).
- Thêm service queue worker riêng trong `compose.yaml`: phần lớn lúc dev không cần; chạy tay `sail artisan queue:work` khi cần.
- Chạy `composer dev` trong container: `php artisan serve` bên trong nghe ở 127.0.0.1 nên máy ngoài không vào được; Sail đã tự chạy server ở cổng 80 của container.

## Thay đổi chính

- `compose.yaml`: service app (runtime Sail PHP 8.4, image `salon-app/sail-8.4`), mysql, mailpit; cổng app mặc định 8000.
- `README.md`: mục "Chạy bằng Docker (Laravel Sail)".
- `.env.example`: `APP_PORT=8000`, chú thích giá trị DB cho Docker.

## Kiểm tra

- `sail build` + `sail up -d`: ba container chạy; `/login` trả 200 ở http://localhost:8000, Vite ở 5173, Mailpit ở 8025.
- Toàn bộ bước CI chạy trong container (migrate, build, pint --test, check, types:check, phpstan, test): đều qua; test 128 passed, 2 skipped.

## Còn dở / việc tiếp theo

- Image production và `docs/deploy.md`: để cho phase triển khai.
