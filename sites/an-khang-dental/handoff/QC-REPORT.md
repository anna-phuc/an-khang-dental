# QC report – An Khang Dental (an-khang-dental) · QC vòng 1 (lịch sử, gate cũ FAIL – 10) + Vòng 2 (cuối tệp, gate hiện hành)

## Tóm tắt
- Site: Elementor 4.4.2 + Hello Elementor + `akd-child` + `akd-core`; 7 plugin bật (akd-core, elementor, limit-login-attempts-reloaded, sqlite-database-integration, two-factor, updraftplus, wp-super-cache). WP Super Cache bật.
- Không có env `WP_ADMIN_USER`/`WP_ADMIN_PASSWORD` trong môi trường: 2 test `@login` (T03 smoke page, T05 màn Inquiries admin) bị skip, ghi "chờ người dùng/QC có tài khoản". `.env` không được đọc, không tạo phiên đăng nhập bằng code.
- Kết quả: bộ test Builder + QC chạy lại **146 passed, 0 failed, 92 skipped** (skip = test chỉ chạy ở 1 dự án desktop, hoặc @login; 0 test nào bị bỏ ở mọi dự án trừ 2 test @login). Layout đo 18 trang x 6 khung hình = 108 lượt; chụp ảnh và TỰ XEM các ảnh chính (Home 375/768/1280, Services detail 375/1280, Contact 375/1024/1280, Pricing 375/1280, Our Team, News, Single post, 404, Search 375/1280, menu mở, form lỗi/thành công).
- Lỗi chính: **3 Major** (footer chồng cột ở 1024, trang Search chưa dựng giao diện, tương phản link tóm tắt lỗi form – axe serious) và 7 Minor. Không có lỗi "padding section = 0" kiểu lans-kitchen: padding dọc/ngang của các section Elementor còn nguyên và khớp wireframe (Home 1280/375/768 đã xem).
- Ảnh/số đo: `sites/an-khang-dental/qa/qc-r1/` (120 tệp): `<trang>-<rộng>.png` toàn trang (360/375/768/1024/1280/1440), `layout-results.json`, `menu-open-375.png`, `menu-open-768.png`, `back-to-top-375.png`, `pricing-375-viewport.png`, `pricing-tab3-375.png`, `faq-375.png`, `contact-booking-errors-375.png`, `contact-booking-errors-1280.png`, `contact-contact-errors-375.png`, `contact-contact-errors-1280.png`, `contact-booking-success-375.png`.
- Script QC mới trong `qa/scripts/` (không sửa code site): `akd-layout.mjs` (chụp + đo), `akd-slices.mjs`, `akd-interact.mjs`, `akd-errors.mjs`, `akd-success.mjs`.

