# QC-BACKEND – an-khang-dental (khả năng quản trị nội dung trong wp-admin)

Vòng kiểm bổ sung theo yêu cầu chủ dự án, sau Reviewer APPROVED. Phạm vi: Hello Elementor + `akd-child` + plugin `akd-core`, site local cổng 8882. Phương pháp: grep code child theme + plugin, đọc dữ liệu thật bằng WP-CLI (`post meta get _elementor_data`, `option get`, `menu list`, `eval`), thử sửa tạm trong backend rồi khôi phục. Chưa mở trình duyệt vào wp-admin/Elementor editor (bằng chứng ở mức dữ liệu + render).

## Tóm tắt

1. Nội dung TRANG (Home, Services, Pricing, Team, About, Contact, Privacy, About this project) nằm trong `_elementor_data`, sửa được bằng Elementor. Chứng minh: đổi H1 trang Contact qua `_elementor_data` thì front đổi, khôi phục md5 trùng khớp.
2. Dữ liệu kinh doanh dùng chung (địa chỉ, điện thoại, WhatsApp, giờ mở cửa, danh mục dịch vụ + giá "From $…") là MẢNG PHP cứng trong akd-core, KHÔNG có màn hình quản trị, chỉ đổi được bằng filter/sửa code. Chúng đổ ra header top bar, footer, thanh hành động mobile, shortcode, form đặt lịch, JSON-LD (BE-AKD-01, 02).
3. Header và footer là template PHP của child theme (Elementor free không có Theme Builder); chỉ menu sửa được ở Appearance → Menus. Đoạn giới thiệu footer, tiêu đề cột, dòng demo, nút "Book now", H1/lead trang News, CTA cuối bài viết, chữ trang dịch vụ là chuỗi `__()` cứng (BE-AKD-03).
4. Cùng một dữ kiện bị nhân bản: số điện thoại 9 chỗ trong Elementor + PHP; giá nằm ở 3 chỗ (PHP catalog, tiêu đề "From $…" ở Home/Services, bảng Pricing là widget HTML) nên đổi giá ở một nơi sẽ lệch các nơi khác.
5. Gutenberg: bài News dùng block editor (đủ), nhưng không có pattern, synced pattern hay block tùy biến; Elementor có 5 Saved Templates chèn lại được; shortcode akd-core chèn được vào cả Gutenberg lẫn Elementor. Kết luận Câu 2: "Một phần".

## Câu 1 – Bảng khối nội dung

Ghi chú nguồn: EL = `_elementor_data` của trang; META = post meta; OPT = option; PHP = mảng/chuỗi cứng trong code; `__()` = chuỗi giao diện (chỉ sửa qua bản dịch/Loco, không sửa trong wp-admin).

### Header, footer, menu, thành phần chung

| Khối | Nguồn dữ liệu | Vị trí sửa / file:line | Đánh giá |
| --- | --- | --- | --- |
| Header (bar tối, logo, menu, nút Book now, nút Menu mobile) | Template PHP `themes/akd-child/template-parts/header.php` (header.php gọi qua get_template_part) | Không có Theme Builder. Menu: Appearance → Menus → "Main menu" (vị trí `menu-1`) | Menu OK |
| Logo / tên thương hiệu | PHP: SVG inline + `__('An Khang')` `inc/icons.php:71-78` | Không sửa được trong admin. `custom_logo` có trong theme_mods nhưng bị bỏ qua | BE-AKD-08 |
| Top bar: giờ + điện thoại | PHP mảng `plugins/akd-core/includes/business-info.php:30-68`, in ở `template-parts/header.php:12-25` | Chỉ filter `akd_core_business_info` hoặc sửa code | BE-AKD-01 |
| Nút "Book now" (chữ + link `/contact/#book`) | PHP `template-parts/header.php:14,34,44` | Chỉ sửa code | BE-AKD-03 |
| Menu chính (7 mục, 10 phần tử) | DB: menu "Main menu" (term 4) | Appearance → Menus | OK |
| Footer: logo + đoạn giới thiệu "Gentle, transparent dental care…" | `__()` cứng `template-parts/footer.php:20` | Chỉ sửa code/bản dịch | BE-AKD-03 |
| Footer: Visit us (địa chỉ, điện thoại, bảng giờ) | PHP mảng business-info (như trên), `template-parts/footer.php:23-43` | Không có UI | BE-AKD-01 |
| Footer: Explore | Menu `menu-1` cấp 1 | Appearance → Menus | OK |
| Footer: cột newsletter + tiêu đề "Dental tips in your inbox" | Tiêu đề `__()` `template-parts/footer.php:51`; form shortcode akd-core | Chỉ sửa code | BE-AKD-03 |
| Footer: dòng demo "Portfolio demo website – not a real clinic" | `__()` cứng `template-parts/footer.php:62` | Chỉ sửa code (nội dung bắt buộc theo CLAUDE.md, nên chấp nhận được nhưng không có chỗ sửa) | Nit trong BE-AKD-03 |
| Footer: menu phụ (About this project, Privacy, Contact) | DB: menu "Footer menu" (term 5, vị trí `footer`) | Appearance → Menus | OK |
| Thanh hành động mobile (Call, WhatsApp, Book) | PHP: `whatsapp_url`, điện thoại từ business-info; nhãn theo trang `inc/template-tags.php:163-186` | Chỉ sửa code | BE-AKD-01 |
| Tên site / tagline (thẻ title trang chủ) | OPT `blogname`, `blogdescription` | Settings → General | OK |
| Favicon | Site Icon (OPT `site_icon`) + `favicon.svg` trong theme | Appearance → Customize → Site Identity (PNG); SVG chỉ sửa file | Nit |
| Màu, font toàn site | Elementor Kit (post 5): system_colors 4 màu + custom_colors 11 màu | Elementor → Site Settings → Global Colors / Typography | OK |

### Trang công khai

