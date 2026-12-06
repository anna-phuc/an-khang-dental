# Design – An Khang Dental

Hướng: phòng khám nha khoa sạch, tin cậy, ấm. Nền trắng và xám-xanh rất nhạt, xanh ngọc đậm (`#0A7C88`) cho nút/link, ảnh phòng khám sáng, bo góc 12–20 px, nhiều khoảng trắng. Chỉ tiếng Anh (en_US), giá USD, một họ font Inter. Dựng bằng Elementor FREE (Container Flexbox + widget cổ điển), header/footer trong `akd-child`. Không framework CSS; JS chuyển động tự viết (< 3 KB).

## Tokens (màu, font, cỡ chữ, spacing, bo góc, breakpoint) – nguồn: design/tokens.json
Builder: `design/elementor-kit.json` mô tả Global Colors/Fonts cho `seed/elementor/kit.php` (T03); `design/tokens.json` là nguồn cho biến CSS trong `akd-child/assets/css/main.css` (T08). Hai file này khớp nhau; wireframe dùng cùng giá trị trong `:root` của `wireframes/wireframe.css`.

| Nhóm | Giá trị | Elementor Global |
| --- | --- | --- |
| Primary (nút, link trên trắng) | `#0A7C88` | Primary |
| Primary dark (hover, link trên nền tint, tab chọn, band) | `#07646E` | Secondary |
| Primary bright (CHỈ trang trí: viền hover, minh họa; không làm chữ trên trắng) | `#0FA3B1` (màu gợi ý của spec) | Accent |
| Chữ / chữ phụ | `#12303A` / `#46606A` | Text / Muted Text |
| Nền / nền xen kẽ / tint (chip, ô icon, note) | `#FFFFFF` / `#F2F8F9` / `#E4F4F6` | White / Surface Alt / Tint |
| Viền trang trí / viền ô nhập | `#D5E3E6` / `#6B868D` | Border / (chỉ CSS) |
| Nền tối (footer, top bar, overlay parallax 86%) | `#0E2A31` | Ink Dark |
| Chữ trên nền tối / phụ / nhấn | `#E6EEF0` / `#A9BFC4` / `#5FD3DE` | On Dark / (CSS) / On Dark Accent |
| Sao đánh giá | `#B86E00` | Star |
| Trạng thái | success `#1E7A45`, danger `#B3261E`, focus ring `#1F5FBF` (3 px, offset 2 px), WhatsApp `#12603A` | Success / Danger |
| Font | Inter (variable 400–700), một họ, tự host woff2 latin 48 KB, `font-display: swap`; Elementor `elementor_google_font`=0 | Global Fonts bên dưới |
| Cỡ chữ mobile / tablet / desktop (px) | body 16/16/17 · lead 18/19/20 · H3 20/22/24 · H2 28/34/40 · H1 36/44/48 · hero 36/44/52 · eyebrow 16 · nút 16. KHÔNG chữ nào dưới 16 px. Bài viết 18 px, line-height 1.75, cột 680 px | Heading, Subheading, Body, Button, Hero H1, Section H2, Card H3, Lead, Eyebrow, Price |
| Line-height | body 1.6, heading 1.2, display 1.1 | trong từng Global Font |
| Spacing | bước 8 px (8, 16, 24, 32, 40, 48, 64, 80, 96); gutter 20/32/40; section dọc 56/72/96 | Elementor Site Settings > Layout |
| Container | 1240 px (nội dung 1160 + gutter 40) | Layout > Content Width |
| Bo góc | input 10, nút 12, card 16, ảnh 20, pill 999 | Kit Buttons radius 12 |
| Bóng | sm / md / lift (xem tokens.json); thẻ hover dùng lift | Custom CSS (`akd-child`) |
| Điều khiển | cao 52 px (input + nút), vùng chạm ≥ 44 px | — |
| Breakpoint | viewport kiểm 375 / 768 / 1024 / 1280 / 1920 (chụp thêm 1024 cho Home + service-detail). Elementor: Mobile ≤ 767, Tablet 768–1023 (Kit breakpoint tablet = 1023), Desktop ≥ 1024. Header: menu ngang từ 1024, hamburger dưới đó | Kit Layout > Breakpoints |

### Global Fonts (Kit)
Heading (Inter 700, 1.15), Subheading (Inter 600), Body (Inter 400), Button/UI (Inter 600 16 px), thêm custom: `Hero H1` 52/44/36, `Section H2` 40/34/28, `Card H3` 24/22/20, `Lead` 20/19/18, `Eyebrow` 16 uppercase 600 letter-spacing .08em, `Price` 18 bold. Giá trị đầy đủ trong `design/elementor-kit.json`.