## Tóm tắt chạy
| Lệnh | Kết quả |
| --- | --- |
| `cd qa && SITE=an-khang-dental npx playwright test -c playwright.akd.config.ts` (1 lần, 5 lần gửi hợp lệ) | 146 passed / 0 failed / 92 skipped (4.4 phút). Dự án: mobile-375, tablet-768, desktop-1280, wide-1920, kit-color. Firefox/WebKit KHÔNG chạy (chưa cài trình duyệt) |
| `node scripts/akd-layout.mjs` (108 lượt) | scrollWidth = innerWidth ở 108/108; mỗi trang đúng 1 H1; footer demo đúng 1 lần; 0 khối bình luận; CLS 0.000 ở mọi trang; 0 ảnh vỡ/méo/thiếu alt; font body mobile >= 16 px (chỉ `<code>` 14,4 px ở About this project, BUG-008); 0 lỗi console (chỉ dòng 404 của chính trang 404). Tín hiệu còn lại: xem BUG-001/002/009 (phần còn lại là dương tính giả: ô honeypot nằm ngoài màn hình, link trong câu, checkbox lệch tâm do đo node đầu của nhãn nhiều dòng, FAQ đóng) |
| `node scripts/lighthouse.mjs an-khang-dental` | Home mobile: Performance 97, Accessibility 100, Best Practices 100, SEO 100, LCP 2,40 s, CLS 0 (gate 75/90/90/90 đạt) |
| Lighthouse `/services/dental-implants/` (2 lượt, lệnh `npx lighthouse` tương đương) | 97 / 100 / 100 / 100, LCP 2,55 s (> 2,5 s, BUG-006), CLS 0 |
| axe (reducedMotion) | Spec: mọi URL công khai + 404 + trạng thái form: 0 serious/critical. QC thêm: `/?s=cleaning`, `/?s=zzzzqqq` 0 vi phạm; trạng thái lỗi form (gửi rỗng sau 3 s) 1 vi phạm serious `color-contrast` x6 node (BUG-003); trạng thái thành công 0 |
| `bash qa/scripts/check-php-log.sh an-khang-dental` | PASS (không có debug.log), chạy sau toàn bộ đợt thử |
| `bash qa/scripts/check-mail-log.sh an-khang-dental` | 36 `.eml`, người nhận duy nhất `owner@an-khang-dental.test`; email khách chỉ ở `Reply-To`; không email ra ngoài |
| PHPCS `cd sites/an-khang-dental && "$WPP_PHP" vendor/bin/phpcs` | 31/31 tệp, 0 lỗi, 0 cảnh báo |
| Bảo mật (curl GET) | `/?author=1`,`/?author=2`,`/author/akd-owner/` 404; `/author/linh-nguyen/` 200 (tác giả hư cấu có bài); `/wp-json/wp/v2/users` 200 chỉ gồm 2 tác giả hư cấu (không có `akd-owner`); `/wp-json/wp/v2/akd_inquiry` 404; `debug.log`, `.ht.sqlite`, `.env`, `wp-config.php`, `debug-archived-*.log` đều 403; `xmlrpc.php` 405 "accepts POST requests only" (đang bật, BUG-007); `readme.html` 200; sitemap có `akd_service`, không có `inquiry`/`users` (0 khớp); `?akd_status=sent&akd_ref=AKD-202699999` 200 và không hiện ref (spec PASS) |
| `node scripts/check-handoff.mjs an-khang-dental qc` | chạy sau khi ghi báo cáo (xem cuối phiên) |

Ghi chú thao tác: rate limit 5/10 phút được tôn trọng. Spec chính dùng 5 lần gửi hợp lệ; QC chờ hết 10 phút rồi gửi thêm 1 lần để chụp ảnh thành công. Bản ghi thử mới của QC: booking "QC Round One" `AKD-2026121` (`qc.round1@example.com`, Teeth Whitening) cùng các bản ghi spec (booking `riley.cachebook`, contact `casey.cachecontact`/`morgan.nojscontact`, newsletter `akd-cache-*`); QC không xóa, người dùng tự dọn như RELEASE.md.

