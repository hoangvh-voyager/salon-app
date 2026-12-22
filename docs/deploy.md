# Triển khai

Hai cách chạy Salon App ngoài máy dev:

- **Phần A, Docker (cách đang dùng):** một lệnh dựng đủ web, hàng đợi, lịch chạy, MySQL và Mailpit trên bất kỳ máy nào có Docker. Email không gửi ra ngoài mà hiện trong Mailpit. Chưa cần thuê máy chủ, tên miền hay dịch vụ email.
- **Phần B, máy chủ thật có tên miền (để sau):** VPS, tên miền, HTTPS, dịch vụ email và sao lưu ra ngoài. Hoãn đến trước phase 8 (thử nghiệm với tiệm thật) theo `docs/roadmap.md`. Lúc đó có thể chạy chính image Docker của phần A trên VPS, hoặc cài thẳng như phần B.

Môi trường dev vẫn là Laravel Sail (`compose.yaml` ở gốc repo, xem README). Phần A dùng `docker/compose.yaml`, image build sẵn code và giao diện, không mount mã nguồn, giống cách chạy thật.

## Phần A: Chạy bằng Docker

### A1. Cần có

Docker Engine 24+ với Docker Compose v2 (trên Windows: Docker Desktop, bật WSL integration). Máy 2 GB RAM trở lên. Cổng 8080 (app) và 8026 (Mailpit) còn trống; đổi bằng `APP_PORT`, `MAILPIT_PORT` nếu cần.

### A2. Cấu hình

```bash
cp docker/.env.example docker/.env
docker compose -f docker/compose.yaml build
docker compose -f docker/compose.yaml run --rm --no-deps app php artisan key:generate --show
```

Dán khóa vừa in (dạng `base64:...`) vào `APP_KEY` trong `docker/.env`. Đổi `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`. `docker/.env` không được commit và không gửi qua chat.

### A3. Chạy lần đầu

```bash
docker compose -f docker/compose.yaml up -d --wait
docker compose -f docker/compose.yaml exec app php artisan db:seed --force
```

`up` dựng 5 container: `app` (Apache + PHP 8.4, tự chạy migration khi khởi động), `queue` (`queue:work`), `scheduler` (`schedule:work`), `mysql` (MySQL 8.4) và `mailpit`. Lệnh thứ hai tạo role, quyền và super admin từ `ADMIN_*`.

- App: http://localhost:8080. Đăng nhập bằng `ADMIN_EMAIL` rồi đổi mật khẩu, sau đó xóa `ADMIN_PASSWORD` khỏi `docker/.env`.
- Email (quên mật khẩu, mời nhân viên): http://localhost:8026.
- Dữ liệu mẫu để xem thử: `docker compose -f docker/compose.yaml exec app php artisan db:seed --class=DemoSeeder --force` (tài khoản ở phần B6). `docker/.env.example` để sẵn `ADMIN_DEMO_DATA=true` vì bản Docker đang là bản thử; đổi thành `false` trước khi tiệm thật dùng.

Muốn gõ ngắn hơn: `alias dc='docker compose -f docker/compose.yaml'`, rồi `dc up -d`, `dc logs -f app`.

### A4. Cập nhật lên phiên bản mới

```bash
git pull origin main
sh docker/backup.sh                                   # sao lưu trước khi có migration
docker compose -f docker/compose.yaml up -d --build --wait
docker compose -f docker/compose.yaml exec app php artisan db:seed --class=RolesAndPermissionsSeeder --force
```

Container `app` mới tự chạy migration và làm mới cache khi khởi động. Container `queue` khởi động lại cùng lúc nên chạy code mới.

### A5. Sao lưu và khôi phục

```bash
sh docker/backup.sh
```

Tạo `backups/salon-YYYY-MM-DD.sql.gz` (thư mục `backups/` không commit) và xóa bản cũ hơn 14 ngày. Chạy hằng ngày bằng cron của máy chủ Docker (`crontab -e`), thay đường dẫn cho đúng:

```cron
0 2 * * * cd /duong-dan/salon-app && sh docker/backup.sh >> backups/backup.log 2>&1
```

Bản sao lưu nằm cùng máy với database: nên chép thêm sang nơi khác (ổ ngoài, Google Drive) cho tới khi có lưu trữ ngoài ở phần B.

Khôi phục (ví dụ bản ngày 17/12):

```bash
docker compose -f docker/compose.yaml stop app queue scheduler
gunzip -c backups/salon-2026-12-17.sql.gz | docker compose -f docker/compose.yaml exec -T mysql \
    sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'
docker compose -f docker/compose.yaml start app queue scheduler
```

Bản sao lưu có lệnh xóa và tạo lại từng bảng, nên nạp đè lên database đang có. Kiểm tra: đăng nhập bằng chủ tiệm, mở Dịch vụ, Nhân viên, Nhật ký hoạt động, thấy dữ liệu của ngày sao lưu. Ghi lần thử vào bảng ở phần B9.

### A6. Dừng, xóa, xem log

| Việc                                    | Lệnh                                                             |
| --------------------------------------- | ---------------------------------------------------------------- |
| Xem log app, hàng đợi                   | `docker compose -f docker/compose.yaml logs -f app queue`        |
| Chạy lệnh artisan                       | `docker compose -f docker/compose.yaml exec app php artisan ...` |
| Dừng (giữ dữ liệu)                      | `docker compose -f docker/compose.yaml down`                     |
| Xóa hết, kể cả database và file tải lên | `docker compose -f docker/compose.yaml down -v` (sao lưu trước)  |

### A7. Khi cần cho người khác mở

App chạy HTTP ở cổng 8080, chưa có HTTPS. Trong mạng nội bộ, người khác mở `http://<IP-máy-chạy-Docker>:8080` (đổi `APP_URL` cho khớp). Passkey chỉ chạy trên `localhost` hoặc HTTPS. Mở ra Internet có HTTPS và tên miền là việc của phần B. Cũng có thể đặt app sau một dịch vụ đường hầm có HTTPS; app đã tin header `X-Forwarded-Proto` của proxy.

## Phần B: Máy chủ thật có tên miền (để sau)

Cách đưa Salon App lên một VPS thật: thuê máy chủ, cài mới, cập nhật, sao lưu và khôi phục. Viết cho một VPS Ubuntu 24.04 tự cài (theo `Q4` trong `qa.md`). Nếu dùng Laravel Forge thì Forge làm thay phần B3 đến B6; các lệnh ở phần B7 trở đi vẫn giữ nguyên. Nếu chạy image Docker của phần A trên VPS thì bỏ qua B3 đến B7, giữ B1 (thuê, mua), HTTPS và sao lưu ra ngoài.

Phần B1 và B2 là việc của chủ dự án: thuê, mua và tạo tài khoản đều tốn tiền hoặc cần đồng ý điều khoản, nên AI agent chỉ hướng dẫn, không tự làm.

### B1. Chuẩn bị (chủ dự án làm)

| Cần có                   | Gợi ý                                                                                        | Dùng để                             |
| ------------------------ | -------------------------------------------------------------------------------------------- | ----------------------------------- |
| VPS                      | Ubuntu 24.04, 2 vCPU, 2 GB RAM, 40 GB SSD, đặt ở Việt Nam hoặc Singapore, 5 đến 10 USD/tháng | Chạy web, database, hàng đợi        |
| Tên miền                 | Một tên miền riêng; staging dùng tên miền phụ, ví dụ `staging.ten-mien-cua-ban.vn`           | Địa chỉ mở app, chứng chỉ HTTPS     |
| Dịch vụ gửi email (SMTP) | Một nhà cung cấp email giao dịch bất kỳ có SMTP (Brevo, Resend, Mailgun, Amazon SES...)      | Email quên mật khẩu, xác minh email |
| Nơi lưu bản sao lưu      | Một bucket lưu trữ tương thích S3 ở nhà cung cấp khác với VPS                                | Giữ bản sao lưu khi VPS hỏng        |