| Trang | Khối | Nguồn | Vị trí sửa / file:line |
| --- | --- | --- | --- |
| Home (31) | Hero: eyebrow, H1, lead, 2 nút + link | EL (heading, text-editor, button) | Pages → Home → Edit with Elementor → widget tương ứng |
| Home | Hàng tin cậy "4.9 demo rating · Same-week visits · Most PPO…" | EL widget HTML | Elementor → widget HTML Code (sửa bằng mã HTML) |
| Home | Ảnh hero | EL widget Image (id 23, Media Library) | Elementor → Image → Choose Image |
| Home | 6 thẻ dịch vụ (tên, mô tả, "From $…", link) | EL heading/text-editor + widget HTML cho link | Elementor; GIÁ trùng với catalog PHP (BE-AKD-02) |
| Home | Why An Khang, 3 bác sĩ (thẻ), bảng giá rút gọn, 3 review, FAQ (nested-accordion 6 câu) | EL (FAQ là text-editor; bác sĩ, bảng giá, review là widget HTML) | Elementor; bảng giá/bác sĩ/review phải sửa trong HTML Code (BE-AKD-05) |
| Home | Bản đồ `[akd_map]`, `[akd_clinic_info]`, `[akd_hours]` | EL widget Shortcode → dữ liệu từ PHP business-info | Shortcode đổi được trong Elementor, nhưng NỘI DUNG (địa chỉ/giờ) chỉ sửa code (BE-AKD-01) |
| Home | Dải CTA cuối "Ready for a visit…" + "Prefer to talk? (408) 555-0142" | EL (heading, text-editor, button, HTML) | Elementor; số điện thoại gõ tay trong HTML (BE-AKD-07) |
| Services (32) | H1, mô tả, 6 thẻ + giá, ghi chú | EL | Pages → Services → Elementor |
| Service chi tiết (36, 38, 34) | Thân bài (heading/text/HTML) | EL của bài `akd_service` | Services → từng dịch vụ → Edit with Elementor |
| Service chi tiết | Tiêu đề, excerpt (lead), ảnh đại diện | post title, excerpt, thumbnail | Services → Edit (khung Excerpt, Service image) |
| Service chi tiết | Duration, Price note, Q&A, Meta description | META `akd_duration`, `akd_price_note`, `akd_service_faq`, `akd_meta_description` | Services → Edit → hộp "Service details" (meta box `includes/meta-boxes.php:17-88`) |
| Service chi tiết | Giá "From $…" (chip, thẻ bên) | PHP catalog theo `akd_service_key` | Chọn khóa ở hộp "Catalog service"; GIÁ chỉ sửa code `includes/catalog.php:18-50` (BE-AKD-02) |
| Service chi tiết | Chữ cố định: "Final price confirmed after your exam", "Not sure which treatment…", nhãn nút thẻ liên quan | `__()` `single-akd_service.php:65,112-113`, `inc/template-tags.php:194-209` | Chỉ sửa code (BE-AKD-03) |
| Service chi tiết | Form đặt lịch cuối trang | Shortcode `[akd_booking_form service=…]` gắn cứng trong template `single-akd_service.php:76` | Danh sách dịch vụ/giá từ catalog PHP |
| Pricing (33) | H1, mô tả, 4 tab bảng giá (nested-tabs, bảng nằm trong widget HTML) | EL | Elementor → HTML Code từng tab (BE-AKD-05); giá trùng PHP catalog (BE-AKD-02) |
| Our Team (51) | 3 bác sĩ: tên, chức danh, tiểu sử, chip chuyên môn, nút Book with… | EL (heading, text-editor, HTML, button) | Elementor; ảnh bác sĩ là SVG nằm trong theme, đường dẫn gõ tay trong HTML (BE-AKD-05) |
| About (52) | Sứ mệnh, số liệu (12 years…), công nghệ, ảnh, CTA | EL | Elementor; "Appointments from 8:00 AM…" trùng giờ PHP (BE-AKD-07) |
| News (55, trang bài viết) | H1 "Dental tips & news", lead, breadcrumb, tiêu đề dải email | `__()` cứng `home.php:19-23,58` | Chỉ sửa code; nội dung trang News (rỗng) bị bỏ qua (BE-AKD-03) |
| News | Danh sách bài (thẻ) | Post type `post`: title, excerpt, ảnh | Posts → All Posts |
| Bài viết (58, 56, 60) | Tiêu đề, nội dung, ảnh, tác giả, ngày | Post content (block editor), author user, ngày | Posts → Edit (Gutenberg) |
| Bài viết | Khối "Have a question about your own teeth?" cuối bài + nút | `__()` cứng `single.php:58-60` | Chỉ sửa code (BE-AKD-03) |
| Contact (14) | H1, mô tả, form đặt lịch `[akd_booking_form]`, form liên hệ `[akd_contact_form]`, thông tin phòng khám/giờ/bản đồ | EL widget Shortcode; dữ liệu PHP | Elementor; nhãn form, gợi ý ("We are open Monday to Saturday", ví dụ số `(415) 555-0132`), thông báo lỗi/thành công là `__()` trong `templates/booking-form.php:84,102,139` và `includes/forms.php` |
| About this project (53), Privacy Policy (3) | Toàn bộ văn bản | EL | Pages → … → Elementor |
| Form: danh sách dịch vụ, ước tính giá | PHP catalog `includes/catalog.php` | Không có UI | BE-AKD-02 |
| Form: người nhận email | OPT `admin_email` (filter `akd_core_form_recipient`) | Settings → General | OK |
| Form: yêu cầu khách gửi | CPT `akd_inquiry` (không public, show_ui=1) | Menu admin Inquiries | OK (xem được trong admin) |
| SEO title | Tự sinh từ tiêu đề trang + tên site (core title-tag), trang chủ = tên + tagline | Đổi tiêu đề trang / Settings → General; không có trường SEO title riêng | Nit |
| SEO meta description (page, post) | META `akd_meta_description` (15/15 nội dung đã có) | Không có hộp riêng cho page/post; chỉ qua khung Custom Fields của block editor (đã bật `custom-fields`) hoặc REST. Elementor không có chỗ sửa | BE-AKD-06 |
| SEO description của Service | META cùng khóa | Hộp "Service details" | OK |
| JSON-LD Dentist/FAQ/Breadcrumb | PHP từ business-info + FAQ meta | Theo dữ liệu nguồn | Phụ thuộc BE-AKD-01 |
| Sitemap, robots, OG | Core + `includes/seo.php` | Tự động | OK |