### Font tự host
`design/assets/fonts/inter-var-latin.woff2` (48 KB, SIL OFL 1.1, lấy từ Google Fonts, subset latin vì site chỉ tiếng Anh) + `fonts.css` có `@font-face` (`font-weight: 400 700`). Builder chép vào `akd-child/assets/fonts/`, preload đúng 1 file (`<link rel="preload" as="font" type="font/woff2" crossorigin>`), 0 request tới `fonts.googleapis.com`/`gstatic`. Fallback: `system-ui, -apple-system, 'Segoe UI', Roboto, Arial`. Nếu cần tải lại: mở `https://fonts.googleapis.com/css2?family=Inter:wght@400..700&display=swap` bằng User-Agent trình duyệt hiện đại, lấy URL ở khối `/* latin */`.

## Độ tương phản đã kiểm (công thức WCAG 2.x, tính bằng script)
| Cặp màu | Tỷ lệ | Đạt AA? |
| --- | --- | --- |
| Chữ `#12303A` trên trắng / `#F2F8F9` / tint `#E4F4F6` | 13.9:1 / 13.0:1 / 12.3:1 | Có (AAA) |
| Chữ phụ `#46606A` trên trắng / `#F2F8F9` / tint | 6.7:1 / 6.2:1 / 5.9:1 | Có |
| Trắng trên nút `#0A7C88` | 4.9:1 | Có |
| Trắng trên hover / band `#07646E` | 6.9:1 | Có |
| Link `#0A7C88` trên trắng | 4.9:1 | Có |
| Link `#0A7C88` trên `#F2F8F9` | 4.6:1 | Có (sát ngưỡng) |
| `#0A7C88` trên tint `#E4F4F6` | 4.4:1 | KHÔNG cho chữ: trên tint dùng `#07646E` |
| `#07646E` trên trắng / `#F2F8F9` / tint | 6.9:1 / 6.4:1 / 6.1:1 | Có |
| Primary bright `#0FA3B1` trên trắng | 3.05:1 | Không cho chữ; chỉ trang trí (icon lớn, viền) |
| Chữ footer `#E6EEF0` / trắng trên `#0E2A31` | 12.8:1 / 15.1:1 | Có |
| Chữ phụ footer `#A9BFC4` trên `#0E2A31` | 7.8:1 | Có |
| Nhấn `#5FD3DE` trên `#0E2A31`; chữ `#0E2A31` trên nút `#5FD3DE` | 8.5:1 | Có |
| Chữ trắng trên ảnh parallax, trường hợp xấu nhất (điểm ảnh trắng dưới overlay 86% = `#30484E`) | 9.7:1 | Có |
| `#5FD3DE` trên ảnh parallax xấu nhất | 5.5:1 | Có |
| Trắng trên nút WhatsApp `#12603A` | 7.6:1 | Có |
| Danger `#B3261E` trên trắng; chữ `#7F1B16` trên `#FCECEA` | 6.5:1 / 8.9:1 | Có |
| Success: chữ `#11522E` trên `#E8F5EE`; `#1E7A45` trên trắng | 8.3:1 / 5.4:1 | Có |
| Viền ô nhập `#6B868D` trên trắng (UI, cần 3:1) | 3.9:1 | Có |
| Viền ô nhập trên `#F2F8F9` | 3.6:1 | Có |
| Focus ring `#1F5FBF` trên trắng (cần 3:1) | 6.1:1 | Có |
| Sao `#B86E00` trên trắng (đồ họa, cần 3:1; có `aria-label` "5 out of 5 stars") | 4.0:1 | Có |

Viền `#D5E3E6` chỉ trang trí. Không đặt chữ lên ảnh không có overlay.

## Wireframe
HTML tĩnh, CSS dùng chung `wireframes/wireframe.css` (tokens ở `:root`), JS demo `wireframes/wireframe.js` (reveal, back-to-top, parallax, tab, ước tính giá, map facade; mọi chuyển động tắt khi `prefers-reduced-motion`). Nội dung tiếng Anh thật, mở bằng `file://`. Ảnh/font tham chiếu `../assets/`. Ảnh chụp dùng `reducedMotion: 'reduce'` (để phần reveal hiện đủ) và đã cuộn qua trang để tải ảnh lazy. Đã kiểm bằng script: scrollWidth = viewport ở 375 và 1280 trên cả 8 trang, 0 chữ < 16 px, đúng 1 `<h1`/trang. Hero Home 1280: ảnh 480 px cao / khối chữ 480 px (tỷ lệ 1.0, yêu cầu ≥ 0.9), ảnh rộng 548 px = 47% nội dung (≥ 45%); ở 1024 tỷ lệ 1.0. Mobile 375: đáy nút "Book an appointment" ở y = 648 px (≤ 660), Home dài 9.098 px (trước 12.349).

