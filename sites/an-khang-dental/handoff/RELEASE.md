# Release – An Khang Dental (an-khang-dental)

Trạng thái (2026-12-05, Reviewer vòng 2): Builder xong T01–T20 + QC-LK-005 + 10 bug QC r1 + RV-1/RV-2/N1–N3 của Review vòng 1;
QC vòng 2 `GATE: PASS`; **Review vòng 2 `GATE: APPROVED`** (0 Blocker/Major/Minor; 3 nit mới N6–N8 không chặn – xem `REVIEW.md`).
**Bản tĩnh đã xuất** (orchestrator, 2026-12-05) – kết quả ở mục "Kiểm tra bản tĩnh". File này do Builder viết ở T20; Reviewer cập nhật Definition of Done, gói bàn giao và mục "Việc của bạn".

## Definition of Done
Chỉ tick khi đã có bằng chứng (nguồn trong ngoặc).

- [x] T01–T20 xong, mỗi task có dòng trong BUILD-LOG (tự kiểm của Builder; Reviewer đối chiếu file ở vòng 1 và vòng 2).
- [x] PHPCS (WordPress + PHPCompatibilityWP) cho `akd-child` + `akd-core`: 0 lỗi, 0 cảnh báo (Reviewer chạy lại vòng 2, 2026-12-05: exit 0).
- [x] Lighthouse mobile local `/` ≥ 75/90/90/90, LCP < 2,5 s, CLS < 0,1 (Reviewer chạy lại vòng 2: 97/100/100/100, LCP 2,4 s, CLS 0).
- [x] `check-php-log` PASS, `check-handoff` không lỗi trước khi đổi gate review (Reviewer vòng 2: PASS; plan/design/build/qc/review ✓).
- [x] QC `GATE: PASS` (QC-REPORT.md vòng 2).
- [x] Review `GATE: APPROVED` (REVIEW.md vòng 2: RV-1, RV-2 đo lại 75 tổ hợp trang × khung, 0 lỗi; N1–N4 đã đóng).
- [x] README: cài lại từ đầu, phần tự code, nguồn ảnh, ảnh chụp, mục "Results and case study" (Builder T20 + Reviewer vòng 2).
- [x] Case study `sites/an-khang-dental/docs/CASE-STUDY.md` (Reviewer vòng 2; ô chưa đo ghi `[đo sau khi deploy]`).
- [ ] C-2 Firefox / WebKit: config có project `firefox-1280`, `webkit-1280` nhưng trình duyệt Playwright chưa cài (bước 0). Safari iOS thật = kiểm tay.
- [ ] C-3 / S2-AC4 PageSpeed Insights thật trên link công khai (local chỉ là ước tính) – bước 6.
- [ ] S2-AC14 Rich Results Test thật cho JSON-LD `Dentist` (cần URL công khai) – bước 6.
- [ ] C-9 mật khẩu mạnh + 2FA cho admin thật + plugin bảo mật đầy đủ khi lên hosting (bước 8).
- [ ] C-11 cài lại từ đầu trên máy sạch theo README (kiểm tay).
- [x] Bản tĩnh `static/an-khang-dental/` (orchestrator 2026-12-05: 17 trang, Playwright 32/32 – mục "Kiểm tra bản tĩnh").
- [ ] Merge vào `main` + push + Vercel (người dùng, bước 2–5).
- [ ] Video demo bản đầy đủ (khuyến nghị cho site 2) – bước 7.