### Bằng chứng sửa trong backend rồi front đổi (đã khôi phục)

Trang Contact (ID 14). Giá trị gốc: `_elementor_data` md5 `5929a7e270a84829a213fd9514acd8ff`, heading H1 "Book an appointment", meta description `Request an appointment at An Khang Dental in San Jose, or send us a message. Open Monday to Saturday; call (408) 555-0142.`

- Sửa: `wp eval` thay `"title":"Book an appointment"` bằng `"title":"QC TEMP heading"` (replaced=1) và `update_post_meta(14,"akd_meta_description","QC TEMP description")`, `wp_cache_clear_cache()`, `wp elementor flush-css` (Success).
- curl `/contact/` sau sửa: `<h1 class="elementor-heading-title elementor-size-default">QC TEMP heading</h1>` và `<meta name="description" content="QC TEMP description" />`.
- Khôi phục bằng thao tác ngược (restored=1), xóa cache, flush-css. curl lại: H1 = "Book an appointment", meta description = giá trị gốc; md5 `_elementor_data` = `5929a7e270a84829a213fd9514acd8ff` (trùng); so sánh meta description: `desc-same`.
- Không sửa gì khác. Không chứng minh được bằng thao tác ở UI (không mở editor).
- Phủ định: `wp option list --search='akd*'` chỉ có `akd_core_form_key` → không tồn tại option nào chứa địa chỉ, giờ, giá.

### Đo mức nhân bản dữ kiện (`wp eval`, bài/trang đã publish)

Số điện thoại `555-0142`: 9 lần trong dữ liệu Elementor (Home 3, Services 2, Pricing 1, Team 1, About 1, Contact 1) + PHP business-info + meta description Contact; giờ viết thành chữ: About, Contact và gợi ý form; giá `$95/$350/$3,200/$4,800/$180/$120`: Home 9, Services 6, Pricing 11, ba trang dịch vụ + ba bài viết mỗi trang 1, meta Pricing, và catalog PHP. Hệ quả: đổi một giá/số điện thoại phải sửa ~10–25 chỗ ở nhiều nơi khác kiểu (Elementor + code).

## Câu 2 – Gutenberg và tái sử dụng

| Hạng mục | Kết quả | Bằng chứng |
| --- | --- | --- |
| Editor của bài viết (News) | Block editor (Gutenberg) bật cho `post`; nội dung đã lưu dạng block (`<!-- wp:paragraph -->`…) | `use_block_editor_for_post_type('post')` = true; `post get 58` |
| Editor của trang | Elementor (`_elementor_edit_mode=builder`, template Elementor Full Width) cho 8 trang; block editor vẫn bật cho `page` | dump `_elementor_data`; `use_block_editor_for_post_type('page')` = true |
| Dịch vụ `akd_service` | Cả Elementor lẫn block editor (`elementor_cpt_support` = page, post, akd_service) | option + `supports` |
| Tắt block editor / classic-editor | Không. Không có filter `use_block_editor_for_post`; filter `use_block_editor_for_post_type` chỉ có `_disable_block_editor_for_navigation_post_type` (core). Không cài classic-editor | `$wp_filter` |
| CPT `show_in_rest` = false | `akd_inquiry` (nội bộ, đúng ý), `elementor_component`, `e_global_class`, `e_default_style`, `llar_digest_day` (của plugin bên thứ ba). `akd_service` = true | `get_post_types` |
| Block pattern / synced pattern (`wp_block`) | Không: 0 post `wp_block`, 0 pattern tên `akd*`, không `register_block_pattern`, không thư mục `patterns/`; không có block tùy biến (`register_block_type` = 0), không `theme.json` | `post list --post_type=wp_block` = 0; `WP_Block_Patterns_Registry`; grep |
| Elementor Saved Templates | Có 5 template loại container: AKD Hero, AKD Service Card, AKD Book CTA, AKD Doctor Card, AKD FAQ (ID 25-29). Chèn lại qua Elementor → Add Template → My Templates (tính năng free). Chưa trang nào dùng; trang là bản sao, nên sửa template không cập nhật trang cũ (Global Widget là Pro, không dùng) | `post list elementor_library`; `_elementor_template_type=container` |
| Shortcode tự viết chèn vào page/post bất kỳ | Có. 6 shortcode: `akd_hours`, `akd_clinic_info`, `akd_map`, `akd_booking_form`, `akd_contact_form`, `akd_newsletter_form` | `do_shortcode()` mỗi cái ra HTML đúng (bảng giờ, danh sách địa chỉ, form…) |
| Dùng được trong Gutenberg | Có, qua block Shortcode: `apply_filters('the_content', '<!-- wp:shortcode -->[akd_hours]…[akd_booking_form service="teeth-whitening"]…')` ra `<table>`, `<form>`, dịch vụ `teeth-whitening` được chọn sẵn. Lưu ý `do_blocks()` đơn thuần không chạy shortcode (hành vi core, shortcode xử lý ở the_content) | `wp eval` |
| Dùng được trong Elementor | Có, widget Shortcode (đã dùng ở Home, Contact) | dump |

