# Salon App: kế hoạch theo phase

Mỗi phase giao ra thứ dùng được, có tiêu chí "xong" kiểm tra được. Phase sau chỉ bắt đầu khi phase trước đã xong và đã merge vào `main`. Câu hỏi cần chốt trước mỗi phase ghi trong [`qa.md`](qa.md) (mã `Q1`, `Q2`...); kịch bản kiểm thử tay cũng ở đó.

Ước lượng cho một người làm 15 đến 20 giờ mỗi tuần, chưa tính thời gian chờ trả lời câu hỏi.

## Tổng quan

| Phase | Tên                           | Kết quả chính                                         | Ước lượng     | Trạng thái |
| ----- | ----------------------------- | ----------------------------------------------------- | ------------- | ---------- |
| 0     | Nền tảng nhiều tiệm           | Tiệm, chi nhánh, dịch vụ, nhân viên, role, trang Team | đã làm        | Xong       |
| 1     | Sẵn sàng cho người dùng thật  | Giao diện tiếng Việt, audit log, dữ liệu mẫu, staging | 2 đến 3 tuần  | Đang làm   |
| 2     | Ca làm và khách hàng          | Giờ mở cửa, xếp ca, nghỉ phép, hồ sơ khách            | 3 tuần        | Chưa       |
| 3     | Lịch hẹn                      | Lịch theo nhân viên, chống trùng, trạng thái hẹn      | 4 tuần        | Chưa       |
| 4     | Thanh toán tại quầy           | Chốt dịch vụ, phiếu thu, VietQR, doanh thu ngày       | 3 tuần        | Chưa       |
| 5     | Hoa hồng, chấm công, lương    | Quy tắc hoa hồng, vào ca bằng QR, bảng lương          | 4 tuần        | Chưa       |
| 6     | API cho app và trang đặt lịch | API `/api/v1`, đăng nhập bằng token, tài liệu API     | 2 đến 3 tuần  | Chưa       |
| 7     | Đặt lịch online               | Trang công khai cho khách tự đặt                      | 3 tuần        | Chưa       |
| 8     | Thử nghiệm với tiệm thật      | 2 đến 3 tiệm dùng hằng ngày trong 4 tuần              | 4 đến 6 tuần  | Chưa       |
| 9     | Thương mại hóa (sau MVP)      | Thu phí thuê bao, nhắc lịch, liệu trình, kho, app     | theo phản hồi | Chưa       |

MVP là hết phase 8: tiệm thật dùng được từ đặt lịch đến tính lương.

## Tiêu chí chung cho mọi phase

Một phase chỉ "xong" khi có đủ:

- Code đã merge vào `main` qua PR, CI xanh (Pint, `npm run check`, TypeScript, PHPStan level 7, test trên PHP 8.3 đến 8.5).
- Mỗi module mới có test cho: khách chưa đăng nhập, người không có quyền, chủ tiệm làm được, tiệm khác không xem, sửa, xóa được, và module tắt thì 404 (theo `.claude/rules/tests.md`).
- Quyền của 4 role tiệm khai báo trong `module.json`; bảng vai trò trong `docs/product.md` cập nhật theo.
- Trang mới dùng tốt trên điện thoại (màn 375px) và máy tính.
- File `context/prs/` của từng nhánh đầy đủ; bảng trên và `docs/product.md` cập nhật trạng thái.
- Kịch bản kiểm thử tay của phase trong `qa.md` đã chạy trên staging (từ phase 1 trở đi).

## Phase 0: Nền tảng nhiều tiệm (xong)

**Đã giao:** module `Salons` (tiệm là tenant, chi nhánh, trang Team, 4 role tiệm), `Catalog` (dịch vụ, nhóm, thời lượng, giá VND), `Staff` (hồ sơ nhân viên, chức vụ, chi nhánh, dịch vụ làm được); thư mục làm việc với AI; CI. PR #1, #2.

## Phase 1: Sẵn sàng cho người dùng thật

**Mục tiêu:** có một bản chạy trên mạng, giao diện tiếng Việt, ai làm gì đều có vết, để cho tiệm xem thử.

