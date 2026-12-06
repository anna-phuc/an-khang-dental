# DESIGN REVIEW – An Khang Dental (an-khang-dental)

Người review: Senior UI/UX (vai trò review độc lập, chỉ đọc). Ngày: 2026-12-04.
Đã đọc: `handoff/design.md`, `handoff/PLAN.md` (mục 2, T06–T08, S2-AC*), `plan/cross-site-requirements.md`, `design/tokens.json`,
`design/elementor-kit.json`, `design/wireframes/*.html` + `wireframe.css`, và xem toàn bộ 16 ảnh `design/shots/*-375.png` / `*-1280.png`.

## Tóm tắt
- Hệ thống thị giác sạch, nhất quán, đúng chất nha khoa: một họ font, token rõ, tương phản AA đã tính, form có label/hint/lỗi bằng chữ. Desktop 1280 đã đạt mức portfolio.
- Vấn đề lớn nhất nằm ở mobile 375: 2 nút nổi gọi/WhatsApp (góc trái dưới) che nút "Book an appointment" của hero ngay màn đầu, che tên bác sĩ, dòng bảng giá, chữ bài viết; mobile cũng không có nút đặt lịch nào luôn thấy được (header chỉ có "Menu").
- Trust signal và luồng dịch vụ → đặt lịch tốt ở desktop; còn thiếu bằng cấp/ngôn ngữ bác sĩ, thẻ Emergency dẫn sai hành động, ảnh hero Braces không khớp nội dung.
- Mobile quá dài (Home 375 = 12.349 px), tab Pricing mobile chưa khớp hành vi Elementor FREE, breakpoint 1024 lệch giữa Kit và CSS.
- 1 Must, 10 Should, 1 Nit. Sửa xong DR-01 là đủ điều kiện để người dùng duyệt DESIGN; các Should nên làm trước khi Builder dựng (rẻ hơn sửa sau).

## Điểm mạnh
- Màu: đổi `#0FA3B1` sang `#0A7C88`/`#07646E` cho chữ/nút là quyết định đúng; bảng tương phản đầy đủ, có cả trường hợp xấu nhất trên ảnh parallax.
- Typography: Inter 1 file 48 KB tự host, thang cỡ chữ rõ, không chữ nào < 16 px, cột đọc 680 px / 18 px / 1.75 rất dễ đọc.
- Giá minh bạch xuyên suốt: giá trên thẻ dịch vụ, bảng giá tóm tắt Home, chip giá ở hero dịch vụ, aside giá sticky, dòng ước tính `aria-live` trong form, "final price confirmed after your exam" lặp nhất quán.
- Form: label phía trên, "(required)" bằng chữ, hint số US, lỗi có icon + chữ + `aria-describedby`, ref `AKD-…` ở trạng thái thành công, nhắc "Do not include medical details", `autocomplete`/`inputmode="tel"` đúng.
- Trung thực với demo: "4.9 demo rating", "Sample reviews written for this demo", dòng footer bắt buộc rõ ràng.
- Chuyển động có chừng mực, không reveal hero/LCP, tắt hết khi `prefers-reduced-motion`; parallax bằng `translate3d` thay vì `background-attachment: fixed`.
- Khả thi Elementor FREE: bảng mapping section → widget free rõ ràng, header/footer/nút nổi/404 làm bằng PHP trong `akd-child`, map facade 0 request trước khi bấm.
- Hero desktop cân đối (ảnh 480 px ≈ khối chữ), đúng yêu cầu xuyên site mục 4.

## Danh sách sửa