| File | Trang (template) | Ảnh chụp 375 / 1280 | Ghi chú responsive |
| --- | --- | --- | --- |
| design/wireframes/home.html | Home (9 section) | shots/home-375.png / home-1280.png | Hero: 2 cột `1fr 1fr` từ 1024 (ảnh `height:100%`, `min-height:480`), dưới 1024 ảnh nằm TRÊN chữ (4:3 tablet, 16:9 ≤ 767). Lưới dịch vụ 3/2/1 cột, bác sĩ 3/2/1, "Why choose us" 4/2/1. Nút hero xếp dọc full-width dưới 480 px. |
| design/wireframes/service-detail.html | Service detail (`single-akd_service.php`, 3 trang dùng chung) | shots/service-detail-375.png / -1280.png | Hero chữ + ảnh; nội dung + aside giá (sticky ≥ 1024, dưới nội dung trên mobile); `#book` form 2 cột từ 768, 1 cột mobile; 2 thẻ dịch vụ liên quan. |
| design/wireframes/pricing.html | Pricing (Tabs) | shots/pricing-375.png / -1280.png | ≥ 768 tab dạng pill; ≤ 767 Elementor Tabs tự thành accordion (4 tiêu đề 56 px kiểu FAQ, "Preventive" mở sẵn). |
| design/wireframes/our-team.html | Our Team | shots/our-team-375.png / -1280.png | Thẻ bác sĩ mở rộng: 1 cột mobile, ảnh + chữ 2 cột từ 768. |
| design/wireframes/contact.html | Contact & Book (`#book`, form liên hệ, trạng thái form) | shots/contact-375.png / -1280.png | Form đặt lịch + cột thông tin (giờ, địa chỉ, map facade) 2 cột từ 1024; form liên hệ nằm dưới. Cuối trang có khối "Form states (design reference)" chỉ để tham chiếu, KHÔNG dựng thành section. |
| design/wireframes/news.html | News (posts page / archive) | shots/news-375.png / -1280.png | Lưới bài 3/2/1; phân trang ô 48 px; band newsletter một hàng. |
| design/wireframes/single-post.html | Single post | shots/single-post-375.png / -1280.png | Ảnh 16:9, cột đọc 680 px 18 px, CTA "Book an appointment" + hộp tác giả, KHÔNG bình luận. |
| design/wireframes/404.html | 404 (`404.php`) | shots/404-375.png / -1280.png | Một cột, tìm kiếm một hàng (input + nút cùng cao 52 px), nút "Back to home" + "Contact us". |

Trang không có wireframe riêng dùng lại component: Services (lưới 6 thẻ của Home + dải CTA), About (số liệu 4 ô dùng style `.chip`/`.service-card`, ảnh `clinic-orange-chair.jpg`, dải CTA), About this project và Privacy Policy (cột `.prose` 680 px).