Khi thuê VPS: chọn đăng nhập bằng SSH key thay vì mật khẩu, bật bản sao lưu (snapshot) của nhà cung cấp nếu có. Khi mua tên miền: trỏ bản ghi `A` của tên miền phụ staging về IP của VPS. Khi tạo tài khoản email: xác minh tên miền gửi (bản ghi SPF, DKIM nhà cung cấp đưa) để email không vào thư rác.

Ghi lại, không gửi qua chat: IP VPS, thông tin SMTP (host, cổng, user, mật khẩu), khóa truy cập bucket. Các giá trị này chỉ đi vào file `.env` trên máy chủ.

### B2. Thông tin cần đưa cho người cài

Chỉ cần: IP VPS, tên miền phụ đã trỏ về IP, và quyền SSH bằng key. Mật khẩu SMTP và khóa bucket do chủ dự án tự điền vào `.env` ở bước B5.

### B3. Cài phần mềm trên VPS

Đăng nhập bằng user có `sudo` (không dùng `root` hằng ngày):

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server supervisor unzip git curl ufw certbot python3-certbot-nginx

# PHP 8.4 và các extension Laravel cần
sudo add-apt-repository -y ppa:ondrej/php
sudo apt install -y php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl \
    php8.4-zip php8.4-bcmath php8.4-intl php8.4-gd

# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer

# Node 22 (chỉ để build giao diện)
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs

# Tường lửa: chỉ mở SSH, HTTP, HTTPS
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
```

Tạo database và user riêng cho app (đặt mật khẩu mạnh, ghi vào `.env` ở bước B5):

```bash
sudo mysql -e "CREATE DATABASE salon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER 'salon'@'localhost' IDENTIFIED BY 'MAT_KHAU_MANH';"
sudo mysql -e "GRANT ALL PRIVILEGES ON salon.* TO 'salon'@'localhost'; FLUSH PRIVILEGES;"
```

### B4. Lấy mã nguồn

```bash
sudo mkdir -p /var/www/salon && sudo chown $USER:www-data /var/www/salon
git clone https://github.com/hoangvh-voyager/salon-app.git /var/www/salon
cd /var/www/salon
```

### B5. File `.env`

```bash
cp .env.example .env
php artisan key:generate
chmod 640 .env
```

Sửa `.env`:

```dotenv
APP_NAME="Salon App"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://staging.ten-mien-cua-ban.vn

APP_LOCALE=vi
APP_FALLBACK_LOCALE=en
APP_DISPLAY_TIMEZONE=Asia/Ho_Chi_Minh

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=salon
DB_USERNAME=salon
DB_PASSWORD=MAT_KHAU_MANH

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_HOST=...          # nhà cung cấp email đưa
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@ten-mien-cua-ban.vn
MAIL_FROM_NAME="${APP_NAME}"