### DR-01 · Must · Mọi trang (mobile ≤ 767) · `design.md` mục Component "Nút nổi", `wireframe.css` `.float-contact`/`.to-top`, mọi wireframe
**Vấn đề:** Hai nút tròn 56 px cố định ở góc trái dưới (vùng `left 16–140 px, bottom 16–72 px`) đè lên nội dung căn trái. Bằng chứng ảnh 375×812: che icon và chữ "B" của nút "Book an appointment" trong hero Home ngay màn đầu (`home-375.png`); che H3 "Dr. Linh Nguyen" (`our-team-375.png`); che "Child exam"/"Fluoride treatment" (`pricing-375.png`); che đoạn mở bài (`single-post-375.png`); đè ảnh hero dịch vụ. Vi phạm WCAG 2.2 SC 2.4.11 Focus Not Obscured khi Tab tới phần tử nằm dưới nút. Đồng thời mobile không có CTA đặt lịch nào luôn thấy được (header chỉ có "Menu"), trong khi đây là mục tiêu chính của site.
**Đề xuất (làm ngay):** thay 2 nút tròn bằng **thanh hành động đáy** chỉ ở ≤ 767 px, vẫn giữ gọi + WhatsApp ở góc trái nên S2-AC12 (`a[href^="tel:"]` + `a[href*="wa.me"]` có `position: fixed`, ẩn ở 1280) vẫn đạt:
- `.akd-actionbar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 60; display: grid; grid-template-columns: 48px 48px 1fr; gap: 8px; padding: 8px 16px calc(8px + env(safe-area-inset-bottom)); background: #FFFFFF; border-top: 1px solid #D5E3E6; box-shadow: 0 -4px 16px rgba(14,42,49,.08); }` → cao 64 px.
- Ô 1 "Call": `<a href="tel:+14085550142" aria-label="Call An Khang Dental, (408) 555-0142">` 48×48, bo 12, nền `#07646E`, icon phone trắng 24 px.
- Ô 2 "WhatsApp": `<a href="https://wa.me/14085550142" target="_blank" rel="noopener" aria-label="Chat on WhatsApp (opens in a new tab)">` 48×48, bo 12, nền `#12603A`.
- Ô 3: nút chính `.btn` cao 48 px full-width, icon calendar-check, "Book now" → `/contact/#book`; trên trang chi tiết dịch vụ đổi thành "Book this service" → `#book` (cuộn trong trang); trên `/contact/` đổi thành "Call us" hoặc ẩn ô 3 (form đã ở ngay đó).
- `@media (max-width: 767px) { body { padding-bottom: 72px; } html { scroll-padding-bottom: 88px; } }` thay cho "footer +88 px".
- Back to top (≤ 767): `right: 16px; bottom: calc(80px + env(safe-area-inset-bottom)); width/height: 48px`.
- Ẩn thanh khi một `input/textarea/select` đang focus (JS `focusin`/`focusout` thêm class `akd-typing` lên `<html>`, `transform: translateY(100%)`, không animation khi reduced-motion) để không đè ô nhập khi bàn phím mở.
- Cập nhật `design.md` (Component + "Điểm cần người dùng duyệt" mục 5), `wireframe.css`, chụp lại toàn bộ `*-375.png`. Kiểm: ở 375×812 không phần tử tương tác nào của nội dung nằm dưới vùng `bottom 0–72 px` sau khi cuộn tới nó.

### DR-02 · Should · Home hero (mobile) · `wireframes/home.html`, `wireframe.css`
**Vấn đề:** Ảnh hero 4:3 (≈ 250 px) + eyebrow 2 dòng đẩy nút chính xuống `y ≈ 725–777` ở 375×812, tức là sát mép dưới; khi có thanh đáy DR-01 (64 px) nút sẽ bị cắt khỏi màn đầu.
**Đề xuất:** ≤ 767: ảnh hero `aspect-ratio: 16/9` (335×188), bo 16; padding-top hero 16 px; eyebrow mobile rút còn "Family dentistry · San Jose" (1 dòng; desktop giữ nguyên). Mục tiêu: đáy nút "Book an appointment" ≤ 660 px ở 375×812 (kiểm bằng `boundingBox`). Ảnh vẫn `fetchpriority="high"`, không reveal.