### Ghi chú widget Elementor FREE theo section (Home)
| Section | Dựng bằng | Ghi chú |
| --- | --- | --- |
| Header / footer / 404 / nút nổi / back-to-top | PHP trong `akd-child` (KHÔNG Elementor; free không có Theme Builder) | menu `menu-1`, vị trí `footer` |
| 1 Hero | Container (row, 2 con `1fr 1fr`, `align-items: stretch`) > Container chữ (Heading H1 Global `Hero H1`, Text Editor `Lead`, Container nút gồm 2 Button, Icon List 3 ý) + Container ảnh (Image widget, CSS `height:100%; object-fit:cover`, `min-height:480px`). Tablet/mobile: column, ảnh `order:-1`, 4:3 | KHÔNG class `akd-reveal`; ảnh `fetchpriority="high"`, không lazy; template `AKD Hero` |
| 2 Dịch vụ | Container grid (3 cột / tablet 2 / mobile 1) > 6 × `AKD Service Card`: Container (class `akd-card`) + Icon (ô tint 56 px) + Heading H3 + Text Editor + Heading giá (Global `Price`) + Button kiểu link | class `akd-reveal` trên mỗi card; 3 thẻ trỏ `/services/<slug>/`, 3 thẻ trỏ `/contact/?service=<key>#book` |
| 3 Why choose us | Container `.akd-parallax` (overflow hidden) > Container con `.akd-parallax__bg` (position absolute, top/bottom -15%, Background Image + Background Overlay `Ink Dark` 86%) + Container nội dung (relative) > Heading + grid 4 × Icon Box | Parallax làm bằng JS `translate3d` trên `.akd-parallax__bg`, KHÔNG dùng `background-attachment: fixed`; Container Position absolute có ở bản free |
| 4 Bác sĩ | Container grid 3 > 3 × `AKD Doctor Card`: Image (SVG) + Heading + Text + Icon List | ảnh SVG minh họa phẳng (có mắt/miệng đơn giản), không ảnh người thật |
| 5 Bảng giá tóm tắt | Container 2 cột > Heading + Text Editor + Button; HTML widget chứa `<table class="price-table">` | HTML widget là free; trang Pricing dùng widget Tabs (free) + HTML/Text Editor có bảng |
| 6 Đánh giá | Container grid 3 > Testimonial widget (free) hoặc Icon + Text Editor | tên hư cấu; sao là SVG có `aria-label` |
| 7 FAQ | Accordion widget (free) 6 mục, mục đầu mở; template `AKD FAQ` | kiểm ARIA/phím Tab (T16) |
| 8 Bản đồ + giờ | Container 2 cột > HTML/Shortcode widget (map facade: SVG nền + nút "Load map", JS tạo iframe `loading="lazy"` + `title`) + Heading + Icon List + HTML bảng giờ | 0 request tới `google.com/maps` trước khi bấm; có link mở bản đồ cho người tắt JS |
| 9 Dải CTA | Container `.akd-parallax` như mục 3 > Heading + Text Editor + Button + dòng điện thoại; template `AKD Book CTA` | nút nền trắng chữ `#07646E` trên overlay tối |
| Form đặt lịch / liên hệ / newsletter | Shortcode widget `[akd_booking_form service="<key>"]`, `[akd_contact_form]`, `[akd_newsletter_form]` | markup do `akd-core`, style trong `main.css` theo mục Form dưới |