**Tình trạng:** output 1, 2, 3, 5 đã merge (PR #4). Output 4 đổi sang chạy bằng Docker (Bee, 22/12/2026): chưa thuê VPS, tên miền, dịch vụ email. Máy chủ thật có tên miền không bỏ, mà dời đến trước phase 8 (thử nghiệm với tiệm thật).

**Output:**

1. Giao diện tiếng Việt cho mọi trang hiện có (đăng nhập, Salons, Branches, Team, Services, Staff, Settings), dùng file ngôn ngữ của Laravel và một hàm dịch ở frontend; thông báo lỗi validation tiếng Việt. Ngôn ngữ theo `Q3`.
2. Module `Audit`: ghi lại tạo, sửa, xóa trên tiệm, chi nhánh, dịch vụ, nhân viên, tài khoản trong tiệm (ai, lúc nào, đổi gì); trang Nhật ký cho chủ tiệm, lọc theo người và ngày; tiệm này không thấy nhật ký tiệm khác. Cách làm theo `Q5`.
3. Seeder dữ liệu mẫu: 1 tiệm 2 chi nhánh, đủ 4 role, khoảng 20 dịch vụ, 8 nhân viên, theo loại tiệm ở `Q1`. Chạy bằng một lệnh.
4. Bản staging chạy bằng Docker (`docker/compose.yaml`, phần A của `docs/deploy.md`): web, hàng đợi, lịch chạy, MySQL; email quên mật khẩu hiện trong Mailpit; sao lưu database hằng ngày bằng `docker/backup.sh`. Tên miền, HTTPS, dịch vụ email thật và sao lưu ra ngoài dời sang output 1 của phase 8.
5. Tài liệu triển khai trong `docs/deploy.md`: cài mới, cập nhật, chạy seeder role, khôi phục từ bản sao lưu.

**Tiêu chí xong:**

- Mở bản Docker trên điện thoại cùng mạng, đăng nhập bằng tài khoản chủ tiệm mẫu, mọi chữ trên các trang hiện có là tiếng Việt.
- Sửa giá một dịch vụ thì trang Nhật ký hiện đúng người, giờ, giá cũ và giá mới.
- Xóa database của bản Docker rồi khôi phục từ bản sao lưu hôm qua thành công, ghi lại lần thử trong `docs/deploy.md`.
- Quên mật khẩu: email đặt lại hiện trong Mailpit và đặt lại được.

## Phase 2: Ca làm và khách hàng

**Mục tiêu:** biết ai làm ở đâu, lúc nào, và biết khách là ai. Đây là đầu vào để tính giờ trống ở phase 3.

**Output:**

1. Giờ mở cửa theo chi nhánh và ngày nghỉ lễ của tiệm.
2. Module `Shifts`: lịch ca theo tuần cho từng nhân viên tại từng chi nhánh, ngày nghỉ, nghỉ phép; xem lịch tuần của cả chi nhánh trên một màn hình. Cách xếp ca theo `Q6`.
3. Contract `Availability` (giống `CurrentSalon`): trả về khoảng giờ làm của một nhân viên trong một ngày, để module Lịch hẹn dùng mà không đụng class của `Shifts`.
4. Module `Customers`: hồ sơ khách (tên, số điện thoại, ngày sinh, ghi chú, dị ứng), tìm theo số điện thoại, không trùng số trong một tiệm, nhập danh sách từ file Excel/CSV. Phạm vi theo `Q7`.
5. Quyền: chủ tiệm và quản lý xếp ca; lễ tân xem ca, tạo và sửa khách; kỹ thuật viên xem ca của mình.

**Tiêu chí xong:**

- Quản lý xếp xong ca một tuần cho 8 nhân viên mẫu dưới 10 phút trên máy tính.
- Kỹ thuật viên đăng nhập trên điện thoại thấy ca của mình trong tuần.
- Nhập file 200 khách mẫu, số trùng được báo rõ dòng nào, không tạo khách trùng.
- Test cho `Availability`: ca gãy, nghỉ phép, ngày lễ, ca qua nửa đêm (nếu `Q6` cho phép).

## Phase 3: Lịch hẹn

**Mục tiêu:** lễ tân bỏ được sổ tay và tin nhắn Zalo để nhận lịch.

**Output:**

1. Module `Appointments`: lịch ngày theo cột nhân viên, lịch tuần; tạo lịch hẹn gồm khách, một hoặc nhiều dịch vụ, nhân viên, giờ bắt đầu; kéo thả để đổi giờ hoặc đổi người. Quy tắc theo `Q8`, `Q9`, `Q10`.
2. Chống trùng giờ: không xếp một nhân viên vào hai lịch chồng nhau, không xếp ngoài ca, kiểm tra cả ở server lúc lưu (hai lễ tân cùng bấm một lúc).
3. Trạng thái hẹn: đã đặt, đã xác nhận, khách đã đến, đang làm, xong, hủy, không đến; ghi người đổi trạng thái vào nhật ký.
4. Khách vãng lai: tạo nhanh lịch "làm ngay" cho nhân viên đang rảnh.
5. Màn "Hôm nay của tôi" cho kỹ thuật viên trên điện thoại.
6. Trang tổng quan của tiệm: số lịch hôm nay, số khách đến, số hủy và không đến.

**Tiêu chí xong:**

- Lễ tân tạo một lịch hẹn cho khách quen trong dưới 30 giây trên điện thoại.
- Test chống trùng: hai yêu cầu đặt cùng nhân viên, cùng giờ gửi đồng thời thì chỉ một cái thành công.
- Lịch ngày hiển thị 8 nhân viên, 40 lịch hẹn vẫn mượt trên điện thoại tầm trung.

## Phase 4: Thanh toán tại quầy

**Mục tiêu:** chốt tiền từ lịch hẹn, không tính tay.

**Output:**

1. Module `Checkout`: từ lịch hẹn "xong" tạo phiếu thu; thêm dịch vụ phát sinh, giảm giá theo dòng hoặc cả phiếu, tiền tip nếu `Q13` cần.
2. Phương thức thanh toán theo `Q11`: tiền mặt, chuyển khoản có mã VietQR theo đúng số tiền, thẻ; một phiếu trả bằng nhiều cách.
3. In phiếu khổ 80mm từ trình duyệt; số phiếu tăng dần theo chi nhánh. Hóa đơn theo `Q12`.
4. Báo cáo cuối ngày theo chi nhánh: doanh thu theo phương thức, theo dịch vụ, theo nhân viên; xuất Excel.
5. Hủy phiếu cần quyền quản lý trở lên và lý do, có trong nhật ký.

**Tiêu chí xong:**

- Từ lịch hẹn đến in phiếu dưới 1 phút.
- Tổng báo cáo ngày khớp tổng các phiếu (test với phiếu hủy, phiếu nhiều phương thức, giảm giá).
- Tiền lưu bằng số nguyên VND ở mọi bảng.

## Phase 5: Hoa hồng, chấm công, lương

**Mục tiêu:** cuối tháng ra bảng lương từ dữ liệu đã có, nhân viên tự xem được hoa hồng.

**Output:**

1. Quy tắc hoa hồng theo `Q14`: theo dịch vụ, theo nhân viên hoặc chức vụ, phần trăm hoặc số tiền cố định; chia khi nhiều người cùng làm.
2. Module `Attendance`: vào ca, ra ca bằng mã QR đặt tại tiệm; quản lý sửa giờ có ghi lý do. Ràng buộc theo `Q16`.
3. Module `Payroll`: kỳ lương, lương cứng theo `Q15`, hoa hồng, thưởng, phạt, ứng lương; chốt kỳ thì khóa số liệu; xuất Excel.
4. Màn "Hoa hồng hôm nay" và "Tháng này" cho kỹ thuật viên trên điện thoại.

**Tiêu chí xong:**

- Với dữ liệu mẫu một tháng, bảng lương khớp bảng tính tay do Bee hoặc tiệm thử cung cấp.
- Kỹ thuật viên chỉ thấy số của mình; quản lý không sửa được kỳ lương đã chốt.

## Phase 6: API cho app và trang đặt lịch

**Mục tiêu:** có một lớp API chuẩn, gọi lại đúng Service đang có, để trang đặt lịch công khai ở phase 7 và app di động sau này dùng chung, không viết lại luật nghiệp vụ. Web hiện tại vẫn chạy như cũ.

**Output:**

1. `routes/api.php` với tiền tố `/api/v1`, trả JSON, lỗi theo một khuôn chung (mã lỗi, thông báo tiếng Việt theo ngôn ngữ của người gọi, lỗi từng trường khi validation sai). Mỗi module khai báo route API trong `modules/{Name}/routes/api.php`, tắt module thì API của nó trả 404 như web.
2. Đăng nhập bằng token với Laravel Sanctum (cần Bee đồng ý cài, theo `Q22`): đăng nhập bằng email và mật khẩu để lấy token, đăng xuất thu hồi token, xem và thu hồi các thiết bị đang đăng nhập ở Settings. Tài khoản bật xác thực hai lớp phải nhập mã khi lấy token. Giới hạn số lần đăng nhập sai.
3. API controller và API Resource cho các module đã có (tiệm hiện tại, chi nhánh, dịch vụ, nhân viên, ca làm, khách hàng, lịch hẹn, phiếu thu, hoa hồng của tôi): controller mỏng gọi lại Service và Repository; quyền kiểm tra bằng đúng Policy của web; mọi truy vấn lọc theo tiệm của token.
4. Endpoint công khai không cần đăng nhập cho trang đặt lịch: thông tin tiệm và chi nhánh, dịch vụ cho đặt online, giờ trống theo `Availability`; có giới hạn tần suất theo IP.
5. Tài liệu API sinh từ code (OpenAPI), xem được ở `/docs/api` trên staging; ví dụ gọi bằng `curl` cho đăng nhập và tạo lịch hẹn trong `docs/api.md`.
6. Luật cho module mới từ phase này: tính năng nào có trên web thì có endpoint API tương ứng, ghi trong `AGENTS.md` và skill `new-module`.

**Tiêu chí xong:**

- Từ `curl` hoặc Postman: lấy token bằng tài khoản lễ tân mẫu, xem lịch hôm nay, tạo một lịch hẹn, đổi trạng thái sang "khách đã đến"; lịch đó hiện ngay trên web.
- Test cho mỗi endpoint: không có token thì 401, không có quyền thì 403, tiệm khác thì 404, module tắt thì 404; token đã thu hồi không dùng được nữa.
- Kết quả API và web giống nhau cho cùng một thao tác (test gọi cùng Service, so dữ liệu lưu).
- Không có luật nghiệp vụ nào chỉ nằm trong API controller.

## Phase 7: Đặt lịch online

**Mục tiêu:** khách tự đặt qua link gắn trên Facebook, Zalo.

**Output:**

1. Trang công khai theo tiệm và chi nhánh: chọn dịch vụ, chọn nhân viên hoặc "ai cũng được", chọn giờ trống (từ `Availability` trừ lịch đã có), nhập tên và số điện thoại. Xác minh và đặt cọc theo `Q17`. Trang chỉ gọi API công khai của phase 6, không có đường riêng vào database.
2. Lịch đặt online vào trạng thái "chờ xác nhận" hoặc "đã xác nhận" tùy cài đặt tiệm; lễ tân được báo trong app.
3. Cài đặt: bật hoặc tắt, dịch vụ nào cho đặt online, đặt trước tối đa bao nhiêu ngày, hủy trước bao lâu.
4. Chống spam: giới hạn số lần đặt theo số điện thoại và IP.

**Tiêu chí xong:**

- Khách đặt xong trên điện thoại dưới 1 phút, không cần tài khoản.
- Giờ đã có người đặt (kể cả từ quầy) không hiện ra cho khách online.
- Trang chạy nhanh trên mạng 4G (điểm Lighthouse hiệu năng từ 80 trên mobile).

## Phase 8: Thử nghiệm với tiệm thật

**Mục tiêu:** chứng minh tiệm dùng hằng ngày được và chịu trả tiền.

**Output:**

1. Bản production trên máy chủ thật với tên miền chính thức (`Q4`, `Q20`): HTTPS, dịch vụ gửi email thật, sao lưu hằng ngày ra nơi lưu trữ khác máy chủ, theo dõi lỗi (ví dụ Sentry) và thời gian hoạt động. Có thể chạy image Docker của phase 1. Cách làm ở phần B của `docs/deploy.md`; việc thuê, mua là của Bee và cần xong trước khi bắt đầu phase này.
2. Chính sách bảo mật và điều khoản dùng thử bằng tiếng Việt, theo luật bảo vệ dữ liệu cá nhân hiện hành (số điện thoại khách là dữ liệu cá nhân).
3. Hướng dẫn ngắn cho chủ tiệm và lễ tân (trang hoặc video), tài khoản mẫu.
4. 2 đến 3 tiệm theo `Q2` dùng trong 4 tuần; ghi phản hồi hằng tuần vào `docs/pilot.md`.
5. Danh sách sửa đổi ưu tiên sau thử nghiệm, kèm quyết định giá ở `Q19`.

**Tiêu chí xong:**

- Mỗi tiệm thử có lịch hẹn và phiếu thu trong ít nhất 20 ngày của 4 tuần.
- Không mất dữ liệu, không lỗi làm dừng việc của tiệm quá 1 giờ.
- Ít nhất một tiệm đồng ý trả phí theo giá dự kiến.

## Phase 9: Thương mại hóa (sau MVP)

Chọn theo phản hồi phase 8, mỗi mục làm thành một phase nhỏ có output riêng:

- Thu phí thuê bao theo chi nhánh, dùng thử, khóa tiệm hết hạn (`Q19`).
- Nhắc lịch qua Zalo, SMS hoặc email (`Q18`).
- Liệu trình nhiều buổi, thẻ trả trước.
- Kho mỹ phẩm và bán sản phẩm tại quầy.
- App di động cho nhân viên tiệm hoặc cho khách (`Q21`), dùng API của phase 6.
- Zalo Mini App cho khách đặt lịch, dùng API của phase 6.