Kết luận Câu 2: **Một phần.** Elementor tái sử dụng được (5 Saved Templates, chèn bản sao), shortcode dùng được ở cả hai editor. Nhưng phía Gutenberg (bài News) không có pattern nào, nên khối CTA cuối bài/khối FAQ/khối chèn form phải gõ lại hoặc nằm cứng trong `single.php`.

Đề xuất:
1. Đăng ký pattern bài News: "CTA đặt lịch", "Câu hỏi thường gặp", "Bảng giá rút gọn" bằng `register_block_pattern()` trong akd-core (hoặc tạo synced pattern `wp_block` qua admin). Công sức 2–3 giờ.
2. Chuyển khối CTA cuối bài khỏi `single.php:58-60` thành pattern/option để sửa được. 1 giờ.
3. Ghi vào README hướng dẫn "chèn Saved Template" và đặt tên/danh mục rõ cho 5 template. 0,5 giờ.

## Danh sách lỗi

| Mã | Mức | Mô tả | Bằng chứng | Đề xuất sửa |
| --- | --- | --- | --- | --- |
| BE-AKD-01 | Major | Thông tin phòng khám (tên, địa chỉ, điện thoại, WhatsApp, giờ mở cửa, tọa độ) là mảng PHP cứng, không có trang cài đặt hay Customizer. Chủ phòng khám không đổi được địa chỉ/giờ ở footer, top bar, thanh mobile, form, JSON-LD | `plugins/akd-core/includes/business-info.php:30-68`; `option list --search=akd*` chỉ có `akd_core_form_key`; grep không có `register_setting`/`add_options_page` | Thêm trang Settings → Clinic (Settings API) hoặc ACF-free tùy chọn lưu trong option `akd_clinic`, hàm `akd_core_business_info()` đọc option rồi mới đến mặc định. Công sức 3–4 giờ |
| BE-AKD-02 | Major | Danh mục dịch vụ và giá ("From $…") cứng trong PHP; đồng thời giá còn gõ tay trong Elementor (Home, Services, Pricing) nên hai nguồn lệch nhau khi đổi. Không thêm/bớt dịch vụ trong form đặt lịch được | `includes/catalog.php:18-50`; `meta-boxes.php:48-66` chỉ chọn khóa; dump Elementor: giá có ở Home 9, Services 6, Pricing 11 chỗ | Đưa `price_from` thành meta của `akd_service` (hoặc option catalog) và hiển thị giá ở Elementor bằng shortcode `[akd_price service="…"]`; hoặc ghi rõ trong README "giá sửa ở 2 nơi". Công sức 3 giờ |
| BE-AKD-03 | Major | Văn bản kinh doanh hiển thị là chuỗi cứng trong template PHP, không có trong DB/Elementor: giới thiệu footer, tiêu đề cột, nút "Book now" + link, H1/lead trang News (trang News trong DB rỗng và bị bỏ qua), khối CTA cuối bài, chữ cố định trang dịch vụ ("Final price confirmed after your exam", "Not sure which treatment…") | `template-parts/footer.php:20,25,51,62`; `template-parts/header.php:14,34`; `home.php:22-23,58`; `single.php:58-60`; `single-akd_service.php:65,112-113`; `inc/template-tags.php:194-209` | News: lấy H1 từ `get_the_title(page_for_posts)` và lead từ excerpt/nội dung trang News. Footer: dùng Customizer (`customize_register`) hoặc option cho đoạn giới thiệu. CTA cuối bài: pattern/option. Công sức 3–4 giờ. Dòng demo footer có thể giữ cứng (yêu cầu dự án), ghi chú trong README |
| BE-AKD-04 | Minor | Phân loại: chuỗi giao diện chung (nhãn form, thông báo lỗi/thành công, breadcrumb, 404, tìm kiếm, "Back to top") bọc `__()` đúng quy ước, nhưng không thấy `languages/` trong child theme để dịch → chỉ đổi bằng sửa code | `404.php:18-32`; `search.php:25-93`; `templates/booking-form.php:84,102,139`; `ls themes/akd-child` không có `languages/` | Chấp nhận như chuỗi UI; ghi vào README "chỉ sửa qua bản dịch (Loco Translate) hoặc code" |
| BE-AKD-05 | Minor | Nội dung có cấu trúc nằm trong widget HTML thay vì widget trực quan: 4 bảng giá, thẻ bác sĩ (chip chuyên môn, năm kinh nghiệm), review, hàng tin cậy, breadcrumb, link của thẻ dịch vụ. Ảnh bác sĩ là SVG trong theme, đường dẫn `/wp-content/themes/akd-child/assets/img/doctors/*.svg` gõ trong HTML nên không đổi ảnh bằng Media Library | dump Elementor: Pricing/Our Team/Home widget `html`; `_elementor_data` trang 51 chứa đường dẫn svg | Dùng widget Image + Heading/Text/Table cho phần bác sĩ/giá hoặc thêm hướng dẫn "Sửa trong HTML Code". Công sức 2–3 giờ |
| BE-AKD-06 | Minor | Meta description của Page/Post không có ô nhập trong admin (hộp chỉ có ở Service). Chỉ sửa qua Custom Fields của block editor hoặc REST; Elementor không có chỗ. SEO title không có trường riêng | `meta-boxes.php:22` (chỉ `akd_service`); `post-types.php:61-73` đăng ký meta cho page/post | Mở rộng meta box sang `page` và `post` (cùng callback). 1 giờ |
| BE-AKD-07 | Minor | Dữ kiện nhân bản gõ tay: số điện thoại 9 chỗ Elementor + PHP; giờ ("Appointments from 8:00 AM…", "Open Monday to Saturday"); gợi ý form "We are open Monday to Saturday" và ví dụ số `(415) 555-0132` cứng trong PHP | `seed/elementor/components.php:510,583,786`; `templates/booking-form.php:84,102`; đo bằng `wp eval` ở trên | Dùng shortcode `[akd_phone]` trong Elementor (đọc từ business-info); sau BE-AKD-01 gom về một nguồn. 1–2 giờ |
| BE-AKD-08 | Minor | Logo/tên thương hiệu (SVG + chữ) cứng trong PHP, bỏ qua Custom Logo; `custom_logo` trống | `inc/icons.php:71-78`; `get_theme_mod('custom_logo')` | Dùng `has_custom_logo()` rồi mới đến SVG mặc định. 0,5 giờ |
| BE-AKD-09 | Nit | Dữ liệu thừa trong DB: dịch vụ nháp "Test" (ID 13), trang nháp "Elementor Smoke" (11), "Sample Page" (2), bài nháp "Hello world!" (1) làm rối danh sách quản trị | `post list --post_status=any` | Người dùng quyết định xóa (đã ghi trong RELEASE bước dọn; QC không xóa) |
| BE-AKD-10 | Nit | Chưa có pattern/synced pattern cho News và Saved Template chưa được dùng/đặt trong danh mục | Câu 2 | Xem đề xuất Câu 2 |