ADMIN_NAME="Tên chủ dự án"
ADMIN_EMAIL=email-that@ten-mien-cua-ban.vn
ADMIN_PASSWORD=mat-khau-tam-thoi-doi-ngay-sau-lan-dau
```

Ghi chú:

- `APP_URL` phải đúng tên miền và có `https`: passkey chỉ chạy trên đúng tên miền này.
- Giờ lưu trong database luôn là UTC; `APP_DISPLAY_TIMEZONE` là giờ hiển thị cho người dùng.
- `APP_LOCALE` là ngôn ngữ mặc định; mỗi người đổi được trong Settings > Giao diện.
- Muốn tắt một module chỉ trên máy chủ này: `MODULES_DISABLED=Audit` (nhiều module cách nhau dấu phẩy).
- Không commit `.env`, không gửi nội dung của nó qua chat hay email.

### B6. Cài mới

```bash
cd /var/www/salon
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --force          # tạo role, permission và tài khoản super admin từ ADMIN_*
npm ci && npm run build              # Wayfinder đọc database, nên chạy sau migrate
php artisan storage:link
php artisan optimize
sudo chown -R $USER:www-data storage bootstrap/cache && sudo chmod -R 775 storage bootstrap/cache
```

`db:seed` từ chối chạy trên production nếu `ADMIN_PASSWORD` còn là `password`. Đăng nhập bằng `ADMIN_EMAIL` rồi đổi mật khẩu ngay. Sau đó xóa `ADMIN_PASSWORD` khỏi `.env`.

Chỉ trên staging, muốn có dữ liệu để xem thử: thêm `ADMIN_DEMO_DATA=true` vào `.env` (không có dòng này thì DemoSeeder từ chối chạy khi `APP_ENV=production`), rồi chạy:

```bash
php artisan config:clear
php artisan db:seed --class=DemoSeeder --force
```

Lệnh này tạo 3 tiệm: "Salon Mây (demo)" (tóc và nail, TP.HCM), "Mai Nails (demo)" (Hà Nội), "Lotus Spa (demo)" (Đà Nẵng), mỗi tiệm có chi nhánh, dịch vụ, nhân viên, nhật ký mẫu và tài khoản theo vai trò, mật khẩu chung `demo12345`:

| Tài khoản                   | Vai trò                           |
| --------------------------- | --------------------------------- |
| `chu@demo.salon.test`       | Chủ Salon Mây                     |
| `quanly@demo.salon.test`    | Quản lý Salon Mây                 |
| `letan@demo.salon.test`     | Lễ tân Salon Mây                  |
| `kythuat@demo.salon.test`   | Kỹ thuật viên Salon Mây           |
| `chu.mai@demo.salon.test`   | Chủ Mai Nails                     |
| `chu.lotus@demo.salon.test` | Chủ Lotus Spa                     |
| `admin@demo.salon.test`     | Admin nền tảng (không thuộc tiệm) |

Các vai trò khác của Mai Nails và Lotus Spa theo cùng mẫu, ví dụ `letan.mai@`, `quanly.lotus@demo.salon.test`.

Chạy lại không tạo trùng. Không chạy DemoSeeder trên production có khách thật, vì mật khẩu mẫu ai cũng biết.

#### Nginx

`/etc/nginx/sites-available/salon`:

```nginx
server {
    listen 80;
    server_name staging.ten-mien-cua-ban.vn;
    root /var/www/salon/public;
    index index.php;
    client_max_body_size 20M;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/salon /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx

# HTTPS miễn phí từ Let's Encrypt, tự gia hạn
sudo certbot --nginx -d staging.ten-mien-cua-ban.vn
```

#### Hàng đợi và lịch chạy

`/etc/supervisor/conf.d/salon-worker.conf`:

```ini
[program:salon-worker]
command=php /var/www/salon/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
stdout_logfile=/var/www/salon/storage/logs/worker.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
```

Lịch chạy của Laravel (thêm bằng `sudo crontab -u www-data -e`):

```cron
* * * * * cd /var/www/salon && php artisan schedule:run >> /dev/null 2>&1
```

### B7. Cập nhật lên phiên bản mới

```bash
cd /var/www/salon
php artisan down
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force
npm ci && npm run build
php artisan optimize
php artisan queue:restart
php artisan up
```

Luôn sao lưu database (phần B8) trước khi cập nhật có migration.

#### Chạy lại seeder role

`RolesAndPermissionsSeeder` tạo permission của mọi module đang bật và đặt lại quyền mặc định cho các role hệ thống và role tiệm. Chạy lại sau khi: cập nhật code có module mới, bật hoặc tắt một module, hoặc `module.json` đổi quyền. Chạy bao nhiêu lần cũng được.

```bash
php artisan db:seed --class=RolesAndPermissionsSeeder --force
```

Quyền đã sửa tay ở trang Vai trò cho các role này sẽ về lại mặc định trong `module.json`.

### B8. Sao lưu hằng ngày

Tạo user MySQL chỉ có quyền đọc để sao lưu, và file `/home/<user>/.my.cnf` (quyền `600`) chứa thông tin đăng nhập của nó, để mật khẩu không nằm trong lệnh:

```ini
[mysqldump]
user=salon_backup
password=MAT_KHAU_BACKUP
```

```bash
sudo mysql -e "CREATE USER 'salon_backup'@'localhost' IDENTIFIED BY 'MAT_KHAU_BACKUP';"
sudo mysql -e "GRANT SELECT, SHOW VIEW, TRIGGER, LOCK TABLES, PROCESS ON *.* TO 'salon_backup'@'localhost';"
mkdir -p ~/backups
```

Script `~/backup-salon.sh`:

```bash
#!/usr/bin/env bash
set -euo pipefail
FILE=~/backups/salon-$(date +%F).sql.gz
mysqldump --single-transaction --routines --no-tablespaces salon | gzip > "$FILE"
# Chép sang nơi lưu trữ ngoài (cấu hình rclone một lần: rclone config, đặt tên remote là offsite)
rclone copy "$FILE" offsite:salon-backups/
# Giữ 14 ngày trên VPS
find ~/backups -name 'salon-*.sql.gz' -mtime +14 -delete
```

```bash
chmod +x ~/backup-salon.sh
sudo apt install -y rclone
crontab -e   # thêm dòng dưới: 2 giờ sáng mỗi ngày (giờ của VPS, xem bằng timedatectl)
```

```cron
0 2 * * * ~/backup-salon.sh >> ~/backups/backup.log 2>&1
```

Thư mục `storage/app` hiện chưa có tệp người dùng tải lên. Khi có (ảnh, hóa đơn), thêm `rclone copy /var/www/salon/storage/app offsite:salon-files/` vào script.

### B9. Khôi phục từ bản sao lưu

```bash
cd /var/www/salon
php artisan down

# Lấy bản cần khôi phục (trên VPS, hoặc tải từ nơi lưu trữ ngoài)
rclone copy offsite:salon-backups/salon-2026-12-17.sql.gz ~/restore/

# Tạo lại database trống rồi nạp bản sao lưu
sudo mysql -e "DROP DATABASE salon; CREATE DATABASE salon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
gunzip < ~/restore/salon-2026-12-17.sql.gz | sudo mysql salon

php artisan migrate --force           # nếu code mới hơn bản sao lưu
php artisan optimize:clear && php artisan optimize
php artisan queue:restart
php artisan up
```

Kiểm tra sau khi khôi phục: đăng nhập bằng chủ tiệm, mở Dịch vụ, Nhân viên, Nhật ký hoạt động, thấy dữ liệu của ngày sao lưu.

Tiêu chí xong của phase 1 yêu cầu thử khôi phục một lần trên staging. Ghi ngày thử và kết quả vào bảng dưới.

| Ngày thử | Bản sao lưu dùng | Kết quả | Người thử |
| -------- | ---------------- | ------- | --------- |
|          |                  |         |           |

### B10. Khi có sự cố

| Hiện tượng                          | Xem ở đâu                                                            |
| ----------------------------------- | -------------------------------------------------------------------- |
| Trang lỗi 500                       | `storage/logs/laravel.log`                                           |
| Không nhận được email quên mật khẩu | `storage/logs/laravel.log`, trang nhật ký gửi của nhà cung cấp email |
| Email đi chậm hoặc không đi         | `sudo supervisorctl status`, `storage/logs/worker.log`               |
| Giao diện cũ sau khi cập nhật       | Chạy lại `npm run build` và `php artisan optimize`                   |
| Mất quyền sau khi bật module        | Chạy lại `RolesAndPermissionsSeeder` (phần B7)                       |
| Passkey không chạy                  | `APP_URL` phải đúng tên miền và có `https`                           |