## Hai bản
| Bản | Vị trí | Cách chạy / deploy | Ghi chú |
| --- | --- | --- | --- |
| WordPress đầy đủ | `sites/an-khang-dental/` (code) + `runtime/an-khang-dental/` (WordPress local, PHP 8.2 của LocalWP + SQLite), http://localhost:8882 | Từ gốc dự án: `bash scripts/setup-site.sh an-khang-dental` → `bash scripts/serve.sh an-khang-dental` (tab riêng) → `bash scripts/wp.sh an-khang-dental plugin install updraftplus limit-login-attempts-reloaded wp-super-cache` → `bash sites/an-khang-dental/seed/setup.sh` → `bash sites/an-khang-dental/seed/seed.sh` (chi tiết README "Install from scratch") | Mọi tính năng chạy thật: form đặt lịch / liên hệ / nhận tin, Inquiries trong admin, bản đồ bấm mới tải, Global Colors. Email chỉ ghi ra `runtime/mail/an-khang-dental/` |
| Tĩnh (Vercel) | `static/an-khang-dental/` (đã xuất 2026-12-05) | Orchestrator chạy `bash scripts/static-export.sh an-khang-dental` → người dùng: Vercel, Root Directory `static/an-khang-dental`, Framework Other | 17 trang HTML (gồm 404). Không chạy: 3 form, ước tính giá, tìm kiếm, bản đồ nhúng (link "Open in Google Maps" vẫn dùng được), admin. `form-stamp.js` không được nạp ở bản tĩnh (Reviewer vòng 2 kiểm với header xuất tĩnh: 0 lần; trang thường 1 lần) và request xuất tĩnh không lấy trang từ cache (chỉ ở local) |

## Kiểm tra bản tĩnh (số trang, 0 link localhost, 3 trang mở được, 404.html, không lộ login quản trị)
Orchestrator chạy `bash scripts/static-export.sh an-khang-dental` ngày 2026-12-05 (trình mirror Node):
- 17 trang HTML: 15 URL trong sitemap (Home, Services + 3 dịch vụ, Pricing, Our Team, About, News + 3 bài, Contact, About this project, Privacy Policy) cộng `404.html`; 61 tài nguyên + 23 chunk JS của Elementor; ~4,9 MB; 0 link nội bộ lỗi.
- 0 link `localhost`, 0 đường dẫn tuyệt đối, 0 lần `form-stamp`; dải thông báo "Static preview…" trên mọi trang.
- Lần xuất đầu: trang Pricing có 4 request 404 + lỗi console vì Elementor tải JS "chunk" lúc chạy (Tabs/accordion), không có trong HTML nên trình mirror không chép. Orchestrator thêm bước 2b vào `scripts/static-export.sh` (dùng chung): khi bản tĩnh có `elementor/assets/js/frontend.min.js` thì chép kèm các chunk `*.min.js` (~0,6 MB). Xuất lại.
- Playwright (Chrome) qua server tĩnh tạm: 16 trang × 375/1280 = 32/32 OK: HTTP 200, đúng 1 H1, không tràn ngang, 0 request lỗi, 0 lỗi console.
- Backup: `backups/an-khang-dental-20261205-0512.zip` (217 MB: source không kèm `.env`, `database-mysql.sql`, `database.sqlite`, uploads).

## Gói bàn giao (README, ảnh chụp, case study, video)
| Hạng mục | Trạng thái |
| --- | --- |
| `sites/an-khang-dental/README.md` | Có (Builder T20): tính năng, phần tự code, cấu trúc, cài từ đầu, test + PHPCS, email, giới hạn SQLite/`php -S`, 2FA, plugin bảo mật + cache, bản tĩnh, nguồn ảnh Unsplash (6 ảnh) + font Inter OFL. Reviewer vòng 2: thêm mục "Results and case study" (số đo + ô link Vercel/video để bạn điền), sửa N6 (bước 3 "three" plugin; header xuất tĩnh chỉ có hiệu lực ở local) |
| Ảnh chụp | `sites/an-khang-dental/docs/screenshots/` 8 ảnh màn đầu (Home, Dental Implants, Pricing, Contact × 1280/375), nhúng trong README. Ảnh chỉ chụp màn đầu (không có footer) nên không cần chụp lại sau RV-1/RV-2. Ảnh footer sau sửa: `sites/an-khang-dental/qa/fix-rv1/` |
| Case study | `sites/an-khang-dental/docs/CASE-STUDY.md` – vấn đề → giải pháp → phần tự code → kết quả có số đo; PageSpeed/Rich Results thật = `[đo sau khi deploy]` |
| Video demo | Chưa có (bước 7) |