Không có lỗi PHP: `bash qa/scripts/check-php-log.sh an-khang-dental` → `C-07 PASS – không có PHP warning/notice/fatal`. Server local chạy lại bằng `scripts/serve.sh` (cổng 8882).

Kết luận vòng 1 (cũ): FAIL – 8 bug (3 Major, còn lại Minor/Nit). Xem vòng 2 bên dưới.

## Vòng 2 – kiểm lại sau sửa (2026-12-05)

Phạm vi: BE-AKD-01…03 (Major) sau khi akd-core thêm Settings, catalog = CPT `akd_service`, shortcode dữ liệu. Môi trường: http://localhost:8882. Script QC: `qa/scripts/be-r2-lib.mjs`, `be-r2-akd-admin.mjs`, `be-r2-akd-elementor.mjs`, `be-r2-regress.mjs` (tài khoản nạp từ biến môi trường, không in).

### 1. Ba bug Major – ĐÃ ĐÓNG (WP-CLI + curl, có khôi phục)

| Bug | Sửa tạm | curl sau xóa cache (WP Super Cache) | Khôi phục |
| --- | --- | --- | --- |
| BE-AKD-01 | `wp option patch update akd_site_settings phone "(408) 555-0199"`; `hours saturday closes 15:00` | Home 7×`555-0199`, Pricing 4×, Contact 6×, Services 5×, trang dịch vụ 5×; 0×`555-0142`; "3:00 PM" thay cho giờ Thứ Bảy | `option update … --format=json < bản sao lưu`: md5 `cf52de09…` trùng; curl: `555-0142` 7×/4×/5×, 0×`555-0199` |
| BE-AKD-02 | `wp post meta update 38 akd_price_from 375` (Teeth whitening) | `$375`: Home 2×, Services 1×, Pricing 3× (bảng + 2 meta description), Whitening 6×; Pricing còn 1×`$350` là dòng "Retainer set" (giá riêng, đúng); Implants vẫn `$3,200` | `post meta update 38 akd_price_from 350` → curl: 0×`$375`, `$350` trở lại (Home 2×, Whitening 6×) |
| BE-AKD-03 | `option patch update akd_site_settings footer_about "QC2 footer intro"`, `post_cta_title`, `service_help_title "QC2 help title"` | Footer mới ở 6/6 trang; hộp "help" mới ở 2 trang dịch vụ; | cùng lượt khôi phục option; curl 0 chuỗi "QC2" |

### 2. Kiểm trên giao diện wp-admin (Playwright, đã đăng nhập)

| Việc | Kết quả |
| --- | --- |
| Settings › An Khang Dental settings | PASS: H1 đúng, 40 trường, 0 lỗi console |
| Lưu hợp lệ (điện thoại `(408) 555-0188`, Thứ Bảy đóng 15:00, giới thiệu footer) | PASS: "Settings saved."; Home 7×số mới, 0×số cũ, giới thiệu mới, "3:00 PM"; Contact 6×số mới |
| Giá trị sai (điện thoại "abc"; Thứ Hai đóng 07:00 < mở 08:00) | PASS: 2 thông báo (`Phone: the value is empty or not valid. The previous value was kept.` và `Monday: enter both an opening and a closing time … The previous hours were kept.`); mở lại: phone vẫn `(408) 555-0188` (giá trị trước đó), giờ Thứ Hai vẫn `18:00`; front không có "abc" |
| Khôi phục bằng form | PASS: Home 7×`555-0142`, 0×số thử, 0 "QC2"; option md5 `cf52de09…` trùng bản gốc (kiểm bằng WP-CLI) |
| Dịch vụ Teeth whitening (ID 38) trong editor | PASS: meta box "Service details" có `#akd-price-from` = 350, ô price items, ô "This service has its own page"; 0 lỗi console |
| Elementor editor, Home (ID 31), không lưu | PARTIAL: 104 widget, 0 lỗi console, 0 request lỗi. Widget Text Editor/Shortcode hiện đúng giá trị (điện thoại `(408) 555-0142`, giờ 8:00 AM–6:00 PM). **Widget Heading và HTML hiển thị shortcode thô trong preview của editor** (13 chỗ: 6 giá "From [akd_price …]" ở thẻ dịch vụ, bảng giá rút gọn, link `tel:[akd_phone format=tel]`, "Prefer to talk? [akd_phone]"). Front đã đúng (0 shortcode thô trên 5 trang, đo ở mục 3) → xem BE-AKD-R2-01 (Minor) |
| Không bấm Update/Publish | Đúng |

### 3. Hồi quy front (375 và 1280)

`/`, `/contact/`, `/pricing/`, `/services/`, `/services/teeth-whitening/`: 10/10 lượt đều 200, đúng 1 H1, 0 px tràn ngang, 0 lỗi console, 0 request lỗi, dòng demo đúng 1 lần, 0 shortcode thô. Hero Home và trang dịch vụ: `fetchpriority="high"`, `loading="eager"`. Ảnh chụp: `qa/artifacts/an-khang-dental/be-r2/`.