## Tiêu chí riêng (S2-AC, X)
| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| S2-AC1 | PASS | Test `@kit-color` PASS (đổi Primary trong Kit, nút/liên kết/icon/viền đổi trên mọi trang rồi đặt lại); QC xác nhận sau test màu nút vẫn `#0A7C88` (ảnh Home 1280 chụp sau khi chạy test) |
| S2-AC2 | PASS | Spec T06: gửi hợp lệ -> "Thank you" + ref `AKD-\d+`; phone sai -> lỗi tiếng Anh cạnh trường; honeypot/bẫy 3 s/rate limit -> 0 bản ghi. QC: gửi rỗng -> "Please fix 6 fields" + lỗi từng trường (ảnh `contact-booking-errors-*`); gửi hợp lệ -> `AKD-2026121` và email `20261205-010820-88924.eml` |
| S2-AC3 | PASS | Spec quét ký tự tiếng Việt trên mọi URL công khai + 404 + wp-login + trạng thái form + `runtime/mail/*.eml` + file theme/plugin/seed: 0 |
| S2-AC4 | PASS | Lighthouse mobile Home 97 (>= 75). PageSpeed Insights thật = MANUAL |
| S2-AC5 | PASS | Spec: Kit có Global Colors/Fonts; `_elementor_data` 0 hex cứng, 0 `font_family` cứng (test T09/T13 PASS) |
| S2-AC6 | PASS | Spec: 0 `"elType":"section"` / `"column"` trong `_elementor_data` (DOM hiển thị `section` là thẻ HTML của container Flexbox) |
| S2-AC7 | PASS | Spec: 5 template `AKD Hero/Service Card/Book CTA/Doctor Card/FAQ` (không tính Kit) |
| S2-AC8 | PASS | `template-parts/header.php`+`footer.php` trong `akd-child`, header/footer hiện trên 18/18 trang; không có plugin HFE |
| S2-AC9 | PASS | 108 lượt đo 360–1440 không tràn ngang; hero/lưới/tabs đổi bố cục đúng ở 375/768 (ảnh đã xem). Lệch nhỏ: BUG-005 |
| S2-AC10 | PASS | Spec T18 `settings: ... Elementor experiments` PASS |
| S2-AC11 | PASS | Spec: `akd_inquiry` booking đủ meta (service, price, ref, date), email admin; QC `AKD-2026121` |
| S2-AC12 | PASS | Spec: ở 375 `a[href^="tel:"]` + `a[href*="wa.me"]` trong thanh `position: fixed`; ở 1280 ẩn. Ảnh `menu-open-375.png`, `back-to-top-375.png`: thanh đáy 65 px, Back to top (x 303, y 684) nằm trên thanh (y 747), không đè |
| S2-AC13 | PASS | Như AC3; không cài Polylang |
| S2-AC14 | PASS | Spec parse JSON-LD Home + Contact: Dentist, address, telephone, >= 2 openingHours, geo. Rich Results Test thật = MANUAL |
| S2-AC15 | PASS | Spec: 0 request `google.com/maps` trước khi bấm "Load map"; iframe `loading=lazy` + `title` sau khi bấm |
| S2-AC16 | PASS | Spec đếm: nút "Book an appointment", 6 thẻ dịch vụ, 4 ý, 3 bác sĩ, bảng giá, 3 đánh giá, 6 FAQ, vùng bản đồ; ảnh Home 1280/768/375 đã xem khớp wireframe |
| S2-AC17 | PASS | 3 URL `body.single-akd_service`, 3 bài publish; mỗi trang 1 `form#akd-booking-form` |
| S2-AC18 | PASS | Spec: 4 tab đổi panel, chuỗi `$95`, `$350`, `$3,200`; ảnh `pricing-tab3-375.png` tab Orthodontics đổi bảng |
| S2-AC19 | PASS | `/our-team/`, `/about/`, `/news/` (3 bài), `/contact/` đều 200, 3 bài publish |
| X-1 | PASS | Spec: contact -> +1 `contact`, email subject "New contact message from …", nonce/honeypot/validate; trên trang đã cache cũng PASS |
| X-2 | PASS | Spec newsletter 360/375/768/1280: lệch y <= 2 px, cao bằng nhau; QC đo 108 lượt: 0 `row-height-mismatch`. Ảnh footer/news đã xem: input + nút cùng hàng |
| X-3 | PASS | Spec: reveal, Back to top, parallax `translate3d` <= 15%, reduced-motion tắt hết; `motion.js` 3044 B < 3 KB; Lighthouse Home 97 |
| X-4 | PASS | Spec: `heroImg.h / heroText.h >= 0.9`; ảnh Home 1280 đã xem: ảnh 480 px cao ngang khối chữ; CLS 0 |
| X-5 | PASS | Spec: 3 trang dịch vụ, booking `dental-implants` -> est_price 3200, ref `AKD-…`, email subject "Dental Implants" (trên trang đã cache) |
| X-6 | PASS | `default_comment_status` = closed; 0 khối bình luận ở 3 bài (layout: `cm` = 0 mọi trang) |