## Việc của bạn (người dùng) – Agent KHÔNG chạy các lệnh này
Chạy từ gốc dự án (thư mục chứa `scripts/` và `sites/`). Làm theo thứ tự. Review đã `GATE: APPROVED`; bước 2–5 chỉ làm SAU KHI
orchestrator đã xuất bản tĩnh (`static/an-khang-dental/` có `index.html`, `404.html`) và ghi kết quả ở mục "Kiểm tra bản tĩnh".

**(0) Tùy chọn – test trên Firefox và WebKit (C-2).** Tải trình duyệt của Playwright (vài trăm MB).
```bash
cd qa && npx playwright install firefox webkit
SITE=an-khang-dental npx playwright test -c playwright.akd.config.ts --grep-invert "@form|@login" --project=firefox-1280 --project=webkit-1280
cd ..
```
Lưu ý: mọi lần chạy với config này (kể cả lọc `--grep`) đều tự chạy teardown `kit-color`: đổi Primary của Kit rồi đặt lại `#0A7C88`
và xóa cache trang (REVIEW N7). Không chạy song song với việc bạn đang sửa Site Settings trong Elementor.

**(1) Sao lưu rồi dọn dữ liệu thử ở local (Agent không xóa dữ liệu).**
- Trước khi dọn: WP Admin → Settings → UpdraftPlus Backups → **Backup Now** (chỉ lưu trên máy, không chọn lưu trữ từ xa).
  File sao lưu nằm trong `runtime/` (đã `.gitignore`), có database + hash mật khẩu – không commit, không gửi đi.
- WP Admin → **Inquiries** → chọn các bản ghi thử (đều tên/email giả `@example.com`) → Move to Trash → Trash → Empty Trash:
  **#16–#22, #81, #83–#93, #96–#100, #104, #108–#112, #114–#118, #121, #123, #127–#131, #136–#140, #142, #143**
  (danh sách đầy đủ theo `wp post list --post_type=akd_inquiry` ngày 2026-12-05; vòng sửa review không tạo bản ghi mới; thêm mọi bản
  ghi tạo sau ngày này nếu bạn chạy test gửi form).
- Email thử: `runtime/mail/an-khang-dental/*.eml` (49 file ngày 2026-12-05, chỉ nằm trên máy) – xóa nếu không cần.
- Ảnh thừa: `runtime/an-khang-dental/wp-content/uploads/2026/12/akd-site-icon-512x480.png` (không còn trong metadata Site Icon, không trang nào dùng) – xóa tay nếu muốn.
- Bản nháp giữ lại theo PLAN: trang #11 "Elementor Smoke" (T03), dịch vụ #13 "Test" (T04), trang #2 "Sample Page", bài #1 "Hello world!" – đều draft, không công khai; Trash nếu muốn.
- Plugin mặc định không dùng, đang tắt: Akismet, Hello Dolly – Plugins → Delete nếu muốn.
- Log cũ đã đổi tên (không xóa): `runtime/an-khang-dental/wp-content/debug-archived-*.log` (4 file) – xóa nếu muốn.
- Nên dọn bước (1) TRƯỚC khi orchestrator xuất tĩnh lần cuối hoặc trước bước (4), để bản tĩnh không còn dấu vết dữ liệu thử (bản ghi Inquiry
  vốn không công khai nên không vào bản tĩnh; bước này chủ yếu cho gọn database).