Playwright `qa/playwright.akd.config.ts` với `--grep "T12 service pages|QC-BACKEND"`: **11 passed, 3 skipped** (3 test bị skip theo điều kiện trong spec, ví dụ chỉ chạy ở một khung; 0 failed) gồm teardown `kit-color`. Màu Kit sau test (`set-kit-color.php get`): `primary=#0A7C88`.

### 4. PHPCS, log

- PHPCS (ruleset của site): exit 0, 0 lỗi 0 cảnh báo.
- `bash qa/scripts/check-php-log.sh an-khang-dental` (chạy sau toàn bộ thao tác admin và Playwright): PASS.

### 5. Dữ liệu tạo trong lượt này

Không tạo post/term mới. Option `akd_site_settings` và meta `akd_price_from` ID 38 đã khôi phục (md5/giá trị trùng). Test T12/QC-BACKEND không tạo bản ghi mới (đường dẫn "past date" bị từ chối).

### 6. Bug mới

| Mã | Mức | Mô tả | Bằng chứng | Đề xuất |
| --- | --- | --- | --- | --- |
| BE-AKD-R2-01 | Minor | Trong Elementor editor, widget Heading và HTML hiển thị shortcode thô (`[akd_price …]`, `[akd_phone …]`) thay vì giá trị, vì hai widget này dựng preview phía trình duyệt từ cài đặt thô; shortcode chỉ được thay ở front (filter `elementor/frontend/the_content`). Chủ site có thể tưởng giá bị hỏng khi sửa. Front đúng, lưu không làm hỏng dữ liệu. | `be-r2-akd-elementor.mjs`: `rawInVisibleText` = 12, `rawInHtml` = 13 trong `#elementor-preview-iframe`; cùng script cho thấy điện thoại/giờ ở widget Text Editor/Shortcode hiện đúng | Ghi vào README "Editing content in wp-admin": trong editor, giá/điện thoại hiện dạng `[akd_price …]`; xem giá thật ở xem trước trang. Hoặc đổi các heading giá sang widget Shortcode/Text Editor. Không chặn. |

Các Minor vòng 1 còn lại (BE-AKD-04, 05, 06, 08, 09, 10) giữ nguyên, không chặn.

Gate vòng 2 (cũ): PASS

## Vòng 3 – kiểm Minor/Nit và editor (2026-12-05)

Đăng nhập bằng cookie tạm sinh qua WP-CLI (`qa/helpers/wp-cookie-login.mjs`), không mật khẩu, không đọc `.env`; giá trị cookie chỉ ở bộ nhớ tiến trình. Script: `qa/scripts/be-r3-*.mjs`. Ảnh: `qa/artifacts/an-khang-dental/be-r3/`. Không bấm Update/Publish; mọi chỉnh sửa trong editor bỏ khi đóng trình duyệt.

### 1. Elementor editor (Home #31, Pricing #33, dịch vụ Teeth whitening #38, Saved Template #26)

| Kiểm | Kết quả | Bằng chứng |
| --- | --- | --- |
| 0 lỗi console, 0 request lỗi, 0 shortcode thô trên canvas | PASS | 4 tài liệu: `editorConsole` rỗng, `failed` rỗng, `rawText`=0, `rawHtml`=0 (Home 104 widget, trong đó 89 trường inline) |
| Category "An Khang Dental" với 12 widget | PASS | Panel: Business field, Breadcrumb, Trust row, Review card, Price table, Card links, Card icon, Doctor photo, Doctor details, Check list, Steps, Arrow link (`elementor-31-panel.png`) |
| Business field hiện giá trị thật | PASS | Canvas Home: `(408) 555-0142` ×4+, giá `$95`, `$350`, `$4,800`, `$3,200`, `$180` |
| Sửa chữ trực tiếp trên canvas (bấm chữ, gõ) | PASS | Gõ được và chữ đổi ngay ở Review card, Doctor details, Trust row, Card links (chữ nằm trong thẻ a), Arrow link, Price table (6 trường), Check list (4), Steps (6) |
| Thêm/xóa mục Repeater, canvas đổi ngay | PASS có lỗi nhỏ (BE-AKD-R3-01) | Thêm mục: canvas đổi ở Trust row (7→9 phần tử), Card links, Price table, Check list, Steps, Doctor details; xóa mục: canvas giảm ở các widget có ≥ 2 mục. Không xóa được mục cuối (xem bug) |
| Mở Saved Template trong category | PASS | 5 template gán category "An Khang Dental" (đếm 5); template #26 mở được, 0 lỗi, 0 shortcode thô, điện thoại và giá thật |

### 2. Block editor (bài News #58)

| Kiểm | Kết quả | Bằng chứng |
| --- | --- | --- |
| 0 block invalid | PASS | Mở: 21 block, 0 invalid; sau thêm FAQ và xóa mục: 24 block, 0 invalid; 0 lỗi console |
| `akd/post-cta` sửa chữ trên canvas | PASS | Gõ vào H2 và chữ nút: canvas và attribute đổi ngay (`title` thêm "ZQX") |
| Link qua toolbar | PASS | Toolbar có "Edit button link", mở popover LinkControl với `/contact/#book` (`block-58-cta-link.png`) |
| `akd/faq` thêm/xóa câu hỏi | PASS | Chèn FAQ: 2 mục; bấm "+" trong khối: 3 mục, gõ được câu hỏi; toolbar Options → Delete: về 2 mục (canvas và store khớp). `akd/faq-item` có "Select parent block: FAQ" |
| Trình chèn có category của site | PASS | Nhóm đầu "AN KHANG DENTAL" gồm "Booking call-to-action" và "FAQ" (`block-58-inserter.png`) |
| Canvas hiện shortcode thô | Có (BE-AKD-R3-02, Minor) | Đoạn "The bottom line" hiện `([akd_price service=check-up-cleaning] at our clinic)`; front đúng |