## Component (nút, card, form, header, footer có dòng demo)
- **Header** (`akd-child`): top bar tối (chỉ ≥ 1024) giờ mở cửa + số điện thoại; thanh chính sticky cao 72 px, nền trắng, viền dưới `border`. Trái: logo (dấu răng + chữ "An Khang **Dental**" bằng HTML, không dùng ảnh). Giữa: Home, Services (dropdown 3 trang chi tiết, mở bằng hover VÀ `:focus-within`), Pricing, Our Team, About, News, Contact; mục hiện tại gạch chân 3 px primary. Phải: nút "Book now" (`/contact/#book`). Dưới 1024: nút "Menu" 48 px (`<details>`, không cần JS) mở panel full-width, link 52 px, Services kèm 3 link con, nút "Book now" full-width. Có "Skip to content".
- **Nút**: chính = nền primary, chữ trắng 16/600, cao ≥ 52 px, padding 12×28, bo 12, hover `primary-dark`, icon 24 px tùy chọn (calendar-check cho "Book an appointment"). Phụ = viền 2 px `primary-dark`, trong suốt, hover đảo màu. Trên nền tối: `btn--light` (nền trắng, chữ `#07646E`). Mỗi khối chỉ 1 nút chính. Mobile: nút xếp dọc full-width dưới 480 px.
- **Card dịch vụ**: nền trắng, viền 1 px `border`, bo 16, padding 32/24, ô icon 56 px nền tint (hover: đổi nền primary, icon trắng, scale 1.08), H3, mô tả `muted`, giá ("From **$95**"), link "Learn more →" hoặc "Book this service →". Hover/`:focus-within`: nâng 4 px + bóng `lift` + viền `#0FA3B1`.
- **Card bác sĩ**: ảnh minh họa SVG tỉ lệ 4:4.4 sát mép trên (hover zoom 1.05 trong khung `overflow:hidden`), tên + bằng cấp (H3), chức danh (primary-dark, 600), chuyên môn, icon award + "N years of experience". Trang Our Team: bản mở rộng ngang, thêm tag chuyên môn và nút "Book with Dr. …".
- **Card bài viết**: ảnh 3:2 (hover zoom), ngày · tác giả, H3 22 px, excerpt `muted`, "Read article →"; toàn card chỉ một link (tiêu đề, `::after` phủ card).
- **Bảng giá**: `<table>` 2 cột, header nền tint, dòng cách nhau viền `border`, giá căn phải 18 px bold, chữ "from" nhỏ trên giá khi là giá khởi điểm; hover dòng nền `surface-alt`. Tabs (trang Pricing): 4 tab dạng pill cao 48 px, tab chọn nền `primary-dark` chữ trắng, điều hướng mũi tên/Home/End, panel `role="tabpanel"`; ghi chú "Prices start at… final price confirmed after your exam" trong `.note` (viền trái 4 px primary, nền tint).
- **Testimonial**: card, 5 sao (`#B86E00`, `role="img" aria-label="5 out of 5 stars"`), trích dẫn 18 px, avatar chữ cái tròn nền tint, tên + dịch vụ. Dòng "Sample reviews written for this demo".
- **FAQ**: danh sách card bo 16, câu hỏi 18/600 cao ≥ 64 px, chevron xoay 180° khi mở, mục mở viền primary.
- **Form** (đặt lịch, liên hệ): card trắng, viền, bóng `md`, padding 24/40; nhãn phía trên 16/600 kèm "(required)" bằng chữ (không chỉ dấu *); input/select cao ≥ 52 px, nền trắng, viền `#6B868D` 1 px, bo 10; textarea 140 px; focus = outline 3 px `#1F5FBF`; hint 16 px `muted`; lỗi: viền `danger` 2 px + dòng lỗi có icon + chữ (không chỉ dựa màu), `aria-describedby`, `aria-invalid`; thông báo thành công/lỗi chung trong `role="status"`; honeypot `.hp` ẩn (`aria-hidden`, `tabindex=-1`). Form đặt lịch: Full name, Email, Phone (hint "US number, for example (415) 555-0132."), Preferred date, Service (dropdown, chọn sẵn theo `service=`), dòng ước tính `role="status" aria-live="polite"` ("Starting from $4,800 – final price confirmed after your exam."), Notes ("Do not include medical details."), Consent, nút "Request appointment" full-width. Form liên hệ: Name, Email, Topic (General question / Insurance question / Appointment change / Other), Message, Consent, "Send message". Mẫu lỗi điện thoại: "Please enter a valid US phone number, for example (415) 555-0132." Trang cảm ơn: "Thank you, your request was received. Your reference is AKD-2026114."
- **Form MỘT HÀNG (newsletter, tìm kiếm 404)**: `.one-row` = một khung viền 1 px bo 12, input và nút `display:flex; align-items:stretch`, CÙNG cao 52 px, cùng hàng ở mọi chiều rộng từ 360 px (input `min-width:0; flex:1`, nút padding 20 px mobile / 28 px từ 768), focus bao quanh cả cụm (outline 3 px trên khung). Nhãn "Email address" phía trên; dòng dưới "We'll only use your email to send dental tips." (không hứa gửi theo lịch/unsubscribe). Trong footer tối: nút nền `#5FD3DE` chữ `#0E2A31`.
- **Footer** (`akd-child`): nền `ink-dark`, 4 cột (giới thiệu + logo; Visit us: địa chỉ, điện thoại, giờ; Explore; Dental tips + newsletter một hàng), 1 cột mobile, 2 cột tablet. Đáy: dòng demo bắt buộc **"Portfolio demo website – not a real clinic"** (trắng, 600) + menu footer (About this project, Privacy Policy, Contact). Padding đáy +88 px trên mobile để không bị nút nổi che.
- **Thanh hành động đáy** (`akd-child`, chỉ ≤ 767 px, DR-01): `position: fixed` đáy, cao 64 px (padding 8 + `env(safe-area-inset-bottom)`), nền trắng, viền trên + bóng nhẹ; lưới `48px 48px 1fr`, gap 8: (1) Call `tel:+14085550142` nền `#07646E`, `aria-label="Call An Khang Dental, (408) 555-0142"`; (2) WhatsApp `https://wa.me/14085550142` nền `#12603A`, `target="_blank" rel="noopener"`; (3) nút chính cao 48 px "Book now" → `/contact/#book`, trên trang dịch vụ đổi "Book this service" → `#book`, trên `/contact/` đổi "Call us". `body { padding-bottom: 72px }` và `html { scroll-padding-bottom: 88px }` ở ≤ 767; ẩn thanh (`translateY(100%)`) khi input/textarea/select đang focus (class `akd-typing` trên `<html>`). ≥ 768 thanh ẩn. Back to top: góc phải, cách đáy 80 px trên mobile (48 px), 24 px từ 768.
- **Chuyển động** (JS ~2 KB, không thư viện; mọi thứ tắt khi `prefers-reduced-motion: reduce`):
  - Hover ảnh: ảnh thẻ `scale(1.05)` 400 ms trong khung `overflow:hidden`; thẻ nâng 4 px + bóng; cả hai cũng chạy khi `:focus-within`.
  - Scroll reveal: class `.akd-reveal` (IntersectionObserver, dịch lên 16 px + mờ dần 600 ms, so le 60 ms giữa các anh em); chỉ bật khi JS thêm `akd-js` vào `<html>` (không JS thì hiện sẵn); KHÔNG áp cho hero/LCP, header, footer.
  - Back to top: `<button aria-label="Back to top">` tròn 52 px nền `ink-dark`, hiện sau khi cuộn > 600 px, cuộn mượt (nhảy thẳng nếu reduced-motion), trả focus về `#main`.
  - Parallax: chỉ 2 chỗ (Why choose us, dải CTA) và CHỈ khi `(min-width:1024px) and (pointer:fine)`, mobile/tablet nền tĩnh; lớp `.akd-parallax__bg` lớn hơn section 15% mỗi đầu, dịch tối đa 12% chiều cao section bằng `translate3d` qua `requestAnimationFrame` + `scroll` passive; không `background-attachment: fixed`; overlay `#0E2A31` 86%.
  - Reduced motion: reveal hiện ngay (opacity 1), parallax `transform:none`, không zoom/nâng/chuyển động mũi tên, `scroll-behavior:auto`; hover chỉ đổi màu.