## QC checklist chung (spec mục 8)
| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| C-1 | PASS (kèm BUG-008) | 108/108 lượt `scrollWidth = innerWidth`; chữ body mobile >= 16 px; ngoại lệ duy nhất `<code>` 14,4 px (BUG-008) |
| C-2 | MANUAL (một phần) | Chromium/Chrome 4 khung hình PASS. Firefox/WebKit chưa cài trình duyệt Playwright -> không chạy; Safari iOS thật = MANUAL |
| C-3 | PASS (kèm BUG-006) | Home LCP 2,40 s, CLS 0; dental-implants LCP 2,55 s (tham khảo, không có gate trong `sites.json`) |
| C-4 | **FAIL** | axe serious `color-contrast` ở link tóm tắt lỗi form (BUG-003). Còn lại: alt/label/bàn phím (spec Tab/Enter/mũi tên PASS), Lighthouse a11y 100. Tab thủ công = MANUAL |
| C-5 | PASS | Spec: 1 meta description (<= 155) + title + canonical + og:title mọi URL; 1 H1/trang (108/108); sitemap/robots 200; permalink `/%postname%/` |
| C-6 | PASS | Spec 3 form trên trang cache: gửi ngay -> "That was quick" 0 bản ghi; sau 3 s -> nhận; tắt JS -> nhận + cờ `akd_no_js`; validate, honeypot, trùng newsletter -> 1 bản ghi; email trong `runtime/mail/an-khang-dental/` |
| C-7 | PASS | Spec crawl link nội bộ 0 chết, 0 console error, 0 request thất bại; php log PASS; QC: 0 lỗi console trên 108 lượt |
| C-8 | PASS | Spec: 0 lorem/placeholder; 0 chuỗi tiếng Việt |
| C-9 | PASS (phần tự động), chờ (phần admin) | `user list`: `akd-owner` (display "Clinic Office"), `linh.nguyen`, `marcus.tran`, không có `admin`; `DISALLOW_FILE_EDIT` = 1; two-factor, limit-login-attempts-reloaded, updraftplus, wp-super-cache bật; file nhạy cảm 403. Màn hình admin, mật khẩu mạnh, bật TOTP: chờ/MANUAL. `xmlrpc.php` đang bật (BUG-007) |
| C-10 | PASS | `/favicon.ico` 302 -> PNG Site Icon; 404 riêng (ảnh `404-1280.png`: "We couldn't find that page", tìm kiếm, "Back to home", "Contact us"); `/privacy-policy/` 200; footer "Portfolio demo website" đúng 1 lần/trang |
| C-11 | MANUAL | Cài lại trên máy sạch theo README = MANUAL |