### DR-03 · Should · Our Team, thẻ bác sĩ Home, Pricing note, hero Home · `our-team.html`, `home.html`, `pricing.html`
**Vấn đề:** Trust signal cho nha khoa còn mỏng: thẻ bác sĩ chỉ có hậu tố DDS/DMD và số năm, không có đào tạo/ngôn ngữ; thông tin bảo hiểm/thanh toán chỉ nằm trong FAQ. Phòng khám "An Khang" ở San Jose mà không nói đến tiếng Việt là bỏ phí điểm khác biệt thật sự.
**Đề xuất (nội dung hư cấu, không dùng tên trường/hiệp hội thật):**
- Our Team, mỗi thẻ thêm danh sách `<dl>` 3 dòng (16 px, nhãn 600 `#12303A`, giá trị `#46606A`): "Education – Doctor of Dental Surgery (DDS)"; "Special training – e.g. 3D implant planning / Clear aligner therapy"; "Languages – English, Vietnamese" (Dr. Nguyen, Dr. Hoang) / "English" (Dr. Tran).
- Thẻ bác sĩ Home: thêm 1 dòng icon `message-circle` + "Speaks English & Vietnamese" cho 2 bác sĩ tương ứng.
- Hero Home: đổi ý thứ 3 "No surprise bills" thành "Most PPO plans accepted" (giá minh bạch đã có ở section Pricing).
- Ghi chú Pricing (`.note`): thêm câu "We accept most PPO plans, HSA/FSA cards, and offer monthly payment plans for treatment over $1,000." (khớp FAQ "Do you offer payment plans?").

### DR-04 · Should · Thẻ "Emergency Care" (Home, Services) · `home.html`
**Vấn đề:** Thẻ ghi "Call us and we will see you quickly" nhưng link lại là "Book this service" → form hẹn chờ xác nhận trong 1 ngày làm việc. Với ca khẩn cấp, luồng này sai và làm giảm tin cậy.
**Đề xuất:** link chính của thẻ = `<a href="tel:+14085550142">` icon phone + "Call (408) 555-0142"; link phụ dưới (16 px, `#07646E`) "or request a visit →" tới `/contact/?service=emergency#book`. Thêm chip tint nhỏ "Same-day when possible" trên tiêu đề. Giữ giá "From $120".

### DR-05 · Should · Hero trang Braces & Aligners, Teeth Whitening · `service-detail.html`, `design/assets/`, `CREDITS.md`
**Vấn đề:** Hero "Braces & Aligners" dùng ảnh có trụ implant ở chính giữa (niềng bị cắt ở mép phải) – người xem nhận ra ngay là ảnh implant, và trùng ảnh với thẻ tin tức về implant. Teeth Whitening chưa có ảnh. Trang chi tiết dịch vụ là trang trình diễn chính của portfolio.
**Đề xuất:** vẽ 2 minh họa SVG cùng phong cách và bảng màu với avatar bác sĩ (nền `#E4F4F6`, khối `#0A7C88`/`#07646E`/`#0FA3B1`, khung 4:3, ≤ 15 KB mỗi file): `braces-aligners.svg` (khay aligner trong suốt + hàng mắc cài), `teeth-whitening.svg` (hàng răng + thang màu trước/sau). Hoặc chọn ảnh Unsplash phù hợp (ghi nguồn trong `CREDITS.md`). Chụp lại `service-detail-*.png`.