- **Khác**: breadcrumb (16 px, `muted`, ngăn bằng "/"), chip (pill nền tint, icon 20 px), pagination (ô 48 px), hộp tác giả (avatar chữ cái), `.cta-card` cuối bài, map facade (nền SVG tự vẽ + nút "Load map" + link "Open in Maps").

## Logo, icon, ảnh (nơi dùng, alt gợi ý, nguồn – xem design/assets/CREDITS.md)
- `design/logo.svg`: dấu răng trắng trong ô bo xanh ngọc + wordmark "An Khang **Dental**" (Inter 700/500). Khi dựng nên render chữ bằng HTML (như wireframe) và dùng SVG chỉ cho dấu răng; alt/`aria-label` "An Khang Dental". Tự thiết kế, không giống thương hiệu thật.
- `design/favicon.svg`: dấu răng trên ô bo `#0A7C88`. Builder dùng làm `site_icon`/`<link rel="icon" type="image/svg+xml">`; PNG 180/512 là tùy chọn.
- `design/icons/` (28 file, 24×24, stroke 1.75, `currentColor`, tự vẽ kiểu Lucide, một bộ duy nhất): tooth (Check-up), sparkles (Whitening), braces, implant, shield-check (Fillings & Crowns), emergency, phone, message-circle (WhatsApp), calendar, calendar-check (đặt lịch, same-week), clock, map-pin, arrow-right, arrow-up (Back to top), chevron-down, menu, close, check, star, heart (gentle care), scan (3D imaging), tag (giá), mail, user, search, award, info, alert. Trang trí: `aria-hidden="true"`; nút chỉ có icon phải có `aria-label`. Khuyến nghị inline sprite `<symbol>` như wireframe; trong Elementor dùng HTML widget chứa SVG inline (hoặc widget Icon với thư viện có sẵn); không upload SVG vào Media để khỏi cần plugin cho phép SVG.
- `design/assets/` (6 ảnh Unsplash, tổng 0.97 MB cùng font; từng ảnh ≤ 225 KB; Builder tạo thêm bản 800/1200 px khi import):

| Ảnh | Dùng cho | Alt gợi ý |
| --- | --- | --- |
| clinic-treatment-room.jpg (1600×1070) + clinic-treatment-room-1200.jpg (158 KB) + clinic-treatment-room-800.jpg (88 KB) | Home hero (LCP, `fetchpriority="high"`, `srcset` 800/1200/1600, `sizes="(min-width:1024px) 560px, calc(100vw - 40px)"`) | "Bright treatment room at An Khang Dental with a teal dental chair and soft window light" |
| clinic-orange-chair.jpg | Nền parallax "Why choose us", CTA Pricing, About | trang trí (`alt=""`, là background) |
| clinic-blue-chair.jpg | Nền parallax dải CTA, trang Our Team | trang trí |
| dental-mirror.jpg (1000×1500) | News bài 1, hero single post | "Close-up of a dental mirror in a bright clinic" |
| braces-aligners.svg, teeth-whitening.svg (800×600, minh họa tự vẽ) | Hero trang Braces & Aligners / Teeth Whitening |
| implant-braces-models.jpg | News bài 2 | "Dental models showing teeth with braces and an implant" |
| implant-crown.jpg (1000×1500) | News bài 3, hero trang Dental Implants | "Gloved hand holding a dental implant with a porcelain crown" |
| doctors/dr-linh-nguyen.svg, dr-marcus-tran.svg, dr-emily-hoang.svg | Thẻ bác sĩ (Home, Our Team) | "Illustration of Dr. Linh Nguyen" … |

  Hero trang Dental Implants dùng `implant-crown.jpg` (cắt 4:3, `object-position: 50% 35%`). Ảnh Home hero: `width`/`height` đúng, các ảnh khác `loading="lazy"` luôn có `width`/`height` để CLS < 0,1.