## Lịch sử bug vòng 1 (đã kiểm lại ở mục Vòng 2 bên dưới)
| Mã | Mức | Trang / khung hình / ảnh | Bước tái hiện | Mong đợi | Thực tế (số đo) | Gợi ý sửa |
| --- | --- | --- | --- | --- | --- | --- |
| BUG-001 | Major | Mọi trang, 1024 đến ~1100 px (đã đo 1024, 1100); ảnh `contact-1024.png` | Mở bất kỳ trang ở 1024, nhìn footer cột "Visit us" và "Explore" | Hai cột cách nhau >= 16 px, chữ không chạm nhau | Ở 1024 bảng giờ mở cửa ("8:00 AM–6:00 PM", cạnh phải x = 531) lấn sang cột Explore (trái x = 527): chữ "Our Team"/"About" dính vào "6:00 PM". 1100: hở 13 px; 1150: 23 px | Giảm cỡ/giãn cột Visit us (hoặc cho `.akd-hours` `grid-template-columns: auto 1fr` + `min-width:0`, bỏ `white-space:nowrap`), hoặc chuyển footer về 2 cột dưới 1200 px |
| BUG-002 | Major | `/?s=cleaning`, `/?s=zzzzqqq`, mọi khung hình; ảnh `search-375.png`, `search-1280.png` | Gõ từ khóa ở ô tìm kiếm (hoặc mở `/?s=cleaning`) | Trang kết quả theo thiết kế: hero tiêu đề có breadcrumb, lưới thẻ giống News (ảnh 3:2, ngày, tác giả, "Read article"), khoảng cách đúng | Giao diện mặc định chưa dựng: H1 sát ngay dưới header (padding-top 0), lề 10 px (chữ sát mép: l=10 ở 360/375), tiêu đề kết quả cỡ H1, ảnh bìa cao 500 px chiếm hết bề rộng (1140 px ở 1280), không ngày/tác giả, link thẻ cao 20–34 px; trang "no results" cũng sát mép | Thêm `search.php` trong `akd-child` dùng lại `template-parts/post-card.php` + hero như News; hoặc CSS cho `.search-results`/`.page-header` (padding 20/32/40, lưới thẻ, ảnh 3:2) |
| BUG-003 | Major | `/contact/` và trang dịch vụ (form đặt lịch), 375 (cũng 1280); ảnh `contact-booking-errors-375.png`, `contact-booking-errors-1280.png` | Chờ > 3 s rồi bấm "Request appointment" khi để trống form | Mọi chữ đạt AA >= 4,5:1 (design.md: chữ trên `#FCECEA` là `#7F1B16`) | axe `color-contrast` (serious) 6 node: link "Full name: Please enter your full name." … màu `#0A7C88` trên nền hộp lỗi hồng `#FCECEA`, ~4,3:1. Test axe của Builder không bắt được vì không chụp trạng thái này sau khi chờ 3 s | Trong `forms.css` đặt `.akd-form__summary a { color: #7F1B16; text-decoration: underline }` (cả form liên hệ) và thêm vào spec bước axe cho trạng thái "gửi rỗng sau 3 s" |
| BUG-004 | Minor | Home, Services, Pricing, Our Team, About, Contact, About this project, Privacy; 1280/1440/1920 | Mở trang ở 1280, so lề trái logo và tiêu đề | Nội dung thẳng hàng với header/footer (design: nội dung 1160 px, 60→1220 ở 1280) | Trang Elementor rộng 1200 px: h1 x = 40→1240, trong khi logo/footer/nút "Book now" x = 60→1220; 1440: 100 vs 140; 1920: 340 vs 380. Trang News và trang dịch vụ lại khớp 60→1220, nên lề không thống nhất giữa các trang. Dưới 1024 khớp | Đặt Kit Layout Content Width = 1160 (hoặc `--content-width`/padding container trong seed) cho các trang Elementor |
| BUG-005 | Minor | `/pricing/`, 1280 (và 375); ảnh `pricing-1280.png`, `pricing-tab3-375.png` | Mở Pricing | Wireframe: hàng tab và bảng giá căn giữa, rộng ~820 px; mobile: accordion 4 tiêu đề (DR-07) | Tab + bảng rộng 900 px dính trái (x 40→940), để trống 340 px bên phải; mobile hiện 4 nút tab xếp dọc (chưa phải accordion) | Căn giữa container Tabs (`margin-inline:auto; max-width:820px`); bỏ hoặc ghi nhận lệch khỏi DR-07 |
| BUG-006 | Minor | `/services/dental-implants/` mobile Lighthouse | `node` Lighthouse mobile 2 lượt | LCP < 2,5 s (C-3) | LCP 2,55 s (ảnh hero implant), Perf 97. Home đạt 2,40 s | Ảnh hero dịch vụ `fetchpriority=high` + `srcset` nhỏ hơn / WebP; hoặc ghi nhận ngưỡng chỉ áp cho Home |
| BUG-007 | Minor | `/xmlrpc.php`, `/readme.html` | `curl -s -o /dev/null -w "%{http_code}" http://localhost:8882/xmlrpc.php` | Bị chặn (403) như các site khác; không lộ phiên bản WP | `xmlrpc.php` 405 + "XML-RPC server accepts POST requests only." (XML-RPC bật); `readme.html` 200 | Thêm vào `akd-core/includes/hardening.php`: `add_filter( 'xmlrpc_enabled', '__return_false' )` và chặn route; ghi luật deny `xmlrpc.php`/`readme.html` vào RELEASE.md |
| BUG-008 | Minor | `/about-this-project/`, mọi khung hình | Đo `getComputedStyle` của thẻ `code` | Chữ >= 16 px (PLAN C-1) | 3 thẻ `<code>` ("akd-child", "akd-core", "Dentist") 14,4 px | `code { font-size: 1em }` trong `main.css` |
| BUG-009 | Minor | Home 1024–1440, Dịch vụ liên quan ở trang dịch vụ; ảnh `_-1280-1` (Home), `services-dental-implants-1280` | Xem lưới 6 thẻ dịch vụ và "Related services" | Hàng giá/link thẳng hàng giữa các thẻ cùng hàng; lưới cân đối | Giá ở các thẻ cùng hàng lệch dọc (Check-up "$95" y 180 vs Whitening "$350" y 153 do mô tả 3 dòng vs 2 dòng); chip "Same-day when possible" sát dòng giá ở Emergency (mobile + tablet); "Related services" 2 thẻ trong lưới 3 cột để trống 1/3 bên phải (DR-12 đã chấp nhận) | Cho khối mô tả `flex:1` để giá + link luôn dồn đáy thẻ; thêm `margin-top` cho chip; (tùy chọn) lưới 2 cột cho Related |
| BUG-010 | Minor | Trang cảm ơn đặt lịch, 375; ảnh `contact-booking-success-375.png` | Gửi form hợp lệ ở 375 | Mã tham chiếu không bị ngắt dòng | "AKD-" và "2026121" tách ở 2 dòng ("Your reference is AKD-/2026121") | Bọc ref trong `<span style="white-space:nowrap">` hoặc dùng non-breaking hyphen |