### 3. Hộp SEO, Settings → Forms, Customizer

| Kiểm | Kết quả | Bằng chứng |
| --- | --- | --- |
| Hộp SEO ở page #52, post #58, service #38 | PASS có lỗi nhỏ (BE-AKD-R3-03) | Cả 3 có ô "SEO title" (bộ đếm "17 / 70 characters" khi gõ); page và post có thêm meta description; dịch vụ chỉ SEO title (mô tả ở "Service details"). Không lưu |
| Settings → Forms, lưu hợp lệ | PASS | 10 trường Forms; đổi tiêu đề → "Settings saved", `/contact/` hiện tiêu đề mới |
| Settings → Forms, lưu sai | PASS | Chủ đề " \| " (không có mục hợp lệ) → thông báo `Contact form: topics: the value is empty or not valid. The previous value was kept.`, textarea giữ giá trị cũ. (Để trống hẳn bị chặn ở trình duyệt vì ô bắt buộc) |
| Khôi phục | PASS | md5 option `akd_site_settings` trước `c96eabfa` = sau `c96eabfa`, JSON giống hệt |
| Customizer có Logo | PASS | Site Identity → control "Logo" (`customizer-logo.png`) |

### 4. Hồi quy front, test, PHPCS, log

- Front 375 và 1280 (Home, Pricing, Teeth whitening, News, 1 bài, Contact): 12/12 lượt 200, 1 H1, 0 px tràn, 0 lỗi console, 0 request lỗi, dòng demo 1 lần, 0 shortcode thô; hero Home, dịch vụ, bài: `fetchpriority="high"` + `loading="eager"`, News `fetchpriority="high"`. Ảnh `*-375.png`, `*-1280.png`.
- Playwright `qa/playwright.akd.config.ts` `--grep "T12 service pages|QC-BACKEND"`: 11 passed, 3 skipped (test `@form` theo điều kiện), 0 failed, gồm teardown `kit-color`. Màu Kit sau test: `primary=#0A7C88`.
- PHPCS ruleset site: exit 0. `bash qa/scripts/check-php-log.sh an-khang-dental` (cuối đợt, sau mọi thao tác admin): PASS.
- Dữ liệu: không tạo bản ghi; chỉ đổi tạm tiêu đề form liên hệ rồi khôi phục (md5 trùng). Ghi chú: ở một lần chạy thử, bộ chọn menu của script nhầm bấm mục "Delete Cache" trên thanh admin (chỉ xóa cache trang, không xóa dữ liệu).

### 5. Bug mới (đều Minor, không chặn)

| Mã | Mức | Mô tả | Bước tái hiện | Mong đợi / Thực tế | Bằng chứng | Đề xuất |
| --- | --- | --- | --- | --- | --- | --- |
| BE-AKD-R3-01 | Minor | Không xóa được mục cuối của Repeater; ví dụ bác sĩ chưa có "Chips" thì thêm 1 mục rồi không xóa được, nút Remove ẩn | Elementor #31 → chọn Doctor details → Chips → Add Item → mục duy nhất không có nút xóa | Mong đợi: xóa được mọi mục (danh sách rỗng ẩn gọn như front). Thực tế: Elementor mặc định `prevent_empty` = true, 8 repeater của 6 widget chưa đặt `prevent_empty => false` | `repeater-akd-doctor-details.png`; `be-r3-repeater-debug.mjs`: `removeBtns:[false]` | Thêm `'prevent_empty' => false` cho repeater tùy chọn (chips, facts, lines, links, checks) |
| BE-AKD-R3-02 | Minor | Canvas block editor hiện mã `[akd_price service=…]` thô trong đoạn văn của 3 bài News (front đã đúng) | Mở bài #58, 56 hoặc 60 trong block editor, cuộn tới cuối bài | Mong đợi: thấy giá thật hoặc block giá. Thực tế: thấy chữ `[akd_price service=check-up-cleaning]` | `be-r3-block-editor.mjs`: `rawShortcodeInCanvas` = 1 (#58); `block-58-cta-link.png`; grep nội dung #56/#60 cũng có | Thêm block giá dịch vụ (dynamic, ServerSideRender) cho brief A5 và đưa vào bài, hoặc ghi vào README rằng canvas hiện mã |
| BE-AKD-R3-03 | Minor | ID trùng `akd-seo-title` ở hộp SEO: tiêu đề hộp (h2 do WordPress sinh từ id hộp) và ô nhập; `<label for="akd-seo-title">` trỏ vào h2 nên nhãn không gắn với ô, trình đọc màn hình và bấm nhãn không focus ô | Mở page/post/service trong editor → kiểm `document.querySelectorAll('#akd-seo-title')` | Mong đợi: 1 phần tử. Thực tế: 2 (H2 và INPUT) ở cả page, post, service | `be-r3-admin.mjs`: `dupIds`=2, `labelFor`="H2"; `seo-box-page.png` | Đổi id ô nhập (ví dụ `akd-seo-title-field`) hoặc id hộp meta box, cập nhật `data-akd-count`, label và `seo-box.js` |

Tóm tắt: 0 Blocker, 0 Major, 3 Minor. BE-AKD-09 (dữ liệu thử cần dọn) vẫn chờ người dùng duyệt xóa.

Gate vòng 3: PASS

## Vòng 4 – kiểm lại sửa BE-AKD-R3-01..03 (2026-12-05)

Đăng nhập bằng `qa/helpers/wp-cookie-login.mjs` (không đọc `.env`). Script: `qa/scripts/be-r4-elementor.mjs`, `be-r4-blocks.mjs`, `be-r4-token-remove.mjs`, `be-r4-seo.mjs`, `be-r4-regress.mjs`. Ảnh: `qa/artifacts/an-khang-dental/be-r4/`. Không bấm Update/Publish/Save, không bấm "Delete Cache"; mọi chỉnh sửa trong editor bỏ khi đóng trình duyệt. Không chạy `wp eval` tay; `debug.log` không tồn tại trước và sau.