### DR-06 · Should · Form đặt lịch + liên hệ (trạng thái) · `contact.html` khối "Form states", `service-detail.html`, `design.md` mục Form
**Vấn đề:** (a) Placeholder "(415) 555-0132" trong ô Phone cùng màu `#46606A` trông như đã điền sẵn, và lặp lại hint ngay dưới. (b) Thông báo lỗi chung "Please fix the highlighted field." dựa vào việc nhìn thấy viền đỏ; không liệt kê lỗi, không có link tới trường. (c) Chưa thiết kế trạng thái đang gửi (chống bấm 2 lần). (d) Ô ngày không cho biết Chủ nhật đóng cửa.
**Đề xuất:**
- Bỏ `placeholder` của Phone (giữ hint). Placeholder footer newsletter cũng nên bỏ (xem DR-12).
- Hộp tóm tắt lỗi ở ĐẦU form: `role="alert"`, `tabindex="-1"`, nhận focus sau khi server trả về; tiêu đề "Please fix 2 fields:" + danh sách link `<a href="#bk-phone">Phone: enter a valid US phone number…</a>`; giữ lỗi tại trường như hiện tại. Nền `#FCECEA`, chữ `#7F1B16`, viền trái 4 px `#B3261E`.
- Nút khi gửi: `aria-disabled="true"`, chữ "Sending…", spinner 20 px (tắt quay khi reduced-motion), nền giữ `#0A7C88` opacity .8.
- Thành công: khối `role="status"` nhận focus (`tabindex="-1"`), thêm dòng "What happens next: we will call you from (408) 555-0142 within one business day."
- Ô Preferred date: `min` = ngày mai, `max` = +6 tháng (khớp T06); hint "We are open Monday to Saturday." và mẫu lỗi "We are closed on Sundays. Please choose Monday to Saturday."
- Thêm 3 trạng thái trên vào khối "Form states (design reference)" và chụp lại `contact-*.png`.

### DR-07 · Should · Pricing tabs (mobile) · `pricing.html`, `design.md` mục Bảng giá
**Vấn đề:** Wireframe 375 cho tab pill cuộn ngang, tab thứ 4 bị cắt ("Orthoc…", "Implants & Restorative" ẩn hoàn toàn). Widget Tabs/Nested Tabs của Elementor FREE ở breakpoint mobile tự chuyển sang dạng accordion; muốn giữ pill cuộn ngang thì Builder phải viết CSS đè lên markup Elementor – dễ vỡ và khó kiểm ARIA.
**Đề xuất:** chấp nhận hành vi gốc của Elementor ở ≤ 767: 4 tiêu đề accordion cao 56 px, style giống FAQ (card bo 16, chữ 18/600, chevron, mục mở viền `#0A7C88`), mục "Preventive" mở sẵn; ≥ 768 giữ pill như hiện tại. Cập nhật wireframe + `pricing-375.png`. Không cần CSS đè cấu trúc widget.

### DR-08 · Should · Home + Our Team (mobile) – độ dài trang · `home.html`, `our-team.html`, `wireframe.css`
**Vấn đề:** Home 375 dài 12.349 px (~15 màn hình). 6 thẻ dịch vụ ~340 px/thẻ, 3 thẻ bác sĩ ~570 px/thẻ (ảnh minh họa ~370 px). Người dùng phải cuộn rất lâu mới tới giá, đánh giá, bản đồ.
**Đề xuất (≤ 767):**
- Thẻ dịch vụ dạng ngang gọn: `grid-template-columns: 48px 1fr; gap: 16px; padding: 20px`; ô icon 48 px bên trái; bên phải: H3 20 px, dòng giá, link. Ẩn đoạn mô tả bằng Responsive Visibility "Hide on Mobile" của Elementor (free). Mục tiêu ≈ 150 px/thẻ.
- Thẻ bác sĩ Home: ảnh minh họa `aspect-ratio: 16/10` với `object-position: 50% 30%` (đầu + vai), hoặc bố cục ngang avatar tròn 96 px + chữ. Our Team: ảnh 16/10 trên mobile.
- Mục tiêu: Home 375 ≤ 9.500 px. Ghi chú: `design.md` nói avatar là "minh họa không mặt", nhưng SVG có mắt và miệng – sửa câu mô tả cho khớp (hoặc bỏ mặt nếu muốn đúng "không mặt").