## Ghi chú khác (không tính bug)
- Ô đồng ý (consent) 24 x 24 px ở >= 1024 (mobile 44 px, nhãn cũng bấm được); đạt WCAG 2.2 AA 24 px; thiết kế yêu cầu vùng chạm >= 44 px nên có thể tăng.
- Back to top là 56 x 48 px (design.md: tròn 52 px) – nhỏ lệch, không ảnh hưởng.
- Ở 768 menu mở (ảnh `menu-open-768.png`) hoạt động; Home 768 (hero ảnh trên chữ, lưới 2 cột, "Why" 2 cột) khớp thiết kế.
- Chức năng cache (3 form, trang đã cache): PASS bằng spec (QC-LK-005 đã sửa đúng: gửi ngay bị chặn, sau 3 s được nhận, tắt JS vẫn nhận kèm cờ).

## MANUAL – kiểm sau khi lên hosting
- PageSpeed Insights thật (mobile) cho Home và trang dịch vụ; Rich Results Test (Dentist, BreadcrumbList, FAQPage).
- Safari iOS thật, Firefox, WebKit (chưa cài trình duyệt Playwright cho 2 trình duyệt này: `npx playwright install firefox webkit` rồi chạy lại spec).
- Test `@login` (T03 smoke, T05 màn Inquiries) và kiểm màn admin: chờ tài khoản qua env, không mở `.env`.
- Bật 2FA/TOTP cho tài khoản thật, mật khẩu mạnh, cấu hình luật deny file nhạy cảm + tắt WP_DEBUG_LOG + SMTP thật trên hosting (RELEASE.md); dọn bản ghi thử `akd_inquiry`.
- Cài lại từ đầu theo README trên máy sạch (C-11).

---

# Vòng 2 (2026-12-05) – kiểm lại BUG-001…010 + hồi quy toàn site

## Tóm tắt vòng 2
- Ảnh/số đo: `sites/an-khang-dental/qa/qc-r2/` (6 khung hình 360/375/768/1024/1280/1440 × 18 trang = 108 lượt, `layout-results.json`, ảnh trạng thái menu/lỗi/thành công/bẫy). Đã TỰ XEM: Search 1280/375, Search 0 kết quả 1280, Home 1024/360, Dental Implants 1280, Pricing 1280/375, Contact 768/1024, menu mở 375, lỗi form 375, thành công 375. Không thấy lệch hàng, chữ tràn hay khoảng trắng lạ.
- Script mới (không sửa code site): `qa/scripts/akd-r2-layout.mjs`, `akd-r2-interact.mjs`, `akd-r2-errors.mjs` (bản sao của r1, ra thư mục `qc-r2`), `akd-r2-forms.mjs` (axe trạng thái lỗi, bẫy thời gian, 2 lượt gửi hợp lệ).
- Spec: `cd qa && SITE=an-khang-dental npx playwright test -c playwright.akd.config.ts --grep-invert "@form|@login"` = **155 passed, 0 failed, 51 skipped** (3,9 phút; gồm cả describe `QC r1 fixes` BUG-001/002/004/005/008/009 và test axe/ a11y/ console/ crawl/ cache). Các test `@form` (5 lượt gửi hợp lệ) KHÔNG chạy lại để giữ giới hạn 2 lượt gửi hợp lệ; thay bằng `akd-r2-forms.mjs`. Builder đã chạy đủ 167 passed/0 failed ở lượt sửa. `@login` bỏ (không đăng nhập) = MANUAL. Firefox/WebKit chưa chạy.