### 1. BE-AKD-R3-01 – Repeater xóa tới 0 rồi thêm lại (Elementor editor)

| Kiểm | Kết quả | Bằng chứng |
| --- | --- | --- |
| Home #31: Trust row Items (3), Card links Links ×6, Doctor details Chips ×3, Facts ×3, Lines ×3, Price table Rows (4) | PASS | Mỗi Repeater: xóa bằng nút Remove tới 0 mục (nút Remove luôn hiện ở mục cuối), canvas widget chuyển `elementor-widget-empty`, bấm Add → 1 mục, canvas dựng lại; xóa lần nữa → 0, thêm lại → 1 (`afterRemove=0, afterAdd=1, afterRemove2=0, afterAdd2=1`, `canvasUpdated=true`) |
| Pricing #33: Price table Rows ×4 (4 mục mỗi bảng) | PASS | như trên |
| Dịch vụ #38: Check list Lines (4), Steps Steps (3) | PASS | như trên |
| 0 lỗi console, 0 request lỗi, không lưu | PASS | `editorConsole`=[], `failed`=[] cả 3 tài liệu + lượt phần mục; md5 `_elementor_data` #31, #33, #38 trước = sau (`19a7ca8b…`, `19f2ace3…`, `961532f4…`) |

Đủ 8 Repeater của 6 widget (Doctor details ×3, Trust row, Price table, Card links, Check list, Steps). Ảnh `elementor-31.png`, `elementor-33.png`, `elementor-38.png`.

### 2. BE-AKD-R3-02 – token giá trong block editor

| Kiểm | Kết quả | Bằng chứng |
| --- | --- | --- |
| Hiện giá thật, không `[akd_` | PASS | #58 `$95`; #56 `$4,800`, `$5,400`, `$5,500`; #60 `$3,200`; `rawShortcode`=[] cả 3 bài |
| Nền nhạt + tooltip | PASS | nền `rgba(10,124,136,.12)`; khi hover `::after` = "Updates automatically from the service price" (nền `#1e1e1e`); bấm token mở popover "Check-up & Cleaning – starting price: $95 … Edit this service" (`block-58-tooltip.png`, `block-58-popover.png`) |
| Toolbar "Insert service price" chèn/xóa | PASS | Nút có trên toolbar đoạn; menu liệt kê giá khởi điểm + giá phụ theo dịch vụ; chèn "Teeth Whitening – starting price" → thêm token `$350` (2 token); đặt con trỏ sau token rồi Backspace → về 1 token (`block-58-inserted.png`, `block-58-removed.png`) |
| 0 block invalid | PASS | #58 21, #56 18, #60 21 block, 0 invalid; sau chèn/xóa vẫn 0; 0 lỗi console |
| Đổi `akd_price_from` (dịch vụ #151 check-up-cleaning) | PASS | 95 → 99: editor #58 token `$99`; front `/how-often-should-you-get-a-dental-cleaning/?qa=…` "($99 at our clinic)"; khôi phục 95: editor `$95`, front "($95 …)". md5 giá trị gốc trước `9672a5e9…` = sau `9672a5e9…` |

Ghi chú (không phải bug): URL front không có tham số vẫn trả bản trang cache cũ ($95) sau khi đổi meta bằng WP-CLI vì WP-CLI không kích hoạt xóa cache; đổi qua màn sửa dịch vụ thì plugin cache xóa theo `save_post`. Ghi nhận (Nit): sau khi chọn mục menu chèn giá, tiêu điểm bàn phím nằm ở nút menu trên toolbar chứ không quay về đoạn văn; cần bấm lại vào đoạn trước khi gõ/Backspace (hành vi chuẩn của DropdownMenu, không chặn).

### 3. BE-AKD-R3-03 – hộp SEO

| Kiểm | Kết quả | Bằng chứng |
| --- | --- | --- |
| 0 ID trùng do plugin trên page #52, post #58, service #38 | PASS | Chỉ trùng `poststuff`×3, `postbox-container-2`×3 (markup lõi WordPress); `dupsAkd`=[]; `#akd-seo-title` = 1 (h2 của WordPress), ô nhập là `akd-seo-title-field` |
| Bấm nhãn "SEO title" focus đúng ô | PASS | `label[for=akd-seo-title-field]` → INPUT, sau bấm `document.activeElement.id` = `akd-seo-title-field` cả 3; mô tả → TEXTAREA (page, post); bộ đếm "8 / 70 characters"; 0 lỗi console (`seo-page.png`, `seo-post.png`, `seo-service.png`) |

### 4. Hồi quy

- Front 375 và 1280 (Home, Pricing, Teeth whitening, News, 1 bài, Contact): 12/12 lượt 200, 1 H1, 0 px tràn, 0 lỗi console, 0 request lỗi, dòng demo footer 1 lần, 0 `[akd_`; hero Home/dịch vụ/bài `fetchpriority="high"` + `eager`, News `high`.
- Màu Kit (#5) `primary` = `#0A7C88`. PHPCS (54 file): exit 0. `bash qa/scripts/check-php-log.sh an-khang-dental`: PASS (không có debug.log).
- Dữ liệu: không tạo bản ghi; chỉ đổi tạm `akd_price_from` #151 (95 → 99 → 95, md5 trùng).

### 5. Bug

Không có bug mới. BE-AKD-R3-01, R3-02, R3-03 đã đóng (PASS). BE-AKD-09 (dữ liệu thử) vẫn chờ người dùng duyệt xóa.

Tóm tắt: 0 Blocker, 0 Major, 0 Minor.

GATE: PASS