## Hiệu năng (mục tiêu Lighthouse mobile Home ≥ 75)
1 họ font, 1 file 48 KB, preload; CSS một file nhỏ, không framework; JS < 3 KB `defer`; hero ảnh có kích thước + `fetchpriority="high"`, không reveal; icon inline SVG (không Font Awesome/eicons); ảnh parallax là nền, tải lazy (Elementor lazy-load background experiment), overlay đậm nên có thể dùng ảnh 1200 px, JPEG q ≈ 70. Wireframe tĩnh chưa chạy Lighthouse (thuộc T17).

## Công cụ chụp ảnh
Playwright có sẵn trong `qa/node_modules` (script đặt ở thư mục scratch ngoài repo, `channel: 'chrome'`, fallback chromium), full page, 375×812 và 1280×900, `reducedMotion: 'reduce'`. Không cài thêm gì.

## Sửa theo DESIGN-REVIEW
Nguồn: `handoff/DESIGN-REVIEW.md` (CHANGES_REQUESTED – 1). Wireframe, `tokens.json`, `elementor-kit.json` và ảnh chụp 375/1280 (thêm 1024 cho Home + service-detail) đã cập nhật và đã xem lại.

| Mã | Đã làm gì / lý do nếu không làm |
| --- | --- |
| DR-01 (Must) | Thay 2 nút nổi bằng thanh hành động đáy 64 px ≤ 767 (Gọi + WhatsApp + Book now / Book this service / Call us), `body` padding-bottom 72 px, `scroll-padding-bottom` 88 px, Back to top nâng lên 80 px, thanh ẩn khi field focus (`akd-typing`). S2-AC12 vẫn đạt (`a[href^="tel:"]`, `a[href*="wa.me"]` `position: fixed` ở 375, ẩn ở 1280). Đã xem ảnh: không còn nút đè nội dung. |
| DR-02 | Hero ≤ 767: ảnh 16:9 bo 16, padding-top 16, eyebrow rút còn "Family dentistry · San Jose" (desktop giữ bản đầy đủ). Đáy nút chính y = 648 px ở 375×812 (≤ 660). Ảnh vẫn `fetchpriority="high"`, không reveal. |
| DR-03 | Our Team: thêm `<dl>` Education / Special training / Languages cho từng bác sĩ (nội dung hư cấu, không tên trường thật); thẻ bác sĩ Home thêm dòng "Speaks English & Vietnamese" cho 2 bác sĩ; hero ý 3 = "Most PPO plans accepted"; `.note` ở Pricing thêm câu PPO/HSA/FSA/payment plans. |
| DR-04 | Thẻ Emergency Care: link chính "Call (408) 555-0142" (`tel:`), link phụ "or request a visit →" tới `/contact/?service=emergency-care#book`, chip "Same-day when possible", giữ "From $120". |
| DR-05 | Vẽ 2 minh họa SVG cùng bảng màu avatar: `braces-aligners.svg` (hero Braces & Aligners), `teeth-whitening.svg` (hero Teeth Whitening); ghi trong CREDITS.md. Ảnh implant chỉ còn ở News và trang Implants. |
| DR-06 | Bỏ placeholder Phone (giữ hint); hộp tóm tắt lỗi `role="alert"` `tabindex="-1"` có link tới trường; trạng thái "Sending…" (`aria-disabled`, spinner tắt quay khi reduced-motion); thành công nhận focus + "What happens next…"; Preferred date có hint "We are open Monday to Saturday." + mẫu lỗi Chủ nhật. Cả 4 trạng thái nằm trong khối "Form states" của `contact.html`. `min`/`max` của ô ngày do T06 (server) thực hiện. |
| DR-07 | Pricing ≤ 767 theo hành vi gốc Elementor Tabs → accordion (4 tiêu đề 56 px kiểu FAQ, Preventive mở sẵn); ≥ 768 giữ pill. Wireframe có cả hai chế độ, không CSS đè cấu trúc widget. |
| DR-08 | Mobile: thẻ dịch vụ ngang gọn (icon 48 px trái, ẩn mô tả bằng Responsive Visibility "Hide on Mobile"), thẻ bác sĩ Home ngang (avatar tròn 80 px + chữ), thẻ Our Team ảnh 16:10 `object-position: 50% 30%`, "Why choose us" dạng hàng icon + chữ, section-y 48 px, hero 16:9. Home 375 từ 12.349 → 9.098 px (mục tiêu ≤ 9.500). Đã sửa mô tả avatar (SVG có mắt/miệng, ghi "minh họa phẳng"). |
| DR-09 | Chữ link thẻ dịch vụ duy nhất: "Book a check-up", "Whitening details", "Braces details", "Implant details", "Book fillings & crowns", Emergency theo DR-04; thẻ liên quan ở service-detail cùng quy tắc. Thẻ tin tức giữ "Read article". |
| DR-10 | Kit `breakpoints.tablet` = 1023; bảng Tokens ghi Tablet 768–1023; thêm viewport 1024 vào danh sách kiểm và chụp 1024 cho Home + service-detail (hero cân đối ở 1024: tỷ lệ 1.0). |
| DR-11 | Hero `srcset` 800/1200/1600 + `sizes`; bản 800w 88 KB (WebP q 75 để Builder làm bằng filter `image_editor_output_format`, mục tiêu 800w ≤ 70 KB; `sips` không xuất WebP nên wireframe dùng JPEG). Parallax chỉ khi `(min-width:1024px) and (pointer:fine)`, còn lại nền tĩnh + overlay 86%, ảnh nền 1200w q 70 lazy. Thứ tự cắt giảm nếu Lighthouse < 75: (1) parallax, (2) reveal ở lưới thẻ, (3) ảnh nền dải CTA thay bằng nền phẳng `#07646E`. |
| DR-12 (Nit) | Đã làm: giá dạng "From $3,200" một dòng căn phải + `tabular-nums`; bỏ placeholder newsletter; "Book with Dr. Nguyen/Tran/Hoang"; aside giá ẩn ≤ 1023 (Responsive Visibility). Không làm: cột thứ 3 trống ở Related services (2 thẻ là đủ) và bỏ bảng giờ ở footer Home (chấp nhận lặp, giờ mở cửa là thông tin quan trọng). |