### DR-09 · Should · Link trong thẻ dịch vụ · `home.html`, `service-detail.html` (Related), trang Services
**Vấn đề:** 3 link "Learn more" + 3 link "Book this service" lặp lại trong cùng một lưới. Người dùng trình đọc màn hình (danh sách link) không phân biệt được; Lighthouse SEO audit "Links do not have descriptive text" bắt cụm "learn more" → có thể kéo điểm SEO xuống dưới gate 90.
**Đề xuất:** dùng chữ hiển thị duy nhất (làm được bằng widget Button của bản free, không cần custom attributes): "Whitening details →", "Braces details →", "Implant details →", "Book a check-up →", "Book fillings & crowns →", (Emergency theo DR-04). Thẻ tin tức giữ "Read article" (cả thẻ đã là một link).

### DR-10 · Should · Breakpoint 1024 · `elementor-kit.json` `layout.breakpoints`, `tokens.json`, `design.md` bảng Tokens
**Vấn đề:** Kit đặt `tablet: 1024` (Elementor hiểu là tablet tới hết 1024 px), còn CSS/header dùng `min-width: 1024px` cho desktop. Ở đúng 1024 px (iPad ngang) header là desktop nhưng hero/lưới Elementor đang ở layout tablet (ảnh nằm trên chữ, 2 cột), aside giá sticky bật trong khi nội dung xếp kiểu tablet.
**Đề xuất:** đặt `"breakpoints": { "mobile": 767, "tablet": 1023 }` trong Kit; sửa bảng tokens thành "Tablet 768–1023, Desktop ≥ 1024"; thêm viewport 1024 vào danh sách kiểm (ít nhất Home + service-detail).

### DR-11 · Should · Hiệu năng mobile (Lighthouse ≥ 75) · `design.md` mục Hiệu năng + Chuyển động
**Vấn đề:** Ảnh LCP hero 1600×1070 JPEG 224 KB, chưa có quy định `srcset/sizes` cho mobile; parallax chạy cả trên mobile (scroll handler + ảnh nền lớn) trong khi Elementor đã nặng, gate chỉ 75.
**Đề xuất:**
- Hero: `srcset` 800w/1200w/1600w, `sizes="(min-width: 1024px) 560px, calc(100vw - 40px)"`, xuất WebP q 75 (filter core `image_editor_output_format`, không cần plugin), mục tiêu bản 800w ≤ 70 KB.
- Parallax chỉ bật khi `(min-width: 1024px) and (pointer: fine)`; mobile/tablet: nền tĩnh + overlay 86%, ảnh nền 1200w q 70, lazy.
- Ghi rõ trong `design.md` thứ tự cắt giảm nếu Lighthouse < 75: (1) parallax, (2) reveal ở lưới thẻ, (3) ảnh nền dải CTA thay bằng nền `#07646E` phẳng.

### DR-12 · Nit · Chi tiết hiển thị · nhiều file
- Định dạng giá: bảng Home để "from" xếp trên giá làm dòng cao thấp không đều; dùng một dòng "From $3,200" căn phải, `font-variant-numeric: tabular-nums`; dùng chữ hoa "From" thống nhất với thẻ dịch vụ.
- Footer newsletter 1280: placeholder bị cắt "you@example.c"; bỏ placeholder (label "Email address" đã đủ) hoặc chia cột footer `1.1fr 1fr .8fr 1.4fr`.
- Our Team: "Book with Dr. Linh" → "Book with Dr. Nguyen" (cùng cách gọi họ như bài viết, FAQ).
- Related services 1280: 2 thẻ chừa trống cột thứ 3 → dùng lưới 2 cột `max-width: 840px` hoặc hiện 3 thẻ.
- Service detail mobile: aside giá lặp lại chip hero và nút "Book this service" ngay trước form có cùng tiêu đề → ẩn aside ở ≤ 1023 (Responsive Visibility, free).
- Home: giờ mở cửa xuất hiện 2 lần liền nhau (section "Find the clinic" + footer); chấp nhận được, nhưng có thể bỏ bảng giờ trong footer trên trang Home/Contact nếu muốn gọn.

GATE: CHANGES_REQUESTED – 1
