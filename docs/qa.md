# Hỏi đáp và kiểm thử

File này có hai phần:

1. **Câu hỏi cần Bee chốt.** Mỗi câu có mã `Qn`, phase cần câu trả lời, và một gợi ý mặc định. Nếu chưa trả lời kịp, agent làm theo gợi ý mặc định và ghi rõ trong PR. Trả lời bằng cách sửa dòng "Trả lời" ngay dưới câu hỏi, hoặc nhắn trong chat. Mã câu hỏi không đổi: câu thêm sau lấy số tiếp theo và đứng ở mục phase của nó.
2. **Kiểm thử tay theo phase.** Các bước chạy trên staging trước khi coi một phase là xong (xem tiêu chí chung trong [`roadmap.md`](roadmap.md)).

## Phần 1: Câu hỏi cần chốt

### Sản phẩm và thử nghiệm

**Q1. Nhắm loại tiệm nào trước: spa, salon tóc hay nail?** (cần trước phase 1, cho dữ liệu mẫu; ảnh hưởng phase 3 đến 5)
Gợi ý: salon tóc và nail trước, vì lịch ngắn, nhiều khách vãng lai, hoa hồng theo dịch vụ rõ ràng. Spa có liệu trình nhiều buổi, để sau MVP.
Trả lời: Theo gợi ý: salon tóc và nail trước, spa sau MVP. (Bee, 18/12/2026)

**Q2. Đã có tiệm nào sẵn sàng dùng thử chưa? Mấy chi nhánh, mấy nhân viên, đang dùng gì?** (cần trước phase 2, để hỏi cách tiệm làm thật; dùng ở phase 8)
Gợi ý: tìm 2 đến 3 tiệm quen, 1 chi nhánh, 5 đến 10 nhân viên. Phỏng vấn ngắn về cách xếp ca, tính hoa hồng trước khi làm phase 2 và 5.
Trả lời: Theo gợi ý: tìm 2 đến 3 tiệm quen, 1 chi nhánh, 5 đến 10 nhân viên; chưa có tên tiệm. (Bee, 18/12/2026)

**Q3. Giao diện chỉ tiếng Việt hay có cả tiếng Anh?** (phase 1)
Gợi ý: tiếng Việt là mặc định, vẫn giữ file tiếng Anh để sau này mở rộng; mỗi người chọn ngôn ngữ trong Settings.
Trả lời: Theo gợi ý: tiếng Việt mặc định, giữ tiếng Anh, mỗi người chọn trong Settings. (Bee, 18/12/2026)

**Q4. Chạy staging và production ở đâu, ngân sách mỗi tháng bao nhiêu, đã có tên miền chưa?** (phase 1)
Gợi ý: một VPS ở Việt Nam hoặc Singapore (khoảng 5 đến 10 USD mỗi tháng) dùng Laravel Forge hoặc tự cài, MySQL, sao lưu sang lưu trữ ngoài; một tên miền phụ cho staging.
Trả lời: Theo gợi ý: VPS ở Việt Nam hoặc Singapore, 5 đến 10 USD mỗi tháng, tên miền phụ cho staging. Bee tự thuê VPS và tên miền. (Bee, 18/12/2026)
Cập nhật: trước mắt chạy bằng Docker, chưa thuê VPS và email (Bee, 22/12/2026). Máy chủ thật dời đến trước phase 8.

**Q5. Audit log: dùng gói `spatie/laravel-activitylog` hay tự viết?** (phase 1)
Gợi ý: tự viết một bảng `audit_logs` và một trait cho model, vì cần gắn `salon_id` và lọc theo tiệm; ít phụ thuộc hơn. Nếu Bee muốn dùng gói thì mình cần Bee đồng ý trước khi cài.
Trả lời: Theo gợi ý: tự viết, không cài gói. (Bee, 18/12/2026)

### Ca làm và khách hàng (phase 2)

**Q6. Tiệm xếp ca kiểu nào?**
Gợi ý: ca theo giờ (ví dụ 9:00 đến 18:00), mẫu lặp theo tuần, sửa được từng ngày; một nhân viên có thể làm 2 ca trong ngày. Không làm ca qua nửa đêm.
Trả lời:

**Q7. Khách hàng dùng chung giữa các chi nhánh trong một tiệm không? Nhận diện khách bằng số điện thoại?**
Gợi ý: dùng chung trong tiệm, mỗi số điện thoại là một khách; tiệm khác không thấy.
Trả lời:

### Lịch hẹn (phase 3)

**Q8. Một lịch hẹn có nhiều dịch vụ, mỗi dịch vụ một nhân viên khác nhau được không? Có nhận khách vãng lai không?**
Gợi ý: có. Một lịch hẹn gồm nhiều dòng, mỗi dòng một dịch vụ và một nhân viên, nối tiếp nhau. Có nút "khách vãng lai" tạo lịch làm ngay.
Trả lời:

**Q9. Có cần thời gian nghỉ giữa hai khách (dọn chỗ) không?**
Gợi ý: cài theo dịch vụ, mặc định 0 phút.
Trả lời:

**Q10. Giờ hẹn chọn theo bước mấy phút?**
Gợi ý: 15 phút, chủ tiệm đổi được (5, 10, 15, 30).
Trả lời:

### Thanh toán (phase 4)

**Q11. Tiệm nhận những cách trả nào? Chuyển khoản VietQR xác nhận tự động hay lễ tân bấm xác nhận?**
Gợi ý: tiền mặt, chuyển khoản, thẻ. VietQR chỉ tạo mã đúng số tiền; lễ tân bấm "đã nhận" sau khi thấy tiền. Xác nhận tự động cần cổng thanh toán, để sau MVP.
Trả lời:

**Q12. Chỉ cần phiếu thu nội bộ, hay phải xuất hóa đơn điện tử? Tiệm dùng máy in nào?**
Gợi ý: phiếu thu nội bộ in khổ 80mm từ trình duyệt. Hóa đơn điện tử nối với nhà cung cấp hóa đơn là việc sau MVP.
Trả lời:

**Q13. Có tiền tip, giảm giá, voucher không? Ai được giảm giá?**
Gợi ý: có tip (tính cho nhân viên làm), giảm giá theo số tiền hoặc phần trăm, quản lý trở lên mới giảm quá 10%. Voucher để sau MVP.
Trả lời:

### Hoa hồng, chấm công, lương (phase 5)

**Q14. Hoa hồng tính thế nào?** Phần trăm hay số tiền cố định; theo dịch vụ, chức vụ hay từng người; có bậc theo doanh số không; tính trên giá trước hay sau giảm giá; hai người cùng làm thì chia ra sao.
Gợi ý: phần trăm theo dịch vụ, ghi đè được theo nhân viên; tính trên giá sau giảm giá; nhiều người làm thì chia đều; không có bậc trong MVP.
Trả lời:

**Q15. Lương cứng tính theo tháng, theo ngày công hay theo giờ? Kỳ lương từ ngày nào đến ngày nào?**
Gợi ý: lương tháng chia theo ngày công thực tế; kỳ từ ngày 1 đến cuối tháng.
Trả lời:

**Q16. Chấm công bằng gì? Có phạt đi muộn không?**
Gợi ý: quét mã QR dán tại tiệm, mã đổi mỗi ngày; không kiểm tra GPS hay Wi-Fi trong MVP; ghi phút đi muộn, phạt tiền do quản lý nhập tay.
Trả lời:

### API (phase 6)

**Q21. App di động làm cho ai trước, và khi nào?** (cần trước phase 6, quyết định endpoint nào làm trước)
Gợi ý: trước mắt API phục vụ trang đặt lịch công khai (phase 7); app cho nhân viên tiệm (lễ tân, kỹ thuật viên xem lịch và hoa hồng) làm sau thử nghiệm, vì web trên điện thoại đã đủ dùng lúc đầu. App cho khách để sau, Zalo Mini App có thể thay.
Trả lời:

**Q22. Đồng ý cài `laravel/sanctum` (đăng nhập bằng token, gói chính chủ Laravel) và một gói sinh tài liệu OpenAPI (ví dụ `dedoc/scramble`) không?** (cần trước phase 6)
Gợi ý: cài cả hai. Sanctum là cách Laravel khuyên dùng cho app di động và trang cùng tên miền; gói tài liệu giúp người làm app không phải đoán dữ liệu. Agent cần Bee đồng ý trước khi cài gói mới.
Trả lời:

### Đặt lịch online (phase 7)

**Q17. Khách đặt online có cần xác minh số điện thoại (OTP) hay đặt cọc không?**
Gợi ý: không OTP, không cọc trong MVP; lịch online vào trạng thái "chờ xác nhận", lễ tân gọi lại. OTP qua SMS hoặc Zalo tốn phí, để khi có tiệm cần.
Trả lời:

### Sau MVP (phase 8 và 9)

**Q18. Nhắc lịch cho khách qua kênh nào?**
Gợi ý: email trước (miễn phí), sau đó Zalo ZNS khi có tiệm trả phí.
Trả lời:

**Q19. Giá dự kiến và thời gian dùng thử?**
Gợi ý: tính theo chi nhánh mỗi tháng, dùng thử 30 ngày; chốt con số sau phase 8.
Trả lời:

**Q20. Tên thương hiệu và tên miền chính thức? Repo GitHub để riêng tư không?**
Gợi ý: chốt trước phase 8. Repo nên chuyển sang Private trước khi có dữ liệu tiệm thật.
Trả lời:

## Phần 2: Kiểm thử tay theo phase

Chạy trên staging với dữ liệu mẫu, trên một điện thoại và một máy tính. Đánh dấu khi xong; lỗi tìm được ghi vào issue GitHub.

### Phase 1

- [ ] Đăng nhập bằng chủ tiệm mẫu trên điện thoại; mọi trang hiện có hiển thị tiếng Việt, kể cả thông báo lỗi khi bỏ trống ô bắt buộc.
- [ ] Sửa giá một dịch vụ, xóa một nhân viên; trang Nhật ký hiện đúng hai thao tác, đúng người, đúng giờ Việt Nam.
- [ ] Đăng nhập bằng chủ tiệm khác; không thấy nhật ký của tiệm thứ nhất.
- [ ] Quên mật khẩu: email hiện trong Mailpit (http://localhost:8026), đặt lại được.
- [ ] Chạy bản Docker theo phần A của `docs/deploy.md`; sao lưu bằng `docker/backup.sh`, xóa dữ liệu, khôi phục lại.

### Phase 2

- [ ] Đặt giờ mở cửa cho 2 chi nhánh khác nhau; thêm một ngày lễ.
- [ ] Xếp ca một tuần cho 8 nhân viên; sửa ca một ngày cho một người; thêm một ngày nghỉ phép.
- [ ] Kỹ thuật viên đăng nhập trên điện thoại, thấy đúng ca của mình, không sửa được.
- [ ] Nhập file khách mẫu có số trùng; app báo dòng trùng, không tạo khách trùng.
- [ ] Lễ tân tìm khách bằng 4 số cuối điện thoại.

### Phase 3

- [ ] Tạo lịch hẹn cho khách quen trên điện thoại, đếm thời gian (mục tiêu dưới 30 giây).
- [ ] Tạo lịch nhiều dịch vụ, mỗi dịch vụ một nhân viên.
- [ ] Thử xếp trùng giờ một nhân viên; app chặn và báo rõ lý do.
- [ ] Thử xếp ngoài ca hoặc ngày nghỉ; app chặn.
- [ ] Kéo thả đổi giờ, đổi người trên máy tính.
- [ ] Chuyển trạng thái đến "khách đã đến", "xong"; đánh "không đến" cho một lịch.
- [ ] Hai trình duyệt cùng đặt một giờ cho một nhân viên; chỉ một lịch được lưu.

### Phase 4

- [ ] Từ lịch hẹn "xong" tạo phiếu thu, thêm một dịch vụ phát sinh, giảm giá, in phiếu 80mm.
- [ ] Trả một phiếu bằng tiền mặt và VietQR; quét mã bằng app ngân hàng thấy đúng số tiền.
- [ ] Lễ tân thử hủy phiếu (bị chặn); quản lý hủy phiếu có lý do.
- [ ] Báo cáo cuối ngày khớp tổng các phiếu; xuất Excel mở được.

### Phase 5

- [ ] Cài hoa hồng cho 3 dịch vụ, ghi đè cho 1 nhân viên.
- [ ] Kỹ thuật viên quét QR vào ca, ra ca; quản lý sửa giờ một lần có lý do.
- [ ] Kỹ thuật viên xem hoa hồng hôm nay trên điện thoại, chỉ thấy số của mình.
- [ ] Chốt kỳ lương tháng mẫu; so với bảng tính tay; thử sửa sau khi chốt (bị chặn).

### Phase 6

- [ ] Lấy token bằng tài khoản lễ tân mẫu (Postman hoặc `curl`), xem lịch hôm nay, tạo một lịch hẹn; lịch hiện ngay trên web.
- [ ] Gọi API bằng token của tiệm khác; không thấy dữ liệu tiệm thứ nhất.
- [ ] Thu hồi thiết bị ở Settings; token cũ bị từ chối.
- [ ] Mở `/docs/api` trên staging; thấy đủ endpoint của các module.

### Phase 7

- [ ] Mở link đặt lịch trên điện thoại bằng 4G, đặt xong không cần tài khoản (mục tiêu dưới 1 phút).
- [ ] Giờ đã có lịch tại quầy không hiện ra trên trang online.
- [ ] Lễ tân thấy thông báo lịch mới và xác nhận được.
- [ ] Đặt liên tục nhiều lần bằng một số điện thoại; bị giới hạn.
- [ ] Tắt đặt online trong cài đặt; link báo tiệm tạm không nhận lịch.

### Phase 8

- [ ] Bản production có sao lưu hằng ngày và báo lỗi về email hoặc Sentry.
- [ ] Trang chính sách bảo mật và điều khoản mở được từ trang đăng nhập và trang đặt lịch.
- [ ] Mỗi tuần ghi phản hồi của từng tiệm vào `docs/pilot.md`.