## Điểm cần người dùng duyệt
1. Màu: xanh ngọc spec gợi ý `#0FA3B1` chỉ đạt 3.05:1 trên trắng nên KHÔNG dùng cho nút/chữ; thay bằng `#0A7C88` (nút/link) và `#07646E` (hover/band), giữ `#0FA3B1` làm màu trang trí (Global Accent). Đồng ý?
2. Font: chọn Inter (một họ, 48 KB) thay Be Vietnam Pro vì site chỉ tiếng Anh; tiêu đề Inter 700 thay vì font serif. Muốn thêm font tiêu đề riêng thì thêm ~50 KB.
3. Ảnh bác sĩ là minh họa SVG phẳng, không phải ảnh người thật (tránh ảnh nhận diện được, giấy phép chân dung không rõ). Muốn ảnh người thật thì cần chọn thủ công từng ảnh.
4. Hero Braces & Aligners và Teeth Whitening dùng 2 minh họa SVG tự vẽ cùng bảng màu (`braces-aligners.svg`, `teeth-whitening.svg`) thay vì ảnh chụp không khớp nội dung. Đồng ý, hay muốn ảnh Unsplash?
5. Header: top bar (giờ + điện thoại) chỉ desktop; mobile có THANH ĐÁY 64 px (Gọi + WhatsApp + Book now) thay cho 2 nút nổi tròn; Back to top nằm phía trên thanh, góc phải.
6. Parallax chỉ ở 2 section với overlay tối 86%; số liệu hiệu năng sẽ kiểm ở T17. Nếu Lighthouse < 75, ưu tiên bỏ parallax trước.
7. Khối "Form states (design reference)" cuối `contact.html` chỉ minh họa trạng thái lỗi/thành công, không phải section trang.
8. Menu dropdown "Services" mở bằng hover + focus; trên mobile là danh sách phẳng trong panel `<details>`.

GATE: PASS