## Kiểm lại BUG-001…010 (cùng phép đo vòng 1)
| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| BUG-001 | PASS | Footer 1024: ảnh `contact-1024.png` – cột Visit us (giờ mở cửa) và Explore cách nhau rõ, không dính chữ; test `BUG-001` (768/1024/1100/1150/1280/1440, hở >= 16 px) PASS; 108 lượt không overlap ở footer |
| BUG-002 | PASS | `/?s=cleaning`, `/?s=zzzzqqq`: 200, 1 H1, hero + breadcrumb + "Search again", thẻ 3:2 có ngày · tác giả / chip Service, 0 kết quả có "Popular pages"; lề 20 px ở 375 (ảnh `search-375/1280.png`, `search-empty-1280.png`); axe 375 trên cả hai trang: 0 vi phạm; test `BUG-002` PASS |
| BUG-003 | PASS | Gửi rỗng sau 3,5 s ở 375 + 1280, cả form đặt lịch và liên hệ: link tóm tắt lỗi `rgb(127, 27, 22)` (#7F1B16), axe wcag2a/2aa/21aa 0 vi phạm (4/4 lượt); test spec `form error summary` có trong bộ Builder. Ảnh `contact-booking-errors-375.png` |
| BUG-004 | PASS | Test `BUG-004` (9 trang × 1280/1440/1920, lệch <= 1 px) PASS; ảnh Home/Pricing/Contact 1280 H1 thẳng logo/footer |
| BUG-005 | PASS | Pricing 1280: tab + bảng 820 px căn giữa (ảnh `pricing-1280.png`); 375: accordion 4 tiêu đề có viền + chevron, panel mở ngay dưới tiêu đề (ảnh `pricing-375.png`); test `BUG-005` + test bàn phím PASS |
| BUG-006 | PASS | Lighthouse mobile `/services/dental-implants/` 2 lượt: **98/100/100/100, LCP 2,18 s, CLS 0** (trước 2,55 s; ngưỡng 2,5 s) |
| BUG-007 | PASS (phần local) | `/xmlrpc.php` 403 "XML-RPC is disabled on this site."; `readme.html` local vẫn 200 (router dùng chung; luật deny hosting đã ghi RELEASE.md bước 3 – chấp nhận, việc của người dùng khi lên hosting) |
| BUG-008 | PASS | `layout-results.json`: `font<16` = 0 ở 108/108 lượt (project@360/375: 14,4 -> >= 16 px); test `BUG-008` PASS |
| BUG-009 | PASS | Test `BUG-009` (giá hàng 1 cùng y ở >= 1024) PASS; ảnh Home 1024: hàng 1 giá/link thẳng hàng; Dental Implants 1280: "Related services" 3 ô lấp đủ 60→1220, 2 giá cùng y |
| BUG-010 | PASS | Gửi hợp lệ ở 375: `AKD-2026142`, `.akd-ref` `white-space: nowrap`, `getClientRects` = 1 (1 dòng); ảnh `booking-success-375.png`; axe trạng thái thành công 0 |

## Hồi quy toàn site (108 lượt) và lệnh chạy
| Kiểm tra | Kết quả |
| --- | --- |
| `node scripts/akd-r2-layout.mjs` | scrollWidth = innerWidth **108/108**; 1 H1/trang 108/108; footer demo đúng 1 lần 108/108; 0 khối bình luận; CLS 0,000 mọi trang; 0 ảnh vỡ/méo/thiếu alt; 0 chữ < 16 px; 0 lỗi console (chỉ dòng 404 của chính trang 404); `row-height-mismatch` 0 |
| So với `qc-r1` | Không có tín hiệu mới ngoài 1 dương tính giả: `overlap` contact@1440 = link "Privacy Policy" (inline nhiều dòng) chạm "(required)" – ảnh Contact 1024/768 không chồng chữ. Còn lại `overflow-x`/`edge<12`/`tap<44` chỉ là ô honeypot ngoài màn hình (x = -9999) và input honeypot |
| Trang đã xem | Home, Services + 3 trang dịch vụ, Pricing (desktop + accordion), About/Team, News + 3 bài, Contact, Booking (form trên Contact và trang dịch vụ), Search có và 0 kết quả, 404, menu mở 375, footer 1024 |
| axe `reducedMotion: 'reduce'` | Spec: mọi URL + 404 + trạng thái lỗi/thành công 0 serious/critical (nằm trong 155 pass); QC: Search x2 0, lỗi form 4 lượt 0, thành công 0 |
| Lighthouse mobile Home | **97 / 100 / 100 / 100**, LCP 2,40 s, CLS 0 – đạt gate 75/90/90/90 |
| Lighthouse mobile Dental Implants | 98 / 100 / 100 / 100, LCP 2,18 s, CLS 0 |
| `bash qa/scripts/check-php-log.sh an-khang-dental` | PASS (không có debug.log), chạy sau toàn bộ đợt thử |
| `bash qa/scripts/check-mail-log.sh an-khang-dental` | 49 `.eml`, người nhận duy nhất `owner@an-khang-dental.test`; không email ra ngoài |
| PHPCS | Builder báo 32/32 tệp 0 lỗi (QC không chạy lại; không sửa code) |
| Kit Primary sau test `@kit-color` | vẫn `#0A7C88` (HTML Home) |

## Form – bẫy thời gian trên trang ĐÃ cache (S2-AC2, C-6, QC-LK-005)
- `/contact/` đang được WP Super Cache phục vụ (bình luận "Cached page generated by WP-Super-Cache", `max-age=3`).
- Gửi ngay lập tức (form đặt lịch, 375): chuyển về `?akd_status=error&akd_form=booking&akd_err=quick` + "That was quick! Please wait a few seconds and send the form again." – **không có bản ghi** (ảnh `trap-immediate-375.png`).
- Sau 3,6 s: "Thank you, your request was received. Your reference is AKD-2026142." (booking, 375) và "Thank you, your message was sent." (contact, 1280) – nhận.
- Số lượt gửi hợp lệ của QC: **2** (rate limit 5/10 phút/IP không bị chạm; Builder đã gửi lần cuối lúc 01:50, QC gửi lúc 04:17). Bản ghi thử `akd_inquiry`: **#142** booking `AKD-2026142` "QC Roundtwo Booking" (`qc.r2.booking@example.com`, Teeth Whitening) và **#143** contact "QC Roundtwo Contact" (`qc.r2.contact@example.com`); email local `20261205-041718-34848.eml`, `20261205-041724-34887.eml`. Không xóa; người dùng dọn theo RELEASE.md.

## Ghi nhận (không tính bug – PLAN không có ngưỡng)
- Search `/?s=…` LCP ~3,6 s (trang tìm kiếm không cache, ảnh `medium_large`; số của Builder, QC không đo lại); Lighthouse SEO 66 do `noindex` – đúng yêu cầu.
- Pricing Lighthouse ~85 (LCP ~3,5 s) do Elementor Tabs tải JS Elementor (trang duy nhất); vẫn >= 75 của gate Home. Số của Builder.
- `readme.html` local 200 (xem BUG-007).
- Ô consent 24 px ở >= 1024, nút Back to top 56 × 48 (ghi nhận vòng 1, không đổi).

## Bug list
| Mã | Mức | Trang / khung hình / ảnh | Bước tái hiện | Mong đợi | Thực tế | Chặn gate? |
| --- | --- | --- | --- | --- | --- | --- |
| BUG-011 | Minor | Footer ô "Dental tips in your inbox", 1024 – 1199 (ảnh `contact-1024.png`) | Mở bất kỳ trang ở 1024, xem ô email + nút Subscribe | Ô email đủ rộng để thấy địa chỉ (~>= 160 px) | Cột newsletter ~253 px: ô nhập chỉ ~115 px, nút ~118 px; vẫn một hàng, cùng chiều cao, không tràn, nhưng địa chỉ email dài bị cắt khi gõ. Hệ quả của việc cột Visit us rộng theo nội dung (sửa BUG-001) | Không (Minor, dùng được; đề xuất cho vòng sau: ≥ 1024 và < 1200 cho ô email xuống dòng trên nút, hoặc cho cột newsletter trải 2 cột) |

## MANUAL (không đánh PASS)
- Test `@login` (T03, T05) và màn hình admin (không đăng nhập, không đọc `.env`); 2FA/TOTP, mật khẩu mạnh.
- PageSpeed Insights thật, Rich Results Test, Safari iOS thật, Firefox/WebKit (chưa cài trình duyệt Playwright).
- Luật deny `readme.html`/`license.txt`/`xmlrpc.php`/file nhạy cảm + tắt WP_DEBUG_LOG + SMTP thật trên hosting (RELEASE.md); cài lại sạch theo README (C-11).
- Test `@form` đầy đủ (5 lượt gửi hợp lệ) chỉ chạy ở lượt Builder (167 passed); QC vòng 2 thay bằng 2 lượt thủ công qua `akd-r2-forms.mjs`.

GATE: PASS