**(2) Git – đưa code + bản tĩnh lên `main`.** Dùng tên/email cá nhân của bạn. `.env`, `vendor/`, `runtime/`, `uploads/`, `qa/artifacts/` đã nằm trong `.gitignore`.
```bash
git status                                   # kiểm tra KHÔNG có .env, vendor/, runtime/, backups/
git switch -c site/an-khang-dental
git add sites/an-khang-dental static/an-khang-dental qa/tests/an-khang-dental.spec.ts qa/playwright.akd.config.ts qa/scripts/akd-*.mjs
git status                                   # xem lại danh sách trước khi commit (không có sites/an-khang-dental/.env)
git commit -m "feat(akd): An Khang Dental – Elementor site, akd-core, static copy"
git switch main
git merge --no-ff site/an-khang-dental -m "Merge site/an-khang-dental"
git push origin main                         # bạn tự chạy
```

**(3) Vercel – lần deploy đầu.** vercel.com → Add New → Project → chọn repo → Root Directory `static/an-khang-dental`,
Framework Preset **Other**, Build Command để trống, Output Directory để trống → Deploy. Ghi lại tên miền `https://<project>.vercel.app`.

**(4) Xuất lại với domain Vercel rồi push lần 2** (canonical, sitemap, og:url trỏ về Vercel). Site local phải đang chạy (`bash scripts/serve.sh an-khang-dental` ở tab khác).
```bash
STATIC_BASE_URL=https://<project>.vercel.app bash scripts/static-export.sh an-khang-dental
grep -rl "localhost" static/an-khang-dental | head      # phải rỗng
git add static/an-khang-dental
git commit -m "chore(akd): re-export static copy for https://<project>.vercel.app"
git push origin main
```

**(5) Kiểm link Vercel.** Mở Home, Dental Implants, Contact, `/khong-co-trang-nay/` (phải ra 404 riêng); có dải thông báo bản tĩnh;
CSS/ảnh tải đủ; 0 lỗi console; form chỉ để xem (bản tĩnh không gửi được). Cuộn tới cuối trang ở cửa sổ ~1280 px: nút Back to top tròn,
không che link "Contact" ở thanh cuối footer.

**(6) Đo thật trên link công khai.** PageSpeed Insights (https://pagespeed.web.dev/) mobile cho `/` và `/services/dental-implants/`
(ngưỡng spec: Home ≥ 75, LCP < 2,5 s, CLS < 0,1); Rich Results Test (https://search.google.com/test/rich-results) cho `/` và
`/contact/` (Dentist) và `/services/dental-implants/` (BreadcrumbList, FAQPage). Ghi số vào README mục "Results and case study"
và `docs/CASE-STUDY.md` (thay `[measure after deploy]` / `[đo sau khi deploy]`), thêm link Vercel vào README.
Lưu ý: đây là số của bản tĩnh; bản WordPress đầy đủ chỉ đo được khi bạn tự lên hosting.

**(7) Video demo bản đầy đủ (khuyến nghị).** Quay 2–3 phút ở http://localhost:8882: đặt lịch trên trang dịch vụ (ref AKD-…,
giá ước tính), màn WP Admin → Inquiries, đổi Primary trong Elementor Site Settings → Global Colors rồi xem toàn site đổi màu (đặt lại
`#0A7C88`). Đăng video ở nơi bạn chọn, thêm link vào README (dòng "Demo video") và trang About this project (sửa
`seed/elementor/pages/about-this-project.php` rồi chạy lại `bash sites/an-khang-dental/seed/seed.sh`, hoặc nhờ Builder).

**(8) Chỉ khi bạn tự đưa bản WordPress đầy đủ lên hosting thật.**
- **Two Factor (C-9):** đăng nhập admin thật → Users → Profile → Two-Factor Options → bật "Authenticator App (TOTP)", quét mã,
  lưu Backup Codes; làm cho mọi tài khoản sửa nội dung. Mật khẩu quản trị mạnh, khác local; tên đăng nhập không phải `admin`.
  Limit Login Attempts Reloaded giữ chế độ local (không cần cloud app). Plugin bảo mật đầy đủ (Wordfence/Solid Security bản miễn phí) – tùy chọn.
  Giữ `DISALLOW_FILE_EDIT` = true.
- **Chặn file nhạy cảm** (local đã chặn trong `scripts/router.php`): 403 cho đường dẫn có đoạn bắt đầu bằng dấu chấm (`.ht.sqlite`, `.env`, `.git`…),
  `*.log`, `*.sqlite`, `*.sqlite3`, `*.db`, `*.sql`, `*.bak`, `*.zip`, `wp-config.php`. Apache (`.htaccess` gốc site):
  ```apache
  <FilesMatch "(^\.|\.(log|sqlite|sqlite3|db|sql|bak|zip)$|^wp-config\.php$)">
    Require all denied
  </FilesMatch>
  RedirectMatch 403 /\.
  ```
  Nginx: `location ~ /\. { deny all; }` và `location ~* (\.(log|sqlite|sqlite3|db|sql|bak|zip)|/wp-config\.php)$ { deny all; }`.
  Thử: `curl -I https://<tên-miền>/wp-content/debug.log` và `/wp-content/database/.ht.sqlite` phải 403/404.
- **Chặn `readme.html`, `license.txt`, `xmlrpc.php`** (lộ phiên bản WP; KHÔNG xóa file core – bản cập nhật sẽ chép lại). Apache:
  ```apache
  <FilesMatch "^(readme\.html|license\.txt|xmlrpc\.php)$">
    Require all denied
  </FilesMatch>
  ```
  Nginx: `location ~* ^/(readme\.html|license\.txt|xmlrpc\.php)$ { deny all; }`. Thử `curl -I https://<tên-miền>/readme.html` → 403.
  (Local: `xmlrpc.php` 403 do akd-core; `readme.html`, `license.txt` còn 200 vì router dùng chung không chặn.)
- **Tắt log debug:** trong `wp-config.php` đặt `WP_DEBUG` = false, `WP_DEBUG_LOG` = false, `WP_DEBUG_DISPLAY` = false.
  Cần log tạm thì ghi ra thư mục ngoài web root rồi tắt lại.
- **Môi trường:** trong `wp-config.php` của hosting KHÔNG đặt `WP_ENVIRONMENT_TYPE` = `local` (để `production` hoặc bỏ trống).
  Add-on `akd-core/includes/wpsc-static-export.php` chỉ cho header `X-Static-Export: 1` bỏ qua cache khi môi trường là `local`
  (REVIEW N4 đã sửa); nếu chép nguyên `wp-config.php` local lên hosting thì ai cũng bỏ qua được cache bằng header đó.
- **WP Super Cache:** Settings → WP Super Cache → Advanced → chọn **Expert** → "Update Mod_Rewrite Rules" (Apache/LiteSpeed; Nginx
  thêm rule theo tài liệu plugin); bật nén nếu máy chủ chưa nén; giữ thời gian sống cache ≤ 3600 s, "Don't cache pages with GET parameters",
  "Disable caching for logged in visitors". Có thể bỏ add-on xuất tĩnh khỏi cấu hình plugin trên hosting (không cần ở đó). Sau khi đổi,
  thử lại 3 form trên trang đã cache (gửi ngay → bị chặn; sau 3 giây → được nhận).
- **UpdraftPlus:** Backup Now một lần ngay sau khi lên; rồi đặt lịch (files hằng tuần, database hằng ngày, giữ 4–7 bản), nơi lưu NGOÀI
  máy chủ do bạn tự kết nối, email báo cáo tới hộp thư của bạn, thử khôi phục một lần.
- **Email:** form gửi tới `admin_email`. Tự cấu hình SMTP thật (plugin SMTP hoặc dịch vụ hosting), đặt `admin_email` là hộp thư nhận lịch hẹn,
  gửi thử 1 form đặt lịch.

GATE: PASS
